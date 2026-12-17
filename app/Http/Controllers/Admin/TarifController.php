<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisRetribusi;
use App\Models\Tarif;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class TarifController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('tarif.view'), 403);
        $tarifs = Tarif::with('jenisRetribusi')
            ->orderByDesc('periode')
            ->orderBy('jenis_retribusi_id')
            ->paginate(15);

        return view('admin.tarif.index', compact('tarifs'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('tarif.create'), 403);
        $jenisRetribusis = JenisRetribusi::orderBy('kode')->get();

        return view('admin.tarif.create', compact('jenisRetribusis'));
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('tarif.create'), 403);

        $validated = $request->validate([
            'jenis_retribusi_id' => ['required', 'exists:jenis_retribusis,id'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'satuan' => ['required', 'string', 'max:50'],
            'periode' => ['required', 'integer', 'between:2020,2100'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $validated['is_aktif'] = $request->boolean('is_aktif', true);

        $tarif = Tarif::create($validated);

        AuditLogService::record('create', 'tarif', $tarif, null, $validated);

        return redirect()->route('admin.tarif.index')->with('success', 'Data tarif berhasil ditambahkan.');
    }

    public function edit(Tarif $tarif)
    {
        abort_if(! auth()->user()->hasPermission('tarif.update'), 403);
        $jenisRetribusis = JenisRetribusi::orderBy('kode')->get();

        return view('admin.tarif.edit', compact('tarif', 'jenisRetribusis'));
    }

    public function update(Request $request, Tarif $tarif)
    {
        abort_if(! auth()->user()->hasPermission('tarif.update'), 403);

        $validated = $request->validate([
            'jenis_retribusi_id' => ['required', 'exists:jenis_retribusis,id'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'satuan' => ['required', 'string', 'max:50'],
            'periode' => ['required', 'integer', 'between:2020,2100'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $validated['is_aktif'] = $request->boolean('is_aktif');
        $oldValues = $tarif->only(['jenis_retribusi_id', 'nominal', 'satuan', 'periode', 'is_aktif']);

        $tarif->update($validated);

        AuditLogService::record('update', 'tarif', $tarif, $oldValues, $validated);

        return redirect()->route('admin.tarif.index')->with('success', 'Data tarif berhasil diperbarui.');
    }

    public function destroy(Tarif $tarif)
    {
        abort_if(! auth()->user()->hasPermission('tarif.delete'), 403);
        $oldValues = $tarif->only(['jenis_retribusi_id', 'nominal', 'satuan', 'periode', 'is_aktif']);
        $tarif->delete();

        AuditLogService::record('delete', 'tarif', $tarif, $oldValues, null);

        return redirect()->route('admin.tarif.index')->with('success', 'Data tarif berhasil dihapus.');
    }
}
