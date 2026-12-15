<?php

namespace App\Http\Controllers\Api\Warga;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tagihan;
use App\Models\Pembayaran;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransPaymentController extends Controller
{
    /**
     * Generate Midtrans Snap Token & Redirect URL untuk Tagihan Warga
     */
    public function createSnapToken(Request $request)
    {
        $request->validate([
            'tagihan_id' => 'required|exists:tagihans,id',
        ]);

        $user = $request->user();
        $tagihan = Tagihan::with('wajibRetribusi')->findOrFail($request->tagihan_id);

        if ($tagihan->wajibRetribusi && $tagihan->wajibRetribusi->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke tagihan ini.',
            ], 403);
        }

        if ($tagihan->status === 'lunas') {
            return response()->json([
                'success' => false,
                'message' => 'Tagihan ini sudah berstatus lunas.',
            ], 400);
        }

        $orderId = 'MIDTRANS-' . $tagihan->id . '-' . time();
        $grossAmount = (int) $tagihan->nominal;
        $customerName = $tagihan->wajibRetribusi->nama_lengkap ?? $user->nama_lengkap ?? 'Warga Kudus';
        $customerEmail = $user->email ?? 'warga@retribusikudus.go.id';
        $customerPhone = $tagihan->wajibRetribusi->no_hp ?? $user->no_hp ?? '08123456789';

        $serverKey = config('services.midtrans.server_key');
        $snapUrl = config('services.midtrans.snap_url');
        $isProduction = (bool) config('services.midtrans.is_production', false);

        if (empty($serverKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi Midtrans Server Key belum diatur pada server.',
            ], 503);
        }

        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $customerName,
                'email'      => $customerEmail,
                'phone'      => $customerPhone,
            ],
            'item_details' => [
                [
                    'id'       => 'TAG-' . $tagihan->id,
                    'price'    => $grossAmount,
                    'quantity' => 1,
                    'name'     => 'Retribusi Sampah Bulan ' . $tagihan->bulan . ' ' . $tagihan->tahun,
                ]
            ],
        ];

        try {
            // Panggil API Midtrans Snap Sandbox
            $response = Http::withBasicAuth($serverKey, '')
                ->withHeaders([
                    'Accept'       => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->timeout(10)
                ->post($snapUrl, $params);

            if ($response->successful()) {
                $data = $response->json();
                return response()->json([
                    'success'      => true,
                    'mode'         => $isProduction ? 'production' : 'sandbox',
                    'order_id'     => $orderId,
                    'token'        => $data['token'] ?? null,
                    'redirect_url' => $data['redirect_url'] ?? null,
                    'message'      => 'Snap token Midtrans berhasil dibuat.',
                ]);
            }

            Log::warning('Midtrans Snap API Warning: ' . $response->body());

            if ($isProduction || !app()->environment('local')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal terhubung ke layanan pembayaran Midtrans. Silakan coba beberapa saat lagi atau hubungi admin.',
                ], 502);
            }

            // Fallback simulasi hanya aktif saat APP_ENV=local & MIDTRANS_IS_PRODUCTION=false
            $simulatedRedirectUrl = "https://app.sandbox.midtrans.com/snap/v2/vtweb/" . md5($orderId);
            return response()->json([
                'success'      => true,
                'mode'         => 'demo_sandbox',
                'order_id'     => $orderId,
                'token'        => 'DEMO-TOKEN-' . md5($orderId),
                'redirect_url' => $simulatedRedirectUrl,
                'message'      => 'Mode Sandbox Lokal aktif (Server Key belum terverifikasi).',
            ]);

        } catch (\Exception $e) {
            Log::error('Midtrans Exception: ' . $e->getMessage());

            if ($isProduction || !app()->environment('local')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kendala saat menghubungi gateway pembayaran Midtrans.',
                ], 502);
            }

            return response()->json([
                'success'      => true,
                'mode'         => 'demo_sandbox',
                'order_id'     => $orderId,
                'token'        => 'DEMO-TOKEN-' . md5($orderId),
                'redirect_url' => "https://app.sandbox.midtrans.com/snap/v2/vtweb/" . md5($orderId),
                'message'      => 'Mode Sandbox Lokal aktif.',
            ]);
        }
    }

    /**
     * Konfirmasi / Selesaikan Pembayaran Midtrans (Memeriksa status asli dari Midtrans API)
     */
    public function finishPayment(Request $request)
    {
        $request->validate([
            'tagihan_id'        => 'required|exists:tagihans,id',
            'order_id'          => 'nullable|string',
            'metode_pembayaran' => 'nullable|string',
            'simulate'          => 'nullable|boolean',
        ]);

        $user = $request->user();
        $tagihan = Tagihan::with('wajibRetribusi')->findOrFail($request->tagihan_id);

        if ($tagihan->wajibRetribusi && $tagihan->wajibRetribusi->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke tagihan ini.',
            ], 403);
        }

        if ($tagihan->status === 'lunas') {
            return response()->json([
                'success' => true,
                'message' => 'Tagihan sudah berstatus lunas.',
                'data'    => $tagihan,
            ]);
        }

        $serverKey = config('services.midtrans.server_key');
        $isProduction = (bool) config('services.midtrans.is_production', false);
        $statusBaseUrl = rtrim(config('services.midtrans.status_url', 'https://api.sandbox.midtrans.com/v2'), '/');
        $orderId = $request->order_id;
        $metode = $request->metode_pembayaran ?? 'midtrans';

        $allowSimulate = !$isProduction && app()->environment('local');
        if ($request->boolean('simulate') && !$allowSimulate) {
            return response()->json([
                'success' => false,
                'message' => 'Simulasi pembayaran tidak diizinkan pada mode produksi.',
            ], 403);
        }

        // 1. Cek Status Asli ke Midtrans API (wajib di produksi, atau jika tidak simulate)
        if (!$request->boolean('simulate')) {
            if (empty($orderId) || empty($serverKey)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data transaksi atau konfigurasi Midtrans tidak lengkap.',
                ], 400);
            }

            try {
                $statusUrl = $statusBaseUrl . '/' . $orderId . '/status';
                $midtransResponse = Http::withBasicAuth($serverKey, '')
                    ->timeout(10)
                    ->get($statusUrl);

                $statusData = $midtransResponse->json();
                $statusCode = $statusData['status_code'] ?? null;
                $trxStatus = $statusData['transaction_status'] ?? null;

                // Jika status belum settlement / capture
                if (!in_array($trxStatus, ['settlement', 'capture'])) {
                    if ($statusCode == '404') {
                        return response()->json([
                            'success'            => false,
                            'transaction_status' => 'not_found',
                            'message'            => 'Anda belum memilih metode pembayaran di halaman Midtrans. Silakan pilih metode (QRIS/VA/GoPay) dan bayar terlebih dahulu.',
                        ], 400);
                    }

                    if ($trxStatus === 'pending') {
                        return response()->json([
                            'success'            => false,
                            'transaction_status' => 'pending',
                            'message'            => 'Pembayaran masih berstatus PENDING (menunggu transfer / scan QR). Silakan selesaikan pembayaran di Midtrans terlebih dahulu.',
                        ], 400);
                    }

                    return response()->json([
                        'success'            => false,
                        'transaction_status' => $trxStatus ?? 'unknown',
                        'message'            => 'Pembayaran belum berhasil diselesaikan (Status: ' . strtoupper($trxStatus ?? 'Belum Dibayar') . ').',
                    ], 400);
                }

                // Jika berhasil, gunakan metode pembayaran asli yang tercatat di Midtrans
                $paymentType = $statusData['payment_type'] ?? 'qris';
                $metode = 'midtrans_' . $paymentType;

            } catch (\Exception $e) {
                Log::error('Error checking Midtrans status: ' . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memeriksa status ke server Midtrans: ' . $e->getMessage(),
                ], 500);
            }
        }

        // 2. Jika status settlement / capture dari Midtrans (atau simulate), lunaskan tagihan
        try {
            DB::beginTransaction();

            $tagihan->status = 'lunas';
            $tagihan->save();

            $countToday = Pembayaran::whereDate('created_at', today())->count() + 1;
            $noPembayaran = 'BYR-ONLINE-' . date('Ymd') . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

            $pembayaran = Pembayaran::create([
                'nomor_pembayaran'  => $noPembayaran,
                'tagihan_id'        => $tagihan->id,
                'user_id'           => $user->id,
                'nominal_bayar'     => $tagihan->nominal,
                'metode_pembayaran' => $metode,
                'waktu_bayar'       => now(),
                'status_sync'       => true,
                'is_setor'          => true, // Pembayaran digital langsung tercatat masuk kas
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran via Midtrans terverifikasi dan berhasil! Tagihan lunas.',
                'data'    => [
                    'tagihan'    => $tagihan,
                    'pembayaran' => $pembayaran,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses pembayaran: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Webhook / Notifikasi resmi dari Midtrans Server
     */
    public function notificationCallback(Request $request)
    {
        $payload = $request->all();
        Log::info('Midtrans Webhook Received:', $payload);

        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $paymentType = $payload['payment_type'] ?? 'midtrans';

        // Validasi signature key jika server key dikonfigurasi
        $serverKey = config('services.midtrans.server_key');
        $mySignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if ($signatureKey && $signatureKey !== $mySignature && config('services.midtrans.is_production')) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // Cek status pembayaran Midtrans
        if (in_array($transactionStatus, ['capture', 'settlement'])) {
            // Format order_id: MIDTRANS-{tagihan_id}-{timestamp}
            if ($orderId && preg_match('/MIDTRANS-(\d+)-/', $orderId, $matches)) {
                $tagihanId = $matches[1];
                $tagihan = Tagihan::find($tagihanId);

                if ($tagihan && $tagihan->status !== 'lunas') {
                    $tagihan->status = 'lunas';
                    $tagihan->save();

                    $countToday = Pembayaran::whereDate('created_at', today())->count() + 1;
                    $noPembayaran = 'BYR-ONLINE-' . date('Ymd') . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

                    Pembayaran::create([
                        'nomor_pembayaran'  => $noPembayaran,
                        'tagihan_id'        => $tagihan->id,
                        'user_id'           => $tagihan->wajibRetribusi->user_id ?? 1,
                        'nominal_bayar'     => $tagihan->nominal,
                        'metode_pembayaran' => 'midtrans_' . $paymentType,
                        'waktu_bayar'       => now(),
                        'status_sync'       => true,
                        'is_setor'          => true,
                    ]);
                }
            }
        }

        return response()->json(['status' => 'OK']);
    }
}

