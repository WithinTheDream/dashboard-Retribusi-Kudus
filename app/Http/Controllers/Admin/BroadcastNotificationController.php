<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BroadcastNotification;
use App\Models\Desa;
use App\Models\DeviceToken;
use App\Models\Kecamatan;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\FcmNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BroadcastNotificationController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('broadcast.view'), 403);

        $broadcasts = BroadcastNotification::with('creator')
            ->latest()
            ->paginate(12);

        $canCreate = auth()->user()->hasPermission('broadcast.create');

        return view('admin.broadcast.index', compact('broadcasts', 'canCreate'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('broadcast.create'), 403);

        $kecamatans = Kecamatan::with('desas')->orderBy('kecamatan')->get();
        $desas = Desa::with('kecamatan')->orderBy('desa')->get();

        $totalWarga = $this->buildAudienceQuery('semua_warga')->count();
        $totalPetugas = $this->buildAudienceQuery('petugas')->count();
        $totalDeviceAktif = DeviceToken::distinct('user_id')->count('user_id');

        return view('admin.broadcast.create', compact(
            'kecamatans',
            'desas',
            'totalWarga',
            'totalPetugas',
            'totalDeviceAktif',
        ));
    }

    public function preview(Request $request, FcmNotificationService $fcmService): JsonResponse
    {
        abort_if(! auth()->user()->hasPermission('broadcast.create'), 403);

        $validated = $request->validate([
            'target_tipe' => ['required', 'in:semua_warga,belum_bayar_bulan_ini,kecamatan,desa,petugas'],
            'target_kecamatan' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'target_desa' => ['nullable', 'integer', 'exists:desas,id'],
        ]);

        $targetNilai = $this->resolveTargetNilai($validated);
        $users = $this->buildAudienceQuery($validated['target_tipe'], $targetNilai)
            ->withCount('deviceTokens')
            ->get(['id', 'nama_lengkap', 'email']);

        $eligibleUsers = 0;
        $totalDevices = 0;
        $blockedByPreference = 0;

        foreach ($users as $user) {
            if (! $fcmService->isNotificationAllowed($user->id, FcmNotificationService::TYPE_BROADCAST)) {
                $blockedByPreference++;

                continue;
            }
            if ($user->device_tokens_count > 0) {
                $eligibleUsers++;
                $totalDevices += (int) $user->device_tokens_count;
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'total_users' => $users->count(),
                'eligible_users' => $eligibleUsers,
                'total_devices' => $totalDevices,
                'blocked_by_preference' => $blockedByPreference,
                'without_device_token' => max(0, $users->count() - $eligibleUsers - $blockedByPreference),
            ],
        ]);
    }

    public function store(Request $request, FcmNotificationService $fcmService)
    {
        abort_if(! auth()->user()->hasPermission('broadcast.create'), 403);

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'pesan' => ['required', 'string', 'max:500'],
            'target_tipe' => ['required', 'in:semua_warga,belum_bayar_bulan_ini,kecamatan,desa,petugas'],
            'target_kecamatan' => ['required_if:target_tipe,kecamatan', 'nullable', 'integer', 'exists:kecamatans,id'],
            'target_desa' => ['required_if:target_tipe,desa', 'nullable', 'integer', 'exists:desas,id'],
        ]);

        $targetNilai = $this->resolveTargetNilai($validated);
        $users = $this->buildAudienceQuery($validated['target_tipe'], $targetNilai)
            ->withCount('deviceTokens')
            ->get();

        $totalTarget = $users->count();
        $totalPerangkatAktif = 0;
        $totalTerkirim = 0;

        foreach ($users as $user) {
            if ($user->device_tokens_count > 0 && $fcmService->isNotificationAllowed($user->id, FcmNotificationService::TYPE_BROADCAST)) {
                $totalPerangkatAktif++;
            }

            // Jangan pernah mengirim live HTTP push saat automated test
            if (app()->runningUnitTests()) {
                continue;
            }

            $sent = $fcmService->sendToUser(
                $user,
                FcmNotificationService::TYPE_BROADCAST,
                $validated['judul'],
                $validated['pesan'],
                [
                    'target_tipe' => $validated['target_tipe'],
                    'target_nilai' => (string) ($targetNilai ?? ''),
                ]
            );

            if ($sent) {
                $totalTerkirim++;
            }
        }

        $targetLabel = $this->resolveTargetLabel($validated['target_tipe'], $targetNilai);

        $broadcast = BroadcastNotification::create([
            'judul' => trim($validated['judul']),
            'pesan' => trim($validated['pesan']),
            'target_tipe' => $validated['target_tipe'],
            'target_nilai' => $targetLabel,
            'total_target' => $totalTarget,
            'total_perangkat_aktif' => $totalPerangkatAktif,
            'total_terkirim' => $totalTerkirim,
            'created_by' => auth()->id(),
        ]);

        AuditLogService::record('create', 'broadcast_notification', $broadcast, null, [
            'judul' => $broadcast->judul,
            'target_tipe' => $broadcast->target_tipe,
            'target_nilai' => $broadcast->target_nilai,
            'total_target' => $totalTarget,
            'total_perangkat_aktif' => $totalPerangkatAktif,
            'total_terkirim' => $totalTerkirim,
        ]);

        $fcmConfigured = ! empty(config('services.fcm.server_key'))
            || (! empty(config('services.fcm.project_id')) && ! empty(config('services.fcm.access_token')));

        if (! $fcmConfigured) {
            return redirect()
                ->route('admin.broadcast.index')
                ->with('warning', "Broadcast tercatat untuk {$totalPerangkatAktif} pengguna berperangkat aktif (dari {$totalTarget} target), namun pengiriman push dilewati karena kredensial FCM belum dikonfigurasi di .env.");
        }

        return redirect()
            ->route('admin.broadcast.index')
            ->with('success', "Broadcast berhasil diproses: terkirim ke {$totalTerkirim} dari {$totalPerangkatAktif} perangkat aktif ({$totalTarget} pengguna target).");
    }

    private function resolveTargetNilai(array $validated): ?int
    {
        return match ($validated['target_tipe']) {
            'kecamatan' => isset($validated['target_kecamatan']) ? (int) $validated['target_kecamatan'] : null,
            'desa' => isset($validated['target_desa']) ? (int) $validated['target_desa'] : null,
            default => null,
        };
    }

    private function resolveTargetLabel(string $tipe, ?int $targetNilai): ?string
    {
        return match ($tipe) {
            'kecamatan' => $targetNilai ? Kecamatan::find($targetNilai)?->kecamatan : null,
            'desa' => $targetNilai ? Desa::find($targetNilai)?->desa : null,
            default => null,
        };
    }

    private function buildAudienceQuery(string $tipe, ?int $targetNilai = null): Builder
    {
        $query = User::query();

        return match ($tipe) {
            'kecamatan' => $query->whereHas('wajibRetribusis', function ($q) use ($targetNilai) {
                $q->where('status_aktif', true)->where('kecamatan_id', $targetNilai);
            }),
            'desa' => $query->whereHas('wajibRetribusis', function ($q) use ($targetNilai) {
                $q->where('status_aktif', true)->where('desa_id', $targetNilai);
            }),
            'belum_bayar_bulan_ini' => $query->whereHas('wajibRetribusis.tagihans', function ($q) {
                $now = now('Asia/Jakarta');
                $q->where('bulan', $now->month)
                    ->where('tahun', $now->year)
                    ->where('status', 'belum_bayar');
            }),
            'petugas' => $query->where(function ($q) {
                $q->whereHas('roleRelation', fn ($r) => $r->where('name', 'petugas'))
                    ->orWhere('role', 'petugas');
            }),
            default => $query->where(function ($q) {
                $q->whereHas('roleRelation', fn ($r) => $r->where('name', 'user'))
                    ->orWhere('role', 'user');
            }),
        };
    }
}
