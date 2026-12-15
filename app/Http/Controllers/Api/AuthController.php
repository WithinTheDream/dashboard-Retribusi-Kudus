<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email_or_username' => 'required',
            'password' => 'required',
        ]);

        $loginType = filter_var($request->email_or_username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($loginType, $request->email_or_username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kredensial tidak valid.',
            ], 401);
        }

        // Hapus token lama agar tidak menumpuk (opsional, tergantung kebijakan)
        $user->tokens()->delete();

        // Buat token baru
        $token = $user->createToken('mobile-app-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'nama_lengkap' => $user->nama_lengkap,
                    'username' => $user->username,
                    'email' => $user->email,
                    'no_hp' => $user->no_hp,
                    'role' => $user->role, // petugas atau user
                ]
            ]
        ], 200);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $user->load([
            'roleRelation:id,name',
            'penugasanWilayah.kecamatan:id,kecamatan',
            'penugasanWilayah.desa:id,desa',
        ]);

        $wilayahTugas = $user->penugasanWilayah->map(function ($p) {
            return [
                'id' => $p->id,
                'kecamatan_id' => $p->kecamatan_id,
                'kecamatan' => $p->kecamatan?->kecamatan,
                'desa_id' => $p->desa_id,
                'desa' => $p->desa?->desa,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'nama_lengkap' => $user->nama_lengkap,
                'username' => $user->username,
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'role' => $user->roleRelation?->name ?? $user->role,
                'wilayah_tugas' => $wilayahTugas,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'max:20'],
        ]);

        $user->update([
            'nama_lengkap' => $validated['nama_lengkap'],
            'no_hp' => $validated['no_hp'],
        ]);

        // Sinkronkan nomor HP & nama ke data Wajib Retribusi milik user (jika ada)
        $user->wajibRetribusis()->update([
            'nama_lengkap' => $validated['nama_lengkap'],
            'no_hp' => $validated['no_hp'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'id' => $user->id,
                'nama_lengkap' => $user->nama_lengkap,
                'username' => $user->username,
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'role' => $user->role,
            ],
        ]);
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $request->user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini tidak sesuai.',
            ], 422);
        }

        if (Hash::check($validated['new_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama.',
            ], 422);
        }

        $user->update([
            'password' => $validated['new_password'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $user->update(['fcm_token' => null]);
        $user->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil logout.',
        ]);
    }

    public function updateFcmToken(Request $request)
    {
        $request->validate([
            'fcm_token' => ['required', 'string'],
        ]);

        $user = $request->user();

        // Lepas token yang sama dari akun lain agar notifikasi tidak salah sasaran saat ganti akun di 1 perangkat
        User::where('fcm_token', $request->fcm_token)
            ->where('id', '!=', $user->id)
            ->update(['fcm_token' => null]);

        $user->update([
            'fcm_token' => $request->fcm_token,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'FCM Token berhasil diperbarui.',
        ]);
    }
}
