<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Setoran;
use App\Models\SetoranDetail;
use App\Services\AuditLogService;
use App\Services\FcmNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SetoranController extends Controller
{
    public function index(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('setoran.view'), 403);

        $status = $request->query('status');
        $query = Setoran::with(['petugas', 'bendahara'])->latest();

        if (in_array($status, ['menunggu', 'diterima', 'ditolak'], true)) {
            $query->where('status_setoran', $status);
        }

        $setorans = $query->paginate(10)->withQueryString();

        $counts = [
            'all' => Setoran::count(),
            'menunggu' => Setoran::where('status_setoran', 'menunggu')->count(),
            'diterima' => Setoran::where('status_setoran', 'diterima')->count(),
            'ditolak' => Setoran::where('status_setoran', 'ditolak')->count(),
        ];

        return view('admin.setoran.index', compact('setorans', 'status', 'counts'));
    }

    public function show(Setoran $setoran)
    {
        abort_if(! auth()->user()->hasPermission('setoran.view'), 403);

        $setoran->load([
            'petugas',
            'bendahara',
            'details.pembayaran.tagihan.wajibRetribusi.desa',
            'details.pembayaran.tagihan.wajibRetribusi.kecamatan',
        ]);

        return view('admin.setoran.show', compact('setoran'));
    }

    public function verify(Request $request, Setoran $setoran, FcmNotificationService $fcm)
    {
        abort_if(! auth()->user()->hasPermission('setoran.update'), 403);

        $validated = $request->validate([
            'status_setoran' => ['required', 'in:diterima,ditolak'],
            'catatan' => ['required_if:status_setoran,ditolak', 'nullable', 'string', 'max:500'],
        ], [
            'catatan.required_if' => 'Catatan alasan wajib diisi apabila setoran ditolak.',
        ]);

        $outcome = DB::transaction(function () use ($setoran, $validated) {
            $locked = Setoran::with('details')->lockForUpdate()->findOrFail($setoran->id);

            if ($locked->status_setoran !== 'menunggu') {
                return ['already_verified' => true, 'current_status' => $locked->status_setoran];
            }

            $oldStatus = $locked->status_setoran;

            $locked->update([
                'status_setoran' => $validated['status_setoran'],
                'bendahara_id' => auth()->id(),
                'waktu_verifikasi' => now(),
                'catatan' => $validated['catatan'] ?? null,
            ]);

            // Jika setoran ditolak: lepaskan lock active_pembayaran_id & is_setor agar bisa disetor ulang,
            // tetapi tetap simpan baris setoran_details sebagai histori audit setoran yang ditolak!
            if ($validated['status_setoran'] === 'ditolak') {
                $pembayaranIds = $locked->details->pluck('pembayaran_id')->all();

                SetoranDetail::where('setoran_id', $locked->id)->update([
                    'is_active' => false,
                    'active_pembayaran_id' => null,
                ]);

                if (! empty($pembayaranIds)) {
                    Pembayaran::whereIn('id', $pembayaranIds)->update([
                        'is_setor' => false,
                    ]);
                }
            }

            AuditLogService::record('verify', 'setoran', $locked, [
                'status_setoran' => $oldStatus,
            ], [
                'status_setoran' => $validated['status_setoran'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            return ['setoran' => $locked];
        });

        if (! empty($outcome['already_verified'])) {
            return redirect()->route('admin.setoran.show', $setoran)
                ->with('error', "Setoran ini sudah diverifikasi sebelumnya dengan status '{$outcome['current_status']}'.");
        }

        $verifiedSetoran = $outcome['setoran'];
        if ($verifiedSetoran->user_id) {
            $msg = $validated['status_setoran'] === 'diterima'
                ? "Setoran {$verifiedSetoran->nomor_setoran} telah DITERIMA oleh bendahara."
                : "Setoran {$verifiedSetoran->nomor_setoran} DITOLAK ({$validated['catatan']}). Transaksi terkait telah dilepas untuk disetor ulang.";

            $fcm->sendToUser(
                $verifiedSetoran->user_id,
                FcmNotificationService::TYPE_STATUS,
                'Verifikasi Setoran Kas',
                $msg,
                ['setoran_id' => $verifiedSetoran->id, 'status' => $validated['status_setoran']]
            );
        }

        $pesan = $validated['status_setoran'] === 'diterima'
            ? "Setoran {$setoran->nomor_setoran} berhasil diterima dan dicatat ke kas."
            : "Setoran {$setoran->nomor_setoran} ditolak. Transaksi pembayaran terkait telah dilepas agar dapat disetor ulang oleh petugas.";

        return redirect()->route('admin.setoran.index')
            ->with('success', $pesan);
    }
}
