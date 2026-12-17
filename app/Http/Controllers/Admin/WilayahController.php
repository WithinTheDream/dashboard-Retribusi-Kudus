<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('wilayah.view'), 403);
        $kecamatan = Kecamatan::with('desas')->get();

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
        $request->validate([
            'kecamatan' => 'required|string|max:255',
        ]);

        Kecamatan::create([
            'kecamatan' => $request->kecamatan,
        ]);

        return redirect()->route('admin.wilayah.index')->with('success', 'Kecamatan berhasil ditambahkan.');
    }

    public function edit($id)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.update'), 403);
        $kecamatan = Kecamatan::findOrFail($id);

        return view('admin.wilayah.edit', compact('kecamatan'));
    }

    public function update(Request $request, $id)
    {
        abort_if(! auth()->user()->hasPermission('wilayah.update'), 403);
        $request->validate([
            'kecamatan' => 'required|string|max:255',
        ]);

        $kecamatan = Kecamatan::findOrFail($id);
        $kecamatan->update([
            'kecamatan' => $request->kecamatan,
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
            $kecamatan->delete();
        } catch (QueryException) {
            return back()->with('error', 'Kecamatan tidak dapat dihapus karena masih digunakan oleh data lain di sistem.');
        }

        return redirect()->route('admin.wilayah.index')->with('success', 'Kecamatan berhasil dihapus.');
    }
}
