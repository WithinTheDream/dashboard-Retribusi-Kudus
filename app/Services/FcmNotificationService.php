<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmNotificationService
{
    public const TYPE_TAGIHAN = 'tagihan';

    public const TYPE_STATUS = 'status';

    public const TYPE_PEMBAYARAN = 'pembayaran';

    public const TYPE_PENGAMBILAN = 'pengambilan';

    public const TYPE_BROADCAST = 'broadcast';

    /**
     * Kirim notifikasi push FCM ke seluruh perangkat aktif milik user
     * apabila preferensi notifikasi user mengizinkannya.
     */
    public function sendToUser(User|int $user, string $type, string $title, string $body, array $data = []): bool
    {
        $userId = $user instanceof User ? $user->id : $user;

        if (! $this->isNotificationAllowed($userId, $type)) {
            return false;
        }

        $tokens = DeviceToken::where('user_id', $userId)->pluck('token')->all();
        if (empty($tokens)) {
            return false;
        }

        $projectId = config('services.fcm.project_id');
        $serverKey = config('services.fcm.server_key');
        $accessToken = config('services.fcm.access_token');

        if (empty($serverKey) && (empty($projectId) || empty($accessToken))) {
            Log::info('FCM skipped: credentials not configured in environment.', [
                'user_id' => $userId,
                'type' => $type,
                'tokens_count' => count($tokens),
            ]);

            return false;
        }

        $sentAny = false;
        foreach ($tokens as $token) {
            try {
                if (! empty($projectId) && ! empty($accessToken)) {
                    // FCM HTTP v1 API
                    $response = Http::timeout(5)
                        ->withToken($accessToken)
                        ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                            'message' => [
                                'token' => $token,
                                'notification' => [
                                    'title' => $title,
                                    'body' => $body,
                                ],
                                'data' => array_map('strval', array_merge(['type' => $type], $data)),
                            ],
                        ]);

                    if ($response->successful()) {
                        $sentAny = true;
                    } elseif (in_array($response->status(), [404, 410], true)) {
                        DeviceToken::where('token', $token)->delete();
                    }
                } elseif (! empty($serverKey)) {
                    // Legacy FCM endpoint fallback jika menggunakan server key
                    $response = Http::timeout(5)
                        ->withHeaders([
                            'Authorization' => 'key='.$serverKey,
                            'Content-Type' => 'application/json',
                        ])
                        ->post('https://fcm.googleapis.com/fcm/send', [
                            'to' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => array_merge(['type' => $type], $data),
                        ]);

                    if ($response->successful()) {
                        $sentAny = true;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('FCM send failed for device token.', [
                    'user_id' => $userId,
                    'type' => $type,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $sentAny;
    }

    public function isNotificationAllowed(int $userId, string $type): bool
    {
        $pref = NotificationPreference::where('user_id', $userId)->first();
        if (! $pref) {
            return true;
        }

        return match ($type) {
            self::TYPE_TAGIHAN => (bool) $pref->notif_tagihan,
            self::TYPE_STATUS => (bool) $pref->notif_status,
            self::TYPE_PEMBAYARAN => (bool) $pref->notif_pembayaran,
            self::TYPE_PENGAMBILAN => (bool) $pref->notif_pengambilan,
            self::TYPE_BROADCAST => (bool) ($pref->notif_status || $pref->notif_tagihan || $pref->notif_pengambilan || $pref->notif_pembayaran),
            default => true,
        };
    }
}
