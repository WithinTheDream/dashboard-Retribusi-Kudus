<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class FcmNotificationService
{
    protected ?string $credentialsPath;
    protected string $projectId;

    public function __construct()
    {
        $this->credentialsPath = config('services.firebase.credentials') ?? storage_path('app/firebase/service-account.json');
        $this->projectId = config('services.firebase.project_id') ?? 'retribusi-kudus';
    }

    /**
     * Kirim notifikasi FCM ke user tertentu
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): bool
    {
        if (empty($user->fcm_token)) {
            Log::info("FCM: User ID {$user->id} ({$user->nama_lengkap}) tidak memiliki fcm_token.");
            return false;
        }

        return $this->sendToToken($user->fcm_token, $title, $body, $data);
    }

    /**
     * Kirim notifikasi FCM ke token target
     */
    public function sendToToken(string $fcmToken, string $title, string $body, array $data = []): bool
    {
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            Log::warning("FCM: Gagal mendapatkan Google OAuth2 access token. Pastikan service-account.json tersedia di storage/app/firebase/service-account.json.");
            return false;
        }

        try {
            $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

            // Format data values harus selalu string pada FCM v1
            $formattedData = [];
            foreach ($data as $k => $v) {
                $formattedData[(string) $k] = is_string($v) ? $v : json_encode($v);
            }

            $payload = [
                'message' => [
                    'token' => $fcmToken,
                    'notification' => [
                        'title' => $title,
                        'body'  => $body,
                    ],
                    'android' => [
                        'priority' => 'HIGH',
                        'notification' => [
                            'sound' => 'default',
                            'channel_id' => 'high_importance_channel',
                        ],
                    ],
                    'data' => $formattedData,
                ],
            ];

            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->post($url, $payload);

            if ($response->successful()) {
                Log::info("FCM: Notifikasi berhasil dikirim ke token " . substr($fcmToken, 0, 15) . "...");
                return true;
            } else {
                Log::error("FCM Send Error: " . $response->body());
                return false;
            }
        } catch (\Throwable $e) {
            Log::error("FCM Exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Dapatkan Google OAuth2 access token untuk FCM v1 API
     */
    protected function getAccessToken(): ?string
    {
        return Cache::remember('fcm_google_access_token', 3300, function () {
            if (!file_exists($this->credentialsPath)) {
                return null;
            }

            $json = json_decode(file_get_contents($this->credentialsPath), true);
            if (!$json || empty($json['private_key']) || empty($json['client_email'])) {
                return null;
            }

            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64UrlEncode(json_encode([
                'iss'   => $json['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'exp'   => $now + 3600,
                'iat'   => $now,
            ]));

            $signature = '';
            $success = openssl_sign($header . '.' . $claim, $signature, $json['private_key'], OPENSSL_ALGO_SHA256);
            if (!$success) {
                return null;
            }

            $jwt = $header . '.' . $claim . '.' . $this->base64UrlEncode($signature);

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            return null;
        });
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
