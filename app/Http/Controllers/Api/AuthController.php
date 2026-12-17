<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email_or_username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $identifier = trim($request->email_or_username);
        $loginType = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::with('roleRelation')->where($loginType, $identifier)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kredensial tidak valid.',
            ], 401);
        }

        $canonicalRole = $user->canonicalRole();
        if (! in_array($canonicalRole, ['user', 'petugas'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini hanya dapat mengakses portal web admin.',
            ], 403);
        }

        $expirationMinutes = (int) config('sanctum.expiration', 1440);
        $expiresAt = $expirationMinutes > 0 ? now()->addMinutes($expirationMinutes) : null;

        // Revoke old mobile tokens for clean session policy
        $user->tokens()->delete();

        $tokenName = $request->input('device_name', 'mobile-app-token');
        $newToken = $user->createToken($tokenName, [$canonicalRole], $expiresAt);

        AuditLogService::record('api_login', 'auth', $user, null, ['role' => $canonicalRole], $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $newToken->plainTextToken,
                'expires_at' => $expiresAt?->toIso8601String(),
                'user' => [
                    'id' => $user->id,
                    'nama_lengkap' => $user->nama_lengkap,
                    'username' => $user->username,
                    'email' => $user->email,
                    'no_hp' => $user->no_hp,
                    'role' => $canonicalRole,
                ],
            ],
        ], 200);
    }

    public function profile(Request $request)
    {
        $user = $request->user()->load('roleRelation');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'nama_lengkap' => $user->nama_lengkap,
                'username' => $user->username,
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'role' => $user->canonicalRole(),
            ],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.min' => 'Nomor HP minimal 10 digit.',
            'no_hp.regex' => 'Format nomor HP tidak valid.',
        ]);

        $oldValues = [
            'nama_lengkap' => $user->nama_lengkap,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
        ];

        // Whitelist ketat: hanya field profil aman (tidak pernah menerima role/role_id/password/username)
        $newValues = [
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'email' => strtolower(trim($validated['email'])),
            'no_hp' => preg_replace('/\s+/', '', $validated['no_hp']),
        ];

        $user->forceFill($newValues)->save();

        AuditLogService::record('update_profile', 'auth', $user, $oldValues, $newValues, $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'id' => $user->id,
                'nama_lengkap' => $user->nama_lengkap,
                'username' => $user->username,
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'role' => $user->canonicalRole(),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($request->filled('fcm_token')) {
            DeviceToken::where('user_id', $user->id)
                ->where('token', $request->input('fcm_token'))
                ->delete();
        }

        $user->currentAccessToken()?->delete();

        AuditLogService::record('api_logout', 'auth', $user, null, null, $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil logout.',
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Kata sandi lama wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'new_password.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi lama tidak sesuai.',
                'errors' => [
                    'current_password' => ['Kata sandi lama tidak sesuai.'],
                ],
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        // Revoke all existing tokens and issue a fresh token for the current session
        $canonicalRole = $user->canonicalRole();
        $user->tokens()->delete();

        $expirationMinutes = (int) config('sanctum.expiration', 1440);
        $expiresAt = $expirationMinutes > 0 ? now()->addMinutes($expirationMinutes) : null;
        $freshToken = $user->createToken('mobile-app-token', [$canonicalRole], $expiresAt);

        AuditLogService::record('change_password', 'auth', $user, null, ['tokens_revoked' => true], $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
            'data' => [
                'token' => $freshToken->plainTextToken,
                'expires_at' => $expiresAt?->toIso8601String(),
            ],
        ], 200);
    }
}
