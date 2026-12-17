<?php

namespace App\Services;

use App\Models\MidtransTransaction;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransService
{
    public function __construct(private readonly FcmNotificationService $fcm) {}

    public function createSnapTransaction(Tagihan $tagihan, User $user): MidtransTransaction
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi pada environment server.');
        }

        $grossAmount = (int) round((float) $tagihan->nominal);
        if ($grossAmount <= 0) {
            throw new \RuntimeException('Nominal tagihan tidak valid.');
        }

        $orderId = 'RET-'.$tagihan->id.'-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $user->nama_lengkap,
                'email' => $user->email,
                'phone' => $user->no_hp,
            ],
            'item_details' => [
                [
                    'id' => (string) $tagihan->nomor_tagihan,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => substr("Retribusi Sampah {$tagihan->bulan}/{$tagihan->tahun}", 0, 50),
                ],
            ],
        ];

        $response = Http::timeout(15)
            ->withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post((string) config('services.midtrans.snap_url'), $payload);

        if (! $response->successful()) {
            throw new \RuntimeException('Gagal membuat transaksi Midtrans Snap (HTTP '.$response->status().').');
        }

        $body = $response->json();
        $snapToken = $body['token'] ?? null;
        $redirectUrl = $body['redirect_url'] ?? null;

        if (! $snapToken || ! $redirectUrl) {
            throw new \RuntimeException('Respons Midtrans Snap tidak lengkap.');
        }

        $tx = MidtransTransaction::create([
            'order_id' => $orderId,
            'tagihan_id' => $tagihan->id,
            'user_id' => $user->id,
            'gross_amount' => $grossAmount,
            'snap_token' => $snapToken,
            'redirect_url' => $redirectUrl,
            'transaction_status' => 'pending',
            'expired_at' => now()->addHours(24),
        ]);

        AuditLogService::record('midtrans_snap_created', 'pembayaran', $tx, null, [
            'order_id' => $orderId,
            'tagihan_id' => $tagihan->id,
            'gross_amount' => $grossAmount,
        ], $user->id);

        return $tx;
    }

    public function verifyWebhookSignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    public function fetchTransactionStatus(string $orderId): array
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi pada environment server.');
        }

        $apiUrl = rtrim((string) config('services.midtrans.api_url'), '/');
        $response = Http::timeout(15)
            ->withBasicAuth($serverKey, '')
            ->acceptJson()
            ->get("{$apiUrl}/v2/{$orderId}/status");

        if (! $response->successful()) {
            throw new \RuntimeException('Gagal memverifikasi status transaksi ke Midtrans (HTTP '.$response->status().').');
        }

        return $response->json() ?? [];
    }

    public function applyStatusFromMidtrans(MidtransTransaction $transaction, array $midtransData, bool $signatureVerified = false): array
    {
        $notificationPayload = null;

        $result = DB::transaction(function () use ($transaction, $midtransData, $signatureVerified, &$notificationPayload) {
            $tx = MidtransTransaction::lockForUpdate()->findOrFail($transaction->id);
            $tagihan = Tagihan::with('wajibRetribusi')->lockForUpdate()->findOrFail($tx->tagihan_id);

            $txStatus = strtolower((string) ($midtransData['transaction_status'] ?? 'pending'));
            $fraudStatus = isset($midtransData['fraud_status']) ? strtolower((string) $midtransData['fraud_status']) : null;
            $paymentType = $midtransData['payment_type'] ?? $tx->payment_type;
            $statusCode = isset($midtransData['status_code']) ? (string) $midtransData['status_code'] : $tx->status_code;
            $transactionId = $midtransData['transaction_id'] ?? $tx->transaction_id;

            $isPaidStatus = ($txStatus === 'settlement')
                || ($txStatus === 'capture' && ($fraudStatus === null || $fraudStatus === 'accept'));

            $isFailedStatus = in_array($txStatus, ['expire', 'cancel', 'deny'], true);
            $isRefundStatus = in_array($txStatus, ['refund', 'partial_refund'], true);

            $tx->update([
                'payment_type' => $paymentType,
                'transaction_id' => $transactionId,
                'transaction_status' => $txStatus,
                'fraud_status' => $fraudStatus,
                'status_code' => $statusCode,
                'signature_verified' => $tx->signature_verified || $signatureVerified,
                'raw_notification' => $midtransData,
            ]);

            if ($isPaidStatus) {
                // Idempotent: jika transaksi Midtrans ini sudah pernah melunasi
                if ($tx->pembayaran_id) {
                    return [
                        'paid' => true,
                        'idempotent' => true,
                        'transaction' => $tx->fresh(),
                        'pembayaran' => Pembayaran::find($tx->pembayaran_id),
                    ];
                }

                // Cek apakah tagihan sudah dibayar melalui metode lain (misal tunai) atau dibatalkan
                $existingValid = Pembayaran::where('tagihan_id', $tagihan->id)->valid()->first();
                if ($existingValid || $tagihan->status === 'lunas' || $tagihan->status === 'dibatalkan') {
                    AuditLogService::record('midtrans_conflict_already_settled', 'pembayaran', $tx, null, [
                        'order_id' => $tx->order_id,
                        'tagihan_id' => $tagihan->id,
                        'tagihan_status' => $tagihan->status,
                        'existing_pembayaran_id' => $existingValid?->id,
                    ], $tx->user_id);

                    return [
                        'paid' => $tagihan->status === 'lunas',
                        'conflict' => true,
                        'transaction' => $tx->fresh(),
                        'pembayaran' => $existingValid,
                    ];
                }

                $metode = $paymentType ? 'midtrans_'.preg_replace('/[^a-z0-9_]/', '', strtolower($paymentType)) : 'midtrans_online';
                $pembayaran = Pembayaran::create([
                    'nomor_pembayaran' => 'BYR-'.date('Ymd').'-'.strtoupper(Str::random(6)),
                    'idempotency_key' => 'midtrans:'.$tx->order_id,
                    'tagihan_id' => $tagihan->id,
                    'user_id' => $tx->user_id,
                    'nominal_bayar' => $tagihan->nominal,
                    'metode_pembayaran' => $metode,
                    'status_pembayaran' => Pembayaran::STATUS_VALID,
                    'waktu_bayar' => now(),
                    'status_sync' => false,
                    'is_setor' => true,
                    'midtrans_order_id' => $tx->order_id,
                ]);

                $tagihan->update(['status' => 'lunas']);

                $tx->update([
                    'pembayaran_id' => $pembayaran->id,
                    'paid_at' => now(),
                ]);

                AuditLogService::record('midtrans_settled', 'pembayaran', $pembayaran, null, [
                    'order_id' => $tx->order_id,
                    'tagihan_id' => $tagihan->id,
                    'nominal_bayar' => $pembayaran->nominal_bayar,
                    'payment_type' => $paymentType,
                ], $tx->user_id);

                $notificationPayload = [
                    'user_id' => $tagihan->wajibRetribusi?->user_id ?? $tx->user_id,
                    'nomor_tagihan' => $tagihan->nomor_tagihan,
                    'pembayaran_id' => $pembayaran->id,
                ];

                return [
                    'paid' => true,
                    'idempotent' => false,
                    'transaction' => $tx->fresh(),
                    'pembayaran' => $pembayaran,
                ];
            }

            if ($isRefundStatus && $tx->pembayaran_id) {
                $pembayaran = Pembayaran::lockForUpdate()->find($tx->pembayaran_id);
                if ($pembayaran && $pembayaran->status_pembayaran !== Pembayaran::STATUS_DIBATALKAN) {
                    $pembayaran->update([
                        'status_pembayaran' => Pembayaran::STATUS_DIBATALKAN,
                        'waktu_dibatalkan' => now(),
                        'alasan_batal' => 'Midtrans '.$txStatus,
                    ]);

                    if (! $tagihan->pembayarans()->valid()->exists()) {
                        $tagihan->update(['status' => 'belum_bayar']);
                    }

                    AuditLogService::record('midtrans_refund', 'pembayaran', $pembayaran, null, [
                        'order_id' => $tx->order_id,
                        'transaction_status' => $txStatus,
                    ], $tx->user_id);
                }
            }

            if ($isFailedStatus) {
                AuditLogService::record('midtrans_failed_status', 'pembayaran', $tx, null, [
                    'order_id' => $tx->order_id,
                    'transaction_status' => $txStatus,
                ], $tx->user_id);
            }

            return [
                'paid' => false,
                'idempotent' => false,
                'transaction' => $tx->fresh(),
                'pembayaran' => $tx->pembayaran,
            ];
        });

        if ($notificationPayload !== null && ! empty($notificationPayload['user_id'])) {
            $this->fcm->sendToUser(
                $notificationPayload['user_id'],
                FcmNotificationService::TYPE_PEMBAYARAN,
                'Pembayaran Online Berhasil',
                "Pembayaran tagihan {$notificationPayload['nomor_tagihan']} telah terverifikasi lunas.",
                ['pembayaran_id' => $notificationPayload['pembayaran_id']]
            );
        }

        return $result;
    }
}
