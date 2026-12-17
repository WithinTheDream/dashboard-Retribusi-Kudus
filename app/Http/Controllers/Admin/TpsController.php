<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Tps;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TpsController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('tps.view'), 403);

        $tpsList = Tps::with(['kecamatan', 'desa'])
            ->withCount('wajibRetribusis')
            ->latest()
            ->paginate(10);

        return view('admin.tps.index', compact('tpsList'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('tps.create'), 403);

        $kecamatans = Kecamatan::orderBy('kecamatan')->get();
        $selectedKecId = old('kecamatan_id');
        $desas = $selectedKecId ? Desa::where('kec_id', $selectedKecId)->orderBy('desa')->get() : collect();

        return view('admin.tps.create', compact('kecamatans', 'desas'));
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('tps.create'), 403);

        $validated = $request->validate([
            'kode_tps' => ['required', 'string', 'max:50', 'unique:tps,kode_tps'],
            'nama_tps' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'required',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'kapasitas' => ['nullable', 'string', 'max:100'],
            'jadwal_hari' => ['required', 'string', 'max:100'],
            'interval_hari' => ['required', 'integer', 'between:1,30'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $validated['status_aktif'] = $request->boolean('status_aktif', true);
        $validated['qr_code'] = Tps::generateUniqueQrCode();

        $tps = Tps::create($validated);

        AuditLogService::record('create', 'tps', $tps, null, [
            'kode_tps' => $tps->kode_tps,
            'nama_tps' => $tps->nama_tps,
        ]);

        return redirect()->route('admin.tps.index')->with('success', 'Master data TPS berhasil ditambahkan.');
    }

    public function edit(Tps $tp)
    {
        abort_if(! auth()->user()->hasPermission('tps.update'), 403);

        $tps = $tp;
        $kecamatans = Kecamatan::orderBy('kecamatan')->get();
        $selectedKecId = old('kecamatan_id', $tps->kecamatan_id);
        $desas = $selectedKecId ? Desa::where('kec_id', $selectedKecId)->orderBy('desa')->get() : collect();

        return view('admin.tps.edit', compact('tps', 'kecamatans', 'desas'));
    }

    public function update(Request $request, Tps $tp)
    {
        abort_if(! auth()->user()->hasPermission('tps.update'), 403);

        $tps = $tp;
        $validated = $request->validate([
            'kode_tps' => ['required', 'string', 'max:50', Rule::unique('tps', 'kode_tps')->ignore($tps->id)],
            'nama_tps' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'required',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'kapasitas' => ['nullable', 'string', 'max:100'],
            'jadwal_hari' => ['required', 'string', 'max:100'],
            'interval_hari' => ['required', 'integer', 'between:1,30'],
            'status_aktif' => ['nullable', 'boolean'],
        ]);

        $validated['status_aktif'] = $request->boolean('status_aktif');
        $tps->update($validated);

        AuditLogService::record('update', 'tps', $tps, null, [
            'kode_tps' => $tps->kode_tps,
            'status_aktif' => $tps->status_aktif,
        ]);

        return redirect()->route('admin.tps.index')->with('success', 'Data TPS berhasil diperbarui.');
    }

    public function destroy(Tps $tp)
    {
        abort_if(! auth()->user()->hasPermission('tps.delete'), 403);

        $tps = $tp;
        if ($tps->pengambilanSampahs()->exists()) {
            return back()->with('error', 'TPS tidak dapat dihapus karena sudah memiliki riwayat pengambilan sampah.');
        }

        $tps->delete();

        AuditLogService::record('delete', 'tps', $tps, ['kode_tps' => $tps->kode_tps], null);

        return redirect()->route('admin.tps.index')->with('success', 'Data TPS berhasil dihapus.');
    }
}
