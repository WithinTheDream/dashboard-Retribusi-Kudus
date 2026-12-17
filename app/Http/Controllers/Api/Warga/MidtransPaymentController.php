<?php

namespace App\Http\Controllers\Api\Warga;

use App\Http\Controllers\Controller;
use App\Models\MidtransTransaction;
use App\Models\Tagihan;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class MidtransPaymentController extends Controller
{
    public function __construct(private readonly MidtransService $midtrans) {}

    public function snapToken(Request $request)
    {
        $validated = $request->validate([
            'tagihan_id' => ['required', 'integer', 'exists:tagihans,id'],
        ]);

        $user = $request->user();
        $tagihan = Tagihan::with('wajibRetribusi')->findOrFail($validated['tagihan_id']);

        // Validasi kepemilikan tagihan (anti-IDOR)
        if (! $tagihan->wajibRetribusi || (int) $tagihan->wajibRetribusi->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk membayar tagihan ini.',
            ], 403);
        }

        if ($tagihan->status === 'lunas' || $tagihan->pembayarans()->valid()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Tagihan ini sudah lunas.',
            ], 409);
        }

        if ($tagihan->status === 'dibatalkan') {
            return response()->json([
                'success' => false,
                'message' => 'Tagihan yang dibatalkan tidak dapat dibayar.',
            ], 422);
        }

        // Reuse transaksi pending terbaru jika masih valid & nominal sama
        $existingPending = MidtransTransaction::where('tagihan_id', $tagihan->id)
            ->where('user_id', $user->id)
            ->where('transaction_status', 'pending')
            ->where('gross_amount', (float) $tagihan->nominal)
            ->where(function ($q) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>', now());
            })
            ->latest()
            ->first();

        if ($existingPending && $existingPending->redirect_url) {
            return response()->json([
                'success' => true,
                'message' => 'Melanjutkan transaksi Midtrans yang sedang menunggu pembayaran.',
                'data' => [
                    'order_id' => $existingPending->order_id,
                    'snap_token' => $existingPending->snap_token,
                    'redirect_url' => $existingPending->redirect_url,
                    'gross_amount' => $existingPending->gross_amount,
                    'is_production' => (bool) config('services.midtrans.is_production'),
                ],
            ]);
        }

        try {
            $tx = $this->midtrans->createSnapTransaction($tagihan, $user);

            return response()->json([
                'success' => true,
                'message' => 'Token pembayaran Midtrans berhasil dibuat.',
                'data' => [
                    'order_id' => $tx->order_id,
                    'snap_token' => $tx->snap_token,
                    'redirect_url' => $tx->redirect_url,
                    'gross_amount' => $tx->gross_amount,
                    'is_production' => (bool) config('services.midtrans.is_production'),
                ],
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 503);
        }
    }

    /**
     * Memverifikasi status transaksi Midtrans secara server-side (TIDAK pernah melunasi hanya dari klaim client).
     */
    public function finish(Request $request)
    {
        $validated = $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
            'tagihan_id' => ['nullable', 'integer', 'exists:tagihans,id'],
        ]);

        $user = $request->user();
        $tx = MidtransTransaction::where('order_id', $validated['order_id'])->first();

        if (! $tx) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi pembayaran tidak ditemukan.',
            ], 404);
        }

        if ((int) $tx->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk memeriksa transaksi ini.',
            ], 403);
        }

        if (! empty($validated['tagihan_id']) && (int) $tx->tagihan_id !== (int) $validated['tagihan_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Order ID tidak sesuai dengan tagihan yang diminta.',
            ], 422);
        }

        // Jika webhook sudah memverifikasi settlement sebelumnya, langsung kembalikan status lunas
        if ($tx->pembayaran_id) {
            return response()->json([
                'success' => true,
                'message' => 'Pembayaran telah terverifikasi lunas.',
                'data' => [
                    'order_id' => $tx->order_id,
                    'transaction_status' => $tx->transaction_status,
                    'paid' => true,
                    'pembayaran_id' => $tx->pembayaran_id,
                ],
            ]);
        }

        try {
            $statusData = $this->midtrans->fetchTransactionStatus($tx->order_id);
            $outcome = $this->midtrans->applyStatusFromMidtrans($tx, $statusData, false);

            return response()->json([
                'success' => true,
                'message' => $outcome['paid']
                    ? 'Pembayaran berhasil terverifikasi lunas.'
                    : 'Status transaksi saat ini: '.($outcome['transaction']->transaction_status ?? 'pending').'.',
                'data' => [
                    'order_id' => $tx->order_id,
                    'transaction_status' => $outcome['transaction']->transaction_status,
                    'paid' => (bool) $outcome['paid'],
                    'pembayaran_id' => $outcome['pembayaran']?->id,
                ],
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 503);
        }
    }

    /**
     * Endpoint webhook resmi Midtrans (verifikasi SHA-512 signature key).
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();

        if (! $this->midtrans->verifyWebhookSignature($payload)) {
            return response()->json([
                'success' => false,
                'message' => 'Signature webhook tidak valid.',
            ], 403);
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $tx = MidtransTransaction::where('order_id', $orderId)->first();

        if (! $tx) {
            return response()->json([
                'success' => false,
                'message' => 'Order transaksi tidak ditemukan.',
            ], 404);
        }

        $outcome = $this->midtrans->applyStatusFromMidtrans($tx, $payload, true);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi webhook berhasil diproses.',
            'data' => [
                'order_id' => $tx->order_id,
                'transaction_status' => $outcome['transaction']->transaction_status,
                'paid' => (bool) $outcome['paid'],
                'idempotent' => (bool) ($outcome['idempotent'] ?? false),
            ],
        ]);
    }
}
