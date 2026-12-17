<?php

namespace App\Http\Controllers\Api\Petugas;

use App\Http\Controllers\Controller;
use App\Models\MidtransTransaction;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\AuditLogService;
use App\Services\FcmNotificationService;
use App\Services\WilayahAccessService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PembayaranController extends Controller
{
    public function tunai(Request $request, FcmNotificationService $fcm)
    {
        $validated = $request->validate([
            'tagihan_id' => ['required', 'integer', 'exists:tagihans,id'],
            'tanggal_bayar' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = $request->user();
        $idempotencyKey = $validated['idempotency_key'] ?? null;

        try {
            $outcome = DB::transaction(function () use ($validated, $user, $idempotencyKey) {
                // 1. Cek idempotency key terlebih dahulu
                if (! empty($idempotencyKey)) {
                    $existingByKey = Pembayaran::where('idempotency_key', $idempotencyKey)->first();
                    if ($existingByKey) {
                        if ((int) $existingByKey->user_id !== (int) $user->id) {
                            return ['status' => 403, 'message' => 'Idempotency key milik transaksi akun lain.'];
                        }

                        return [
                            'status' => 200,
                            'idempotent' => true,
                            'message' => 'Transaksi pembayaran sudah pernah disinkronkan sebelumnya.',
                            'pembayaran' => $existingByKey,
                        ];
                    }
                }

                // 2. Lock baris tagihan untuk mencegah double payment / race condition
                $tagihan = Tagihan::with('wajibRetribusi')
                    ->lockForUpdate()
                    ->findOrFail($validated['tagihan_id']);

                $wr = $tagihan->wajibRetribusi;
                if (! $wr || ! WilayahAccessService::canAccessWajibRetribusi($user, $wr, WilayahAccessService::TIPE_PENAGIHAN)) {
                    return [
                        'status' => 403,
                        'message' => 'Tagihan ini tidak termasuk dalam wilayah penugasan penagihan Anda.',
                    ];
                }

                if ($tagihan->status === 'dibatalkan') {
                    return [
                        'status' => 422,
                        'message' => 'Tagihan berstatus dibatalkan dan tidak dapat dibayar.',
                    ];
                }

                $existingValidPayment = Pembayaran::where('tagihan_id', $tagihan->id)
                    ->valid()
                    ->first();

                if ($tagihan->status === 'lunas' || $existingValidPayment) {
                    if ($existingValidPayment && (int) $existingValidPayment->user_id === (int) $user->id && $existingValidPayment->metode_pembayaran === 'tunai') {
                        return [
                            'status' => 200,
                            'idempotent' => true,
                            'message' => 'Tagihan ini sudah tercatat lunas oleh Anda sebelumnya.',
                            'pembayaran' => $existingValidPayment,
                        ];
                    }

                    $methodLabel = $existingValidPayment?->metode_pembayaran ?? 'lainnya';

                    return [
                        'status' => 409,
                        'message' => "Tagihan ini sudah dibayar sebelumnya melalui metode {$methodLabel}.",
                    ];
                }

                $isSync = ! empty($validated['tanggal_bayar']);
                $waktuBayar = $isSync ? Carbon::parse($validated['tanggal_bayar']) : now();
                if ($waktuBayar->greaterThan(now()->addMinutes(10))) {
                    return [
                        'status' => 422,
                        'message' => 'Tanggal bayar tidak valid (melebihi waktu saat ini).',
                    ];
                }

                $tagihan->status = 'lunas';
                $tagihan->save();

                // Batalkan transaksi Midtrans pending agar tidak bentrok dengan tunai
                MidtransTransaction::where('tagihan_id', $tagihan->id)
                    ->where('transaction_status', 'pending')
                    ->update(['transaction_status' => 'cancel']);

                $noPembayaran = 'BYR-'.date('Ymd').'-'.strtoupper(Str::random(6));

                $pembayaran = Pembayaran::create([
                    'nomor_pembayaran' => $noPembayaran,
                    'idempotency_key' => $idempotencyKey,
                    'tagihan_id' => $tagihan->id,
                    'user_id' => $user->id,
                    'nominal_bayar' => $tagihan->nominal,
                    'metode_pembayaran' => 'tunai',
                    'status_pembayaran' => Pembayaran::STATUS_VALID,
                    'waktu_bayar' => $waktuBayar,
                    'lat' => isset($validated['latitude']) ? (string) $validated['latitude'] : null,
                    'long' => isset($validated['longitude']) ? (string) $validated['longitude'] : null,
                    'status_sync' => $isSync,
                    'synced_at' => $isSync ? now() : null,
                    'is_setor' => false,
                ]);

                AuditLogService::record('create_tunai', 'pembayaran', $pembayaran, null, [
                    'nomor_pembayaran' => $pembayaran->nomor_pembayaran,
                    'tagihan_id' => $tagihan->id,
                    'nominal_bayar' => $pembayaran->nominal_bayar,
                    'status_sync' => $isSync,
                ], $user->id);

                return [
                    'status' => 200,
                    'idempotent' => false,
                    'message' => 'Pembayaran tunai berhasil dicatat.',
                    'pembayaran' => $pembayaran,
                    'warga_user_id' => $wr->user_id,
                    'nomor_tagihan' => $tagihan->nomor_tagihan,
                ];
            });

            if ($outcome['status'] !== 200) {
                return response()->json([
                    'success' => false,
                    'message' => $outcome['message'],
                ], $outcome['status']);
            }

            if (empty($outcome['idempotent']) && ! empty($outcome['warga_user_id'])) {
                $fcm->sendToUser(
                    $outcome['warga_user_id'],
                    FcmNotificationService::TYPE_PEMBAYARAN,
                    'Pembayaran Retribusi Diterima',
                    "Pembayaran tunai untuk tagihan {$outcome['nomor_tagihan']} telah diterima petugas.",
                    ['pembayaran_id' => $outcome['pembayaran']->id]
                );
            }

            return response()->json([
                'success' => true,
                'idempotent' => $outcome['idempotent'] ?? false,
                'message' => $outcome['message'],
                'data' => $outcome['pembayaran'],
            ], 200);
        } catch (\Throwable $e) {
            $payload = [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses pembayaran.',
            ];
            if (config('app.debug')) {
                $payload['error'] = $e->getMessage();
            }

            return response()->json($payload, 500);
        }
    }
}
