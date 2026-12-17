<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'no_hp' => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
        ], [
            'no_hp.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'no_hp.regex' => 'Format nomor HP tidak valid.',
        ]);

        try {
            $user = DB::transaction(function () use ($validated) {
                $userRole = Role::where('name', 'user')->first();

                return User::create([
                    'nama_lengkap' => trim($validated['nama_lengkap']),
                    'username' => trim($validated['username']),
                    'email' => strtolower(trim($validated['email'])),
                    'password' => Hash::make($validated['password']),
                    'no_hp' => preg_replace('/\s+/', '', $validated['no_hp']),
                    'role' => 'user',
                    'role_id' => $userRole?->id,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Registrasi berhasil! Silakan login untuk mengajukan retribusi.',
                'data' => [
                    'id' => $user->id,
                    'nama_lengkap' => $user->nama_lengkap,
                    'username' => $user->username,
                    'email' => $user->email,
                    'no_hp' => $user->no_hp,
                    'role' => $user->canonicalRole(),
                ],
            ], 201);
        } catch (\Throwable $e) {
            $payload = [
                'success' => false,
                'message' => 'Registrasi gagal.',
            ];
            if (config('app.debug')) {
                $payload['error'] = $e->getMessage();
            }

            return response()->json($payload, 500);
        }
    }
}
