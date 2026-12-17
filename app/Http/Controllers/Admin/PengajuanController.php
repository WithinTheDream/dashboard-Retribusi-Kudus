<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\DokumenPengajuan;
use App\Models\HistoriPengajuan;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\PengajuanWajibRetribusi;
use App\Models\WajibRetribusi;
use App\Services\AuditLogService;
use App\Services\FcmNotificationService;
use App\Services\TpsAssignmentService;
use App\Services\WilayahAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('pengajuan.view'), 403);

        $pengajuans = PengajuanWajibRetribusi::with([
            'kecamatan', 'desa', 'jenisRetribusi', 'user', 'dokumen',
        ])->latest()->paginate(10);

        return view('admin.pengajuan.index', compact('pengajuans'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('pengajuan.create'), 403);

        $jenisRetribusis = JenisRetribusi::orderBy('kode')->get();
        $kecamatans = Kecamatan::orderBy('kecamatan')->get();
        $selectedKecId = old('kecamatan_id');
        $desas = $selectedKecId ? Desa::where('kec_id', $selectedKecId)->orderBy('desa')->get() : collect();

        return view('admin.pengajuan.create', compact(
            'jenisRetribusis', 'kecamatans', 'desas'
        ));
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('pengajuan.create'), 403);

        $this->mergeCoordinates($request);

        $validated = $request->validate([
            'nomor_pengajuan' => [
                'required', 'string', 'max:255',
                'unique:pengajuan_wajib_retribusis,nomor_pengajuan',
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'nama_usaha' => ['nullable', 'string', 'max:255'],
            'jenis_retribusi_id' => ['required', 'exists:jenis_retribusis,id'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'required',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'alamat' => ['required', 'string'],
            'rt' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'rw' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'no_hp' => ['required', 'string', 'max:20'],
            'status_pengajuan' => [
                'required', 'in:menunggu,perbaikan,survey,ditolak,disetujui',
            ],
            'catatan_admin' => ['nullable', 'string'],
        ]);

        if ($validated['status_pengajuan'] !== 'menunggu' && ! auth()->user()->hasPermission('pengajuan.verify')) {
            abort(403, 'Anda tidak memiliki izin untuk memverifikasi status pengajuan.');
        }

        $validated['user_id'] = auth()->id();
        $validated['rt'] = WilayahAccessService::normalizeRw($validated['rt']);
        $validated['rw'] = WilayahAccessService::normalizeRw($validated['rw']);

        $pengajuan = DB::transaction(function () use ($validated) {
            $pengajuan = PengajuanWajibRetribusi::create($validated);

            HistoriPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status' => $pengajuan->status_pengajuan,
                'catatan' => $pengajuan->catatan_admin ?: 'Dibuat oleh admin.',
                'user_id' => auth()->id(),
            ]);

            if ($pengajuan->status_pengajuan === 'disetujui') {
                $this->ensureWajibRetribusiCreated($pengajuan);
            }

            return $pengajuan;
        });

        AuditLogService::record('create', 'pengajuan', $pengajuan, null, [
            'nomor_pengajuan' => $pengajuan->nomor_pengajuan,
            'status_pengajuan' => $pengajuan->status_pengajuan,
        ]);

        return redirect()
            ->route('admin.pengajuan.index')
            ->with('success', 'Data pengajuan berhasil ditambahkan.');
    }

    public function edit(PengajuanWajibRetribusi $pengajuan)
    {
        abort_if(
            ! auth()->user()->hasPermission('pengajuan.update') && ! auth()->user()->hasPermission('pengajuan.verify'),
            403
        );

        $pengajuan->load(['dokumen', 'histori.user', 'user']);
        $jenisRetribusis = JenisRetribusi::orderBy('kode')->get();
        $kecamatans = Kecamatan::orderBy('kecamatan')->get();
        $selectedKecId = old('kecamatan_id', $pengajuan->kecamatan_id);
        $desas = $selectedKecId ? Desa::where('kec_id', $selectedKecId)->orderBy('desa')->get() : collect();

        return view('admin.pengajuan.edit', compact(
            'pengajuan', 'jenisRetribusis', 'kecamatans', 'desas'
        ));
    }

    public function update(Request $request, PengajuanWajibRetribusi $pengajuan, FcmNotificationService $fcm)
    {
        abort_if(
            ! auth()->user()->hasPermission('pengajuan.update') && ! auth()->user()->hasPermission('pengajuan.verify'),
            403
        );

        $this->mergeCoordinates($request);

        $validated = $request->validate([
            'nomor_pengajuan' => [
                'required', 'string', 'max:255',
                Rule::unique('pengajuan_wajib_retribusis', 'nomor_pengajuan')->ignore($pengajuan->id),
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'nama_usaha' => ['nullable', 'string', 'max:255'],
            'jenis_retribusi_id' => ['required', 'exists:jenis_retribusis,id'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'required',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'alamat' => ['required', 'string'],
            'rt' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'rw' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'no_hp' => ['required', 'string', 'max:20'],
            'status_pengajuan' => [
                'required', 'in:menunggu,perbaikan,survey,ditolak,disetujui',
            ],
            'catatan_admin' => ['nullable', 'string'],
        ]);

        $oldStatus = $pengajuan->status_pengajuan;
        if ($validated['status_pengajuan'] !== $oldStatus && ! auth()->user()->hasPermission('pengajuan.verify')) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah status verifikasi pengajuan.');
        }

        $validated['rt'] = WilayahAccessService::normalizeRw($validated['rt']);
        $validated['rw'] = WilayahAccessService::normalizeRw($validated['rw']);

        DB::transaction(function () use ($pengajuan, $validated, $oldStatus) {
            $pengajuan->update($validated);

            if ($validated['status_pengajuan'] !== $oldStatus || ! empty($validated['catatan_admin'])) {
                HistoriPengajuan::create([
                    'pengajuan_id' => $pengajuan->id,
                    'status' => $validated['status_pengajuan'],
                    'catatan' => $validated['catatan_admin'] ?: "Status diubah dari {$oldStatus} ke {$validated['status_pengajuan']}.",
                    'user_id' => auth()->id(),
                ]);
            }

            if ($validated['status_pengajuan'] === 'disetujui') {
                $this->ensureWajibRetribusiCreated($pengajuan);
            }
        });

        AuditLogService::record('update', 'pengajuan', $pengajuan, [
            'status_pengajuan' => $oldStatus,
        ], [
            'status_pengajuan' => $validated['status_pengajuan'],
            'catatan_admin' => $validated['catatan_admin'] ?? null,
        ]);

        if ($validated['status_pengajuan'] !== $oldStatus && $pengajuan->user_id) {
            $fcm->sendToUser(
                $pengajuan->user_id,
                FcmNotificationService::TYPE_STATUS,
                'Update Status Pengajuan Retribusi',
                "Pengajuan {$pengajuan->nomor_pengajuan} kini berstatus: ".strtoupper($validated['status_pengajuan']).'.',
                ['pengajuan_id' => $pengajuan->id, 'status' => $validated['status_pengajuan']]
            );
        }

        return redirect()
            ->route('admin.pengajuan.index')
            ->with('success', 'Data pengajuan berhasil diperbarui.');
    }

    public function previewDokumen(DokumenPengajuan $dokumen)
    {
        abort_if(! auth()->user()->hasPermission('pengajuan.view'), 403);

        if (! Storage::disk('local')->exists($dokumen->file_path)) {
            abort(404, 'File dokumen tidak ditemukan di private storage.');
        }

        return Storage::disk('local')->response($dokumen->file_path);
    }

    public function destroy(PengajuanWajibRetribusi $pengajuan)
    {
        abort_if(! auth()->user()->hasPermission('pengajuan.delete'), 403);

        if ($pengajuan->wajibRetribusi()->exists()) {
            return back()->with(
                'error',
                'Pengajuan tidak dapat dihapus karena sudah menjadi wajib retribusi.'
            );
        }

        DB::transaction(function () use ($pengajuan) {
            foreach ($pengajuan->dokumen as $doc) {
                if (Storage::disk('local')->exists($doc->file_path)) {
                    Storage::disk('local')->delete($doc->file_path);
                }
            }
            $pengajuan->delete();
        });

        AuditLogService::record('delete', 'pengajuan', $pengajuan, [
            'nomor_pengajuan' => $pengajuan->nomor_pengajuan,
        ], null);

        return redirect()
            ->route('admin.pengajuan.index')
            ->with('success', 'Data pengajuan berhasil dihapus.');
    }

    private function mergeCoordinates(Request $request): void
    {
        if ($request->filled('koordinat') && (! $request->filled('latitude') || ! $request->filled('longitude'))) {
            $parts = preg_split('/[,\s]+/', trim((string) $request->input('koordinat')));
            if (count($parts) >= 2) {
                $request->merge([
                    'latitude' => $parts[0],
                    'longitude' => $parts[1],
                ]);
            }
        }

        if (! $request->filled('latitude') && $request->filled('lat')) {
            $request->merge(['latitude' => $request->input('lat')]);
        }
        if (! $request->filled('longitude') && $request->filled('lokasi_long')) {
            $request->merge(['longitude' => $request->input('lokasi_long')]);
        }
    }

    private function ensureWajibRetribusiCreated(PengajuanWajibRetribusi $pengajuan): WajibRetribusi
    {
        $existing = WajibRetribusi::where('pengajuan_id', $pengajuan->id)->first();
        if ($existing) {
            return $existing;
        }

        $defaultTps = app(TpsAssignmentService::class)->findEligibleTps(
            $pengajuan->latitude !== null ? (float) $pengajuan->latitude : null,
            $pengajuan->longitude !== null ? (float) $pengajuan->longitude : null,
            $pengajuan->kecamatan_id ? (int) $pengajuan->kecamatan_id : null,
            $pengajuan->desa_id ? (int) $pengajuan->desa_id : null,
        );

        return WajibRetribusi::create([
            'pengajuan_id' => $pengajuan->id,
            'kode' => 'WR-'.date('Ym').str_pad((string) $pengajuan->id, 4, '0', STR_PAD_LEFT),
            'qr_code' => WajibRetribusi::generateUniqueQrCode(),
            'user_id' => $pengajuan->user_id,
            'nik' => $pengajuan->nik,
            'nama_lengkap' => $pengajuan->nama_lengkap,
            'nama_usaha' => $pengajuan->nama_usaha,
            'kecamatan_id' => $pengajuan->kecamatan_id,
            'desa_id' => $pengajuan->desa_id,
            'alamat' => $pengajuan->alamat,
            'rt' => $pengajuan->rt,
            'rw' => $pengajuan->rw,
            'latitude' => $pengajuan->latitude,
            'longitude' => $pengajuan->longitude,
            'no_hp' => $pengajuan->no_hp,
            'jenis_retribusi_id' => $pengajuan->jenis_retribusi_id,
            'tps_id' => $defaultTps?->id,
            'status_aktif' => true,
        ]);
    }
}
