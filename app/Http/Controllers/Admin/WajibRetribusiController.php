<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\PengajuanWajibRetribusi;
use App\Models\Tps;
use App\Models\User;
use App\Models\WajibRetribusi;
use App\Services\AuditLogService;
use App\Services\WilayahAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WajibRetribusiController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('wajib_retribusi.view'), 403);
        $wajibRetribusis = WajibRetribusi::with(['kecamatan', 'desa', 'jenisRetribusi', 'tps'])
            ->latest()
            ->paginate(10);

        return view('admin.wajib-retribusi.index', compact('wajibRetribusis'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('wajib_retribusi.create'), 403);
        $jenisRetribusis = JenisRetribusi::orderBy('kode')->get();
        $kecamatans = Kecamatan::orderBy('kecamatan')->get();
        $selectedKecId = old('kecamatan_id');
        $desas = $selectedKecId ? Desa::where('kec_id', $selectedKecId)->orderBy('desa')->get() : collect();
        $tpsList = Tps::where('status_aktif', true)->orderBy('nama_tps')->get();
        $wargaUsers = User::where('role', 'user')->orderBy('nama_lengkap')->get();

        return view('admin.wajib-retribusi.create', compact(
            'jenisRetribusis', 'kecamatans', 'desas', 'tpsList', 'wargaUsers'
        ));
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('wajib_retribusi.create'), 403);

        if ($request->filled('koordinat') && (! $request->filled('latitude') || ! $request->filled('longitude'))) {
            $parts = preg_split('/[,\s]+/', trim((string) $request->input('koordinat')));
            if (count($parts) >= 2) {
                $request->merge([
                    'latitude' => $parts[0],
                    'longitude' => $parts[1],
                ]);
            }
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:255', 'unique:wajib_retribusis,kode'],
            'user_id' => ['nullable', 'exists:users,id'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'nama_usaha' => ['nullable', 'string', 'max:255'],
            'jenis_retribusi_id' => ['required', 'exists:jenis_retribusis,id'],
            'tps_id' => ['nullable', 'exists:tps,id'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'required',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'alamat' => ['required', 'string'],
            'rt' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'rw' => ['required', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'no_hp' => ['required', 'string', 'max:20'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $validated['status_aktif'] = $request->boolean('status_aktif', true);
        $validated['rt'] = WilayahAccessService::normalizeRw($validated['rt']);
        $validated['rw'] = WilayahAccessService::normalizeRw($validated['rw']);

        $ownerUserId = $validated['user_id'] ?? auth()->id();

        $wr = DB::transaction(function () use ($validated, $ownerUserId) {
            $pengajuan = PengajuanWajibRetribusi::create([
                'nomor_pengajuan' => 'REG-ADM-'.date('YmdHis').'-'.strtoupper(Str::random(4)),
                'user_id' => $ownerUserId,
                'jenis_retribusi_id' => $validated['jenis_retribusi_id'],
                'nik' => $validated['nik'],
                'nama_lengkap' => $validated['nama_lengkap'],
                'nama_usaha' => $validated['nama_usaha'] ?? null,
                'kecamatan_id' => $validated['kecamatan_id'],
                'desa_id' => $validated['desa_id'],
                'alamat' => $validated['alamat'],
                'rt' => $validated['rt'],
                'rw' => $validated['rw'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'no_hp' => $validated['no_hp'],
                'status_pengajuan' => 'disetujui',
                'catatan_admin' => 'Didaftarkan manual oleh Admin',
            ]);

            $validated['user_id'] = $ownerUserId;
            $validated['pengajuan_id'] = $pengajuan->id;
            $validated['qr_code'] = WajibRetribusi::generateUniqueQrCode();

            return WajibRetribusi::create($validated);
        });

        AuditLogService::record('create', 'wajib_retribusi', $wr, null, [
            'kode' => $wr->kode,
            'nama_lengkap' => $wr->nama_lengkap,
        ]);

        return redirect()
            ->route('admin.wajib-retribusi.index')
            ->with('success', 'Data wajib retribusi berhasil ditambahkan.');
    }

    public function show(WajibRetribusi $wajibRetribusi)
    {
        abort_if(! auth()->user()->hasPermission('wajib_retribusi.view'), 403);
        $wajibRetribusi->load(['kecamatan', 'desa', 'jenisRetribusi', 'tps', 'tagihans', 'pengajuan']);

        return view('admin.wajib-retribusi.show', compact('wajibRetribusi'));
    }

    public function edit(WajibRetribusi $wajibRetribusi)
    {
        abort_if(! auth()->user()->hasPermission('wajib_retribusi.update'), 403);
        $jenisRetribusis = JenisRetribusi::orderBy('kode')->get();
        $kecamatans = Kecamatan::orderBy('kecamatan')->get();
        $selectedKecId = old('kecamatan_id', $wajibRetribusi->kecamatan_id);
        $desas = $selectedKecId ? Desa::where('kec_id', $selectedKecId)->orderBy('desa')->get() : collect();
        $tpsList = Tps::where('status_aktif', true)->orderBy('nama_tps')->get();

        return view('admin.wajib-retribusi.edit', compact(
            'wajibRetribusi', 'jenisRetribusis', 'kecamatans', 'desas', 'tpsList'
        ));
    }

    public function update(Request $request, WajibRetribusi $wajibRetribusi)
    {
        abort_if(! auth()->user()->hasPermission('wajib_retribusi.update'), 403);

        if ($request->filled('koordinat') && (! $request->filled('latitude') || ! $request->filled('longitude'))) {
            $parts = preg_split('/[,\s]+/', trim((string) $request->input('koordinat')));
            if (count($parts) >= 2) {
                $request->merge([
                    'latitude' => $parts[0],
                    'longitude' => $parts[1],
                ]);
            }
        }

        $validated = $request->validate([
            'kode' => [
                'required', 'string', 'max:255',
                Rule::unique('wajib_retribusis', 'kode')->ignore($wajibRetribusi->id),
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'nama_usaha' => ['nullable', 'string', 'max:255'],
            'jenis_retribusi_id' => ['required', 'exists:jenis_retribusis,id'],
            'tps_id' => ['nullable', 'exists:tps,id'],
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
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $validated['status_aktif'] = $request->boolean('status_aktif');
        $validated['rt'] = WilayahAccessService::normalizeRw($validated['rt']);
        $validated['rw'] = WilayahAccessService::normalizeRw($validated['rw']);

        $wajibRetribusi->update($validated);

        AuditLogService::record('update', 'wajib_retribusi', $wajibRetribusi, null, [
            'kode' => $wajibRetribusi->kode,
            'status_aktif' => $wajibRetribusi->status_aktif,
        ]);

        return redirect()
            ->route('admin.wajib-retribusi.index')
            ->with('success', 'Data wajib retribusi berhasil diperbarui.');
    }

    public function destroy(WajibRetribusi $wajibRetribusi)
    {
        abort_if(! auth()->user()->hasPermission('wajib_retribusi.delete'), 403);
        if ($wajibRetribusi->tagihans()->exists() || $wajibRetribusi->pengambilanSampahs()->exists()) {
            return back()->with(
                'error',
                'Wajib retribusi tidak dapat dihapus karena sudah memiliki tagihan atau riwayat pengambilan sampah.'
            );
        }

        $wajibRetribusi->delete();

        return redirect()
            ->route('admin.wajib-retribusi.index')
            ->with('success', 'Data wajib retribusi berhasil dihapus.');
    }

    public function getDesaByKecamatan(Kecamatan $kecamatan)
    {
        $desas = $kecamatan->desas()->select('id', 'desa')->orderBy('desa')->get();

        return response()->json($desas);
    }
}
