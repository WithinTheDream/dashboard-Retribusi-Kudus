<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('users.view'), 403);

        $penggunas = User::with('roleRelation')->latest()->paginate(10);

        return view('admin.pengguna.index', compact('penggunas'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('users.create'), 403);

        $roles = $this->assignableRoles();

        return view('admin.pengguna.create', compact('roles'));
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('users.create'), 403);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        $targetRole = Role::findOrFail($validated['role_id']);
        if ($targetRole->name === 'super_admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat membuat akun Super Admin.');
        }

        $user = User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $validated['username'],
            'email' => strtolower($validated['email']),
            'no_hp' => $validated['no_hp'],
            'password' => $validated['password'],
            'role' => $targetRole->name,
            'role_id' => $targetRole->id,
        ]);

        AuditLogService::record('create', 'users', $user, null, [
            'username' => $user->username,
            'email' => $user->email,
            'role' => $targetRole->name,
        ]);

        return redirect()
            ->route('admin.pengguna.index')
            ->with('success', 'Data pengguna berhasil ditambahkan.');
    }

    public function edit(User $pengguna)
    {
        abort_if(! auth()->user()->hasPermission('users.update'), 403);

        if ($pengguna->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah akun Super Admin.');
        }

        $roles = $this->assignableRoles();

        return view('admin.pengguna.edit', compact('pengguna', 'roles'));
    }

    public function update(Request $request, User $pengguna)
    {
        abort_if(! auth()->user()->hasPermission('users.update'), 403);

        if ($pengguna->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah akun Super Admin.');
        }

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'max:255', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($pengguna->id),
            ],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($pengguna->id),
            ],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        $targetRole = Role::findOrFail($validated['role_id']);
        if ($targetRole->name === 'super_admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat menetapkan role Super Admin.');
        }

        // Cegah Super Admin menurunkan role dirinya sendiri jika ia satu-satunya Super Admin
        if ($pengguna->id === auth()->id() && $pengguna->isSuperAdmin() && $targetRole->name !== 'super_admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role Super Admin milik Anda sendiri.');
        }

        $oldValues = [
            'nama_lengkap' => $pengguna->nama_lengkap,
            'username' => $pengguna->username,
            'email' => $pengguna->email,
            'role' => $pengguna->canonicalRole(),
        ];

        $updateData = [
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $validated['username'],
            'email' => strtolower($validated['email']),
            'no_hp' => $validated['no_hp'],
            'role' => $targetRole->name,
            'role_id' => $targetRole->id,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $pengguna->update($updateData);

        AuditLogService::record('update', 'users', $pengguna, $oldValues, [
            'nama_lengkap' => $pengguna->nama_lengkap,
            'username' => $pengguna->username,
            'email' => $pengguna->email,
            'role' => $targetRole->name,
            'password_changed' => ! empty($validated['password']),
        ]);

        return redirect()
            ->route('admin.pengguna.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $pengguna)
    {
        abort_if(! auth()->user()->hasPermission('users.delete'), 403);

        if ($pengguna->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($pengguna->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus akun Super Admin.');
        }

        if (
            $pengguna->pembayarans()->exists()
            || $pengguna->setorans()->exists()
            || $pengguna->pengajuans()->exists()
            || $pengguna->wajibRetribusis()->exists()
        ) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena masih memiliki riwayat transaksi atau pengajuan.');
        }

        $oldValues = [
            'username' => $pengguna->username,
            'email' => $pengguna->email,
            'role' => $pengguna->canonicalRole(),
        ];

        $pengguna->penugasanWilayahs()->delete();
        $pengguna->tokens()->delete();
        $pengguna->delete();

        AuditLogService::record('delete', 'users', $pengguna, $oldValues, null);

        return redirect()
            ->route('admin.pengguna.index')
            ->with('success', 'Data pengguna berhasil dihapus.');
    }

    private function assignableRoles()
    {
        $query = Role::orderBy('id');
        if (! auth()->user()->isSuperAdmin()) {
            $query->where('name', '!=', 'super_admin');
        }

        return $query->get();
    }
}
