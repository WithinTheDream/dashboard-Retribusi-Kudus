<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BroadcastNotification;
use App\Models\Kecamatan;
use App\Models\Desa;
use App\Models\User;
use App\Models\WajibRetribusi;
use App\Services\FcmNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BroadcastNotificationController extends Controller
{
    /**
     * Menampilkan riwayat broadcast pengumuman.
     */
    public function index()
    {
        $broadcasts = BroadcastNotification::with('creator')
            ->latest()
            ->paginate(10);

        return view('admin.broadcast.index', compact('broadcasts'));
    }

    /**
     * Form pembuatan broadcast notifikasi baru.
     */
    public function create()
    {
        $kecamatans = Kecamatan::with('desas')->orderBy('nama_kecamatan')->get();
        $desas = Desa::with('kecamatan')->orderBy('nama_desa')->get();

        $totalWarga = User::where(function ($q) {
            $q->whereHas('roleRelation', fn($sub) => $sub->where('name', 'user'))
              ->orWhere('role', 'user');
        })->count();

        $totalPetugas = User::where(function ($q) {
            $q->whereHas('roleRelation', fn($sub) => $sub->where('name', 'petugas'))
              ->orWhere('role', 'petugas');
        })->count();

        $totalDeviceAktif = User::whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->count();

        return view('admin.broadcast.create', compact(
            'kecamatans',
            'desas',
            'totalWarga',
            'totalPetugas',
            'totalDeviceAktif'
        ));
    }

    /**
     * Memproses dan mengirim broadcast pengumuman ke target pengguna via FCM.
     */
    public function store(Request $request, FcmNotificationService $fcmService)
    {
        $request->validate([
            'judul'            => 'required|string|max:150',
            'pesan'            => 'required|string|max:500',
            'target_tipe'      => 'required|in:semua_warga,kecamatan,desa,petugas',
            'target_kecamatan' => 'nullable|string',
            'target_desa'      => 'nullable|string',
        ]);

        $targetNilai = null;
        $userQuery = User::query();

        switch ($request->target_tipe) {
            case 'kecamatan':
                $targetNilai = $request->target_kecamatan;
                // Cari warga yang memiliki Wajib Retribusi di kecamatan ini
                $userQuery->whereHas('wajibRetribusis', function ($q) use ($targetNilai) {
                    $q->where('kecamatan_id', $targetNilai)
                      ->orWhereHas('kecamatan', fn($k) => $k->where('nama_kecamatan', $targetNilai));
                });
                break;

            case 'desa':
                $targetNilai = $request->target_desa;
                // Cari warga yang memiliki Wajib Retribusi di desa ini
                $userQuery->whereHas('wajibRetribusis', function ($q) use ($targetNilai) {
                    $q->where('desa_id', $targetNilai)
                      ->orWhereHas('desa', fn($d) => $d->where('nama_desa', $targetNilai));
                });
                break;

            case 'petugas':
                $userQuery->where(function ($q) {
                    $q->whereHas('roleRelation', fn($sub) => $sub->where('name', 'petugas'))
                      ->orWhere('role', 'petugas');
                });
                break;

            case 'semua_warga':
            default:
                $userQuery->where(function ($q) {
                    $q->whereHas('roleRelation', fn($sub) => $sub->where('name', 'user'))
                      ->orWhere('role', 'user');
                });
                break;
        }

        $users = $userQuery->get();
        $totalTarget = $users->count();
        $totalTerkirim = 0;

        foreach ($users as $user) {
            if (!empty($user->fcm_token)) {
                $sent = $fcmService->sendToToken(
                    $user->fcm_token,
                    $request->judul,
                    $request->pesan,
                    [
                        'type'         => 'broadcast',
                        'target_tipe'  => $request->target_tipe,
                        'target_nilai' => (string) ($targetNilai ?? ''),
                        'timestamp'    => now()->toIso8601String(),
                    ]
                );

                if ($sent) {
                    $totalTerkirim++;
                }
            }
        }

        BroadcastNotification::create([
            'judul'          => $request->judul,
            'pesan'          => $request->pesan,
            'target_tipe'    => $request->target_tipe,
            'target_nilai'   => $targetNilai,
            'total_target'   => $totalTarget,
            'total_terkirim' => $totalTerkirim,
            'created_by'     => auth()->id(),
        ]);

        Log::info("Broadcast Pengumuman dikirim oleh Admin ID " . auth()->id() . ": '{$request->judul}' ke {$totalTerkirim}/{$totalTarget} target.");

        return redirect()->route('admin.broadcast.index')->with(
            'success',
            "Pengumuman berhasil disiarkan! Notifikasi terkirim ke {$totalTerkirim} perangkat aktif dari {$totalTarget} pengguna target."
        );
    }
}
