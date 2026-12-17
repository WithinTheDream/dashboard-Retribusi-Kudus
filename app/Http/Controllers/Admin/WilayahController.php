<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WilayahController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('wilayah.view'), 403);
        $kecamatan = Kecamatan::with(['desas' => fn ($q) => $q->orderBy('desa')])
            ->orderBy('kecamatan')
            ->get();

        return view('admin.wilayah.index', compact('kecamatan'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('wilayah.create'), 403);

        return view('admin.wilayah.create');
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.create'), 403);
        $validated = $request->validate([
            'kecamatan' => ['required', 'string', 'max:255', Rule::unique('kecamatans', 'kecamatan')],
        ]);

        $kec = Kecamatan::create([
            'kecamatan' => trim($validated['kecamatan']),
        ]);

        AuditLogService::record('create', 'kecamatan', $kec, null, [
            'kecamatan' => $kec->kecamatan,
        ]);

        return redirect()->route('admin.wilayah.index')->with('success', 'Kecamatan berhasil ditambahkan.');
    }

    public function edit($id)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.update'), 403);
        $kecamatan = Kecamatan::with(['desas' => fn ($q) => $q->orderBy('desa')])->findOrFail($id);

        return view('admin.wilayah.edit', compact('kecamatan'));
    }

    public function update(Request $request, $id)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.update'), 403);
        $kecamatan = Kecamatan::findOrFail($id);

        $validated = $request->validate([
            'kecamatan' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kecamatans', 'kecamatan')->ignore($kecamatan->id),
            ],
        ]);

        $old = ['kecamatan' => $kecamatan->kecamatan];
        $kecamatan->update([
            'kecamatan' => trim($validated['kecamatan']),
        ]);

        AuditLogService::record('update', 'kecamatan', $kecamatan, $old, [
            'kecamatan' => $kecamatan->kecamatan,
        ]);

        return redirect()->route('admin.wilayah.index')->with('success', 'Data kecamatan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.delete'), 403);
        $kecamatan = Kecamatan::findOrFail($id);

        if ($kecamatan->desas()->exists()) {
            return back()->with('error', 'Kecamatan tidak dapat dihapus karena masih memiliki data desa terkait.');
        }

        try {
            $old = ['kecamatan' => $kecamatan->kecamatan];
            AuditLogService::record('delete', 'kecamatan', $kecamatan, $old, null);
            $kecamatan->delete();
        } catch (QueryException) {
            return back()->with('error', 'Kecamatan tidak dapat dihapus karena masih digunakan oleh data lain di sistem.');
        }

        return redirect()->route('admin.wilayah.index')->with('success', 'Kecamatan berhasil dihapus.');
    }

    public function storeDesa(Request $request, Kecamatan $kecamatan)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.create'), 403);

        $validated = $request->validate([
            'desa' => [
                'required',
                'string',
                'max:255',
                Rule::unique('desas', 'desa')->where(fn ($q) => $q->where('kec_id', $kecamatan->id)),
            ],
        ], [
            'desa.unique' => 'Nama desa/kelurahan sudah terdaftar pada kecamatan ini.',
        ]);

        $desa = Desa::create([
            'kec_id' => $kecamatan->id,
            'desa' => trim($validated['desa']),
        ]);

        AuditLogService::record('create', 'desa', $desa, null, [
            'kec_id' => $kecamatan->id,
            'kecamatan' => $kecamatan->kecamatan,
            'desa' => $desa->desa,
        ]);

        return redirect()
            ->route('admin.wilayah.edit', $kecamatan->id)
            ->with('success', "Desa/Kelurahan \"{$desa->desa}\" berhasil ditambahkan.");
    }

    public function updateDesa(Request $request, Desa $desa)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.update'), 403);

        $validated = $request->validate([
            'desa' => [
                'required',
                'string',
                'max:255',
                Rule::unique('desas', 'desa')
                    ->where(fn ($q) => $q->where('kec_id', $desa->kec_id))
                    ->ignore($desa->id),
            ],
            'kec_id' => ['nullable', 'exists:kecamatans,id'],
        ], [
            'desa.unique' => 'Nama desa/kelurahan sudah terdaftar pada kecamatan ini.',
        ]);

        $old = ['kec_id' => $desa->kec_id, 'desa' => $desa->desa];
        $desa->update([
            'desa' => trim($validated['desa']),
            'kec_id' => $validated['kec_id'] ?? $desa->kec_id,
        ]);

        AuditLogService::record('update', 'desa', $desa, $old, [
            'kec_id' => $desa->kec_id,
            'desa' => $desa->desa,
        ]);

        return redirect()
            ->route('admin.wilayah.edit', $desa->kec_id)
            ->with('success', "Data desa \"{$desa->desa}\" berhasil diperbarui.");
    }

    public function destroyDesa(Desa $desa)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.delete'), 403);

        $kecId = $desa->kec_id;
        $namaDesa = $desa->desa;

        if (
            $desa->wajibRetribusi()->exists()
            || $desa->pengajuans()->exists()
            || $desa->tps()->exists()
            || $desa->penugasanWilayahs()->exists()
        ) {
            return redirect()
                ->route('admin.wilayah.edit', $kecId)
                ->with('error', "Desa \"{$namaDesa}\" tidak dapat dihapus karena masih digunakan oleh Wajib Retribusi, Pengajuan, TPS, atau Penugasan Petugas.");
        }

        try {
            $old = ['kec_id' => $kecId, 'desa' => $namaDesa];
            AuditLogService::record('delete', 'desa', $desa, $old, null);
            $desa->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.wilayah.edit', $kecId)
                ->with('error', "Desa \"{$namaDesa}\" tidak dapat dihapus karena masih terhubung dengan data lain.");
        }

        return redirect()
            ->route('admin.wilayah.edit', $kecId)
            ->with('success', "Desa \"{$namaDesa}\" berhasil dihapus.");
    }
}
