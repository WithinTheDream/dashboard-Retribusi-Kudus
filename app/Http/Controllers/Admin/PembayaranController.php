<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MidtransTransaction;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\AuditLogService;
use App\Services\FcmNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PembayaranController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('pembayaran.view'), 403);

        $pembayarans = Pembayaran::with(['tagihan.wajibRetribusi', 'petugas', 'dibatalkanOleh'])
            ->latest()
            ->paginate(10);

        return view('admin.pembayaran.index', compact('pembayarans'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('pembayaran.create'), 403);

        $tagihans = Tagihan::where('status', 'belum_bayar')
            ->with('wajibRetribusi')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        return view('admin.pembayaran.create', compact('tagihans'));
    }

    public function store(Request $request, FcmNotificationService $fcm)
    {
        abort_if(! auth()->user()->hasPermission('pembayaran.create'), 403);

        $validated = $request->validate([
            'nomor_pembayaran' => [
                'required', 'string', 'max:255',
                'unique:pembayarans,nomor_pembayaran',
            ],
            'tagihan_id' => ['required', 'exists:tagihans,id'],
            'metode_pembayaran' => ['required', 'string', 'in:tunai,qris,transfer'],
            'waktu_bayar' => ['required', 'date'],
        ]);

        $result = DB::transaction(function () use ($validated) {
            $tagihan = Tagihan::with('wajibRetribusi')
                ->lockForUpdate()
                ->findOrFail($validated['tagihan_id']);

            if ($tagihan->status !== 'belum_bayar' || $tagihan->pembayarans()->valid()->exists()) {
                return ['error' => 'Tagihan tidak dapat dibayar (status saat ini: '.$tagihan->status.').'];
            }

            $pembayaran = Pembayaran::create([
                'nomor_pembayaran' => $validated['nomor_pembayaran'],
                'tagihan_id' => $tagihan->id,
                'user_id' => auth()->id(),
                'nominal_bayar' => $tagihan->nominal,
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'status_pembayaran' => Pembayaran::STATUS_VALID,
                'waktu_bayar' => $validated['waktu_bayar'],
                'status_sync' => false,
                'is_setor' => ! auth()->user()->isPetugas(),
            ]);

            $tagihan->update(['status' => 'lunas']);

            MidtransTransaction::where('tagihan_id', $tagihan->id)
                ->where('transaction_status', 'pending')
                ->update(['transaction_status' => 'cancel']);

            AuditLogService::record('create', 'pembayaran', $pembayaran, null, [
                'nomor_pembayaran' => $pembayaran->nomor_pembayaran,
                'tagihan_id' => $tagihan->id,
                'nominal_bayar' => $pembayaran->nominal_bayar,
                'metode_pembayaran' => $pembayaran->metode_pembayaran,
            ]);

            return ['pembayaran' => $pembayaran, 'tagihan' => $tagihan];
        });

        if (! empty($result['error'])) {
            return back()->withErrors(['tagihan_id' => $result['error']])->withInput();
        }

        $wargaUserId = $result['tagihan']->wajibRetribusi?->user_id;
        if ($wargaUserId) {
            $fcm->sendToUser(
                $wargaUserId,
                FcmNotificationService::TYPE_PEMBAYARAN,
                'Pembayaran Retribusi Diterima',
                "Pembayaran {$result['pembayaran']->nomor_pembayaran} telah dikonfirmasi.",
                ['pembayaran_id' => $result['pembayaran']->id]
            );
        }

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Data pembayaran berhasil ditambahkan.');
    }

    public function edit(Pembayaran $pembayaran)
    {
        abort_if(! auth()->user()->hasPermission('pembayaran.verify'), 403);

        $tagihans = Tagihan::with('wajibRetribusi')->get();

        return view('admin.pembayaran.edit', compact('pembayaran', 'tagihans'));
    }

    public function update(Request $request, Pembayaran $pembayaran)
    {
        abort_if(! auth()->user()->hasPermission('pembayaran.verify'), 403);

        if ($pembayaran->status_pembayaran === Pembayaran::STATUS_DIBATALKAN) {
            return back()->with('error', 'Pembayaran yang sudah dibatalkan tidak dapat diubah.');
        }

        $validated = $request->validate([
            'nomor_pembayaran' => [
                'required', 'string', 'max:255',
                Rule::unique('pembayarans', 'nomor_pembayaran')->ignore($pembayaran->id),
            ],
            'metode_pembayaran' => ['required', 'string', 'in:tunai,qris,transfer,midtrans_qris,midtrans_va'],
            'waktu_bayar' => ['required', 'date'],
        ]);

        $oldValues = $pembayaran->only(['nomor_pembayaran', 'metode_pembayaran', 'waktu_bayar']);
        $pembayaran->update($validated);

        AuditLogService::record('update', 'pembayaran', $pembayaran, $oldValues, $validated);

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Data pembayaran berhasil diperbarui.');
    }

    /**
     * Pembatalan / reversal pembayaran yang tercatat (tidak menghapus permanen transaksi keuangan).
     */
    public function destroy(Request $request, Pembayaran $pembayaran)
    {
        abort_if(! auth()->user()->hasPermission('pembayaran.cancel'), 403);

        if ($pembayaran->status_pembayaran === Pembayaran::STATUS_DIBATALKAN) {
            return back()->with('error', 'Pembayaran ini sudah berstatus dibatalkan.');
        }

        if ($pembayaran->setoranDetail()->exists()) {
            return back()->with(
                'error',
                'Pembayaran tidak dapat dibatalkan karena masih terkait dengan setoran aktif.'
            );
        }

        $alasan = trim((string) $request->input('alasan_batal', 'Dibatalkan melalui portal admin.'));

        DB::transaction(function () use ($pembayaran, $alasan) {
            $locked = Pembayaran::lockForUpdate()->findOrFail($pembayaran->id);
            $oldStatus = $locked->status_pembayaran;

            $locked->update([
                'status_pembayaran' => Pembayaran::STATUS_DIBATALKAN,
                'dibatalkan_oleh' => auth()->id(),
                'waktu_dibatalkan' => now(),
                'alasan_batal' => $alasan,
                'is_setor' => false,
            ]);

            $tagihan = Tagihan::lockForUpdate()->find($locked->tagihan_id);
            if ($tagihan && ! $tagihan->pembayarans()->valid()->exists()) {
                $tagihan->update(['status' => 'belum_bayar']);
            }

            AuditLogService::record('cancel_reversal', 'pembayaran', $locked, [
                'status_pembayaran' => $oldStatus,
            ], [
                'status_pembayaran' => Pembayaran::STATUS_DIBATALKAN,
                'alasan_batal' => $alasan,
                'tagihan_reverted_to' => 'belum_bayar',
            ]);
        });

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Pembayaran berhasil dibatalkan (reversal tercatat) dan status tagihan dikembalikan ke belum bayar.');
    }
}
