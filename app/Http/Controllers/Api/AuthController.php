<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
