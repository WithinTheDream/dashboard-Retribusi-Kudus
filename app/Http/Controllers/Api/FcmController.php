<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\NotificationPreference;
use Illuminate\Http\Request;

class FcmController extends Controller
{
    public function registerToken(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'max:512'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string', 'in:android,ios,web'],
        ]);

        $user = $request->user();

        // UpdateOrCreate by token agar jika perangkat berganti akun, kepemilikan token langsung berpindah ke user aktif
        $deviceToken = DeviceToken::updateOrCreate(
            ['token' => trim($validated['fcm_token'])],
            [
                'user_id' => $user->id,
                'device_name' => $validated['device_name'] ?? null,
                'platform' => $validated['platform'] ?? 'android',
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'FCM token perangkat berhasil disimpan.',
            'data' => [
                'id' => $deviceToken->id,
                'platform' => $deviceToken->platform,
                'last_used_at' => $deviceToken->last_used_at?->toIso8601String(),
            ],
        ]);
    }

    public function revokeToken(Request $request)
    {
        $validated = $request->validate([
            'fcm_token' => ['nullable', 'string', 'max:512'],
        ]);

        $user = $request->user();

        if (! empty($validated['fcm_token'])) {
            DeviceToken::where('user_id', $user->id)
                ->where('token', trim($validated['fcm_token']))
                ->delete();
        } else {
            DeviceToken::where('user_id', $user->id)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'FCM token perangkat berhasil dicabut.',
        ]);
    }

    public function getPreferences(Request $request)
    {
        $pref = NotificationPreference::firstOrCreate(
            ['user_id' => $request->user()->id],
            [
                'notif_tagihan' => true,
                'notif_status' => true,
                'notif_pembayaran' => true,
                'notif_pengambilan' => true,
            ]
        );

        return response()->json([
            'success' => true,
            'data' => [
                'notif_tagihan' => (bool) $pref->notif_tagihan,
                'notif_status' => (bool) $pref->notif_status,
                'notif_pembayaran' => (bool) $pref->notif_pembayaran,
                'notif_pengambilan' => (bool) $pref->notif_pengambilan,
            ],
        ]);
    }

    public function updatePreferences(Request $request)
    {
        $validated = $request->validate([
            'notif_tagihan' => ['sometimes', 'boolean'],
            'notif_status' => ['sometimes', 'boolean'],
            'notif_pembayaran' => ['sometimes', 'boolean'],
            'notif_pengambilan' => ['sometimes', 'boolean'],
        ]);

        $pref = NotificationPreference::updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Preferensi notifikasi berhasil diperbarui.',
            'data' => [
                'notif_tagihan' => (bool) $pref->notif_tagihan,
                'notif_status' => (bool) $pref->notif_status,
                'notif_pembayaran' => (bool) $pref->notif_pembayaran,
                'notif_pengambilan' => (bool) $pref->notif_pengambilan,
            ],
        ]);
    }
}
