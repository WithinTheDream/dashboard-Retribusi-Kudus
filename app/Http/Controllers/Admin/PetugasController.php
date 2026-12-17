<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\PenugasanWilayah;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\WilayahAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PetugasController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('petugas.view'), 403);

        $petugasList = User::where(function ($query) {
            $query->where('role', 'petugas')
                ->orWhereHas('roleRelation', function ($sub) {
                    $sub->where('name', 'petugas');
                });
        })
            ->with(['penugasanWilayahs.kecamatan', 'penugasanWilayahs.desa'])
            ->latest()
            ->paginate(10);

        return view('admin.petugas.index', compact('petugasList'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('petugas.create'), 403);

        $kecamatans = Kecamatan::orderBy('kecamatan', 'asc')->get();

        return view('admin.petugas.create', compact('kecamatans'));
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('petugas.create'), 403);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'nullable',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'rw' => ['nullable', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'tipe_penugasan' => ['nullable', 'in:penagihan,pengambilan,keduanya'],
        ], [
            'desa_id.exists' => 'Desa yang dipilih tidak sesuai dengan Kecamatan.',
            'rw.regex' => 'RW hanya boleh berisi angka.',
        ]);

        if (! empty($validated['rw']) && empty($validated['desa_id'])) {
            return back()
                ->withErrors(['rw' => 'Pilih Desa terlebih dahulu jika ingin menentukan RW spesifik.'])
                ->withInput();
        }

        $user = DB::transaction(function () use ($validated) {
            $rolePetugas = Role::where('name', 'petugas')->first();

            $user = User::create([
                'nama_lengkap' => $validated['nama_lengkap'],
                'username' => $validated['username'],
                'email' => strtolower($validated['email']),
                'no_hp' => $validated['no_hp'],
                'password' => Hash::make($validated['password']),
                'role' => 'petugas',
                'role_id' => $rolePetugas?->id,
            ]);

            PenugasanWilayah::create([
                'user_id' => $user->id,
                'kecamatan_id' => $validated['kecamatan_id'],
                'desa_id' => ! empty($validated['desa_id']) ? $validated['desa_id'] : null,
                'rw' => WilayahAccessService::normalizeRw($validated['rw'] ?? null),
                'tipe_penugasan' => $validated['tipe_penugasan'] ?? WilayahAccessService::TIPE_KEDUANYA,
            ]);

            return $user;
        });

        AuditLogService::record('create', 'petugas', $user, null, [
            'username' => $user->username,
            'kecamatan_id' => $validated['kecamatan_id'],
            'desa_id' => $validated['desa_id'] ?? null,
            'rw' => WilayahAccessService::normalizeRw($validated['rw'] ?? null),
            'tipe_penugasan' => $validated['tipe_penugasan'] ?? WilayahAccessService::TIPE_KEDUANYA,
        ]);

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', "Petugas '{$user->nama_lengkap}' berhasil ditambahkan dan ditugaskan.");
    }

    public function edit(User $petuga)
    {
        abort_if(! auth()->user()->hasPermission('petugas.update'), 403);
        abort_unless($petuga->isPetugas(), 404, 'Akun tersebut bukan Petugas Lapangan.');

        $petugas = $petuga;
        $petugas->load(['penugasanWilayahs.kecamatan', 'penugasanWilayahs.desa']);

        $penugasan = $petugas->penugasanWilayahs->first();
        $kecamatans = Kecamatan::orderBy('kecamatan', 'asc')->get();
        $selectedKecId = old('kecamatan_id', $penugasan?->kecamatan_id);
        $desas = $selectedKecId ? Desa::where('kec_id', $selectedKecId)->orderBy('desa')->get() : collect();

        return view('admin.petugas.edit', compact('petugas', 'penugasan', 'kecamatans', 'desas'));
    }

    public function update(Request $request, User $petuga)
    {
        abort_if(! auth()->user()->hasPermission('petugas.update'), 403);
        abort_unless($petuga->isPetugas(), 404, 'Akun tersebut bukan Petugas Lapangan.');

        $petugas = $petuga;

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($petugas->id),
            ],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($petugas->id),
            ],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:6'],
            'kecamatan_id' => ['required', 'exists:kecamatans,id'],
            'desa_id' => [
                'nullable',
                Rule::exists('desas', 'id')->where('kec_id', $request->input('kecamatan_id')),
            ],
            'rw' => ['nullable', 'string', 'max:3', 'regex:/^[0-9]+$/'],
            'tipe_penugasan' => ['nullable', 'in:penagihan,pengambilan,keduanya'],
        ], [
            'desa_id.exists' => 'Desa yang dipilih tidak sesuai dengan Kecamatan.',
            'rw.regex' => 'RW hanya boleh berisi angka.',
        ]);

        if (! empty($validated['rw']) && empty($validated['desa_id'])) {
            return back()
                ->withErrors(['rw' => 'Pilih Desa terlebih dahulu jika ingin menentukan RW spesifik.'])
                ->withInput();
        }

        DB::transaction(function () use ($petugas, $validated) {
            $userData = [
                'nama_lengkap' => $validated['nama_lengkap'],
                'username' => $validated['username'],
                'email' => strtolower($validated['email']),
                'no_hp' => $validated['no_hp'],
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $petugas->update($userData);

            PenugasanWilayah::updateOrCreate(
                ['user_id' => $petugas->id],
                [
                    'kecamatan_id' => $validated['kecamatan_id'],
                    'desa_id' => ! empty($validated['desa_id']) ? $validated['desa_id'] : null,
                    'rw' => WilayahAccessService::normalizeRw($validated['rw'] ?? null),
                    'tipe_penugasan' => $validated['tipe_penugasan'] ?? WilayahAccessService::TIPE_KEDUANYA,
                ]
            );
        });

        AuditLogService::record('update', 'petugas', $petugas, null, [
            'kecamatan_id' => $validated['kecamatan_id'],
            'desa_id' => $validated['desa_id'] ?? null,
            'rw' => WilayahAccessService::normalizeRw($validated['rw'] ?? null),
            'tipe_penugasan' => $validated['tipe_penugasan'] ?? WilayahAccessService::TIPE_KEDUANYA,
        ]);

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', "Data petugas '{$petugas->nama_lengkap}' dan penugasan wilayah berhasil diperbarui.");
    }

    public function destroy(User $petuga)
    {
        abort_if(! auth()->user()->hasPermission('petugas.delete'), 403);
        abort_unless($petuga->isPetugas(), 404, 'Akun tersebut bukan Petugas Lapangan.');

        $petugas = $petuga;

        if ($petugas->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($petugas->pembayarans()->exists() || $petugas->setorans()->exists()) {
            return back()->with('error', 'Petugas tidak dapat dihapus karena masih memiliki riwayat pembayaran atau setoran.');
        }

        DB::transaction(function () use ($petugas) {
            PenugasanWilayah::where('user_id', $petugas->id)->delete();
            $petugas->tokens()->delete();
            $petugas->delete();
        });

        AuditLogService::record('delete', 'petugas', $petugas, ['username' => $petugas->username], null);

        return redirect()
            ->route('admin.petugas.index')
            ->with('success', 'Akun petugas dan penugasan wilayah berhasil dihapus.');
    }
}
