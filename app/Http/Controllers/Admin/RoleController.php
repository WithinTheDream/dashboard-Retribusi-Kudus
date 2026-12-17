<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('roles.view'), 403);
        $roles = Role::withCount('users', 'permissions')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        abort_if(! auth()->user()->hasPermission('roles.update'), 403);
        $permissions = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');

        return view('admin.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('roles.update'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:roles,name'],
            'display_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role = Role::create([
            'name' => strtolower($validated['name']),
            'display_name' => $validated['display_name'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        AuditLogService::record('create', 'roles', $role, null, [
            'name' => $role->name,
            'permissions_count' => count($validated['permissions'] ?? []),
        ]);

        return redirect()->route('admin.roles.index')->with('success', 'Role dan Hak Akses berhasil dibuat.');
    }

    public function edit(Role $role)
    {
        abort_if(! auth()->user()->hasPermission('roles.update'), 403);

        if ($role->name === 'super_admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengubah role Super Admin.');
        }

        $permissions = Permission::orderBy('module')->orderBy('id')->get()->groupBy('module');
        $rolePermissions = $role->permissions->pluck('id')->toArray();

        return view('admin.roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role)
    {
        abort_if(! auth()->user()->hasPermission('roles.update'), 403);

        if ($role->name === 'super_admin' && ! auth()->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengubah role Super Admin.');
        }

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $oldPermissions = $role->permissions()->pluck('name')->all();

        $roleData = [
            'display_name' => $validated['display_name'],
            'description' => $validated['description'] ?? null,
        ];

        if (! $role->is_system) {
            $request->validate([
                'name' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('roles')->ignore($role->id)],
            ]);
            $roleData['name'] = strtolower($request->name);
        }

        $role->update($roleData);

        if ($role->name !== 'super_admin') {
            $role->permissions()->sync($validated['permissions'] ?? []);
        }

        $role->clearPermissionCache();

        AuditLogService::record('update', 'roles', $role, ['permissions' => $oldPermissions], [
            'permissions' => $role->permissions()->pluck('name')->all(),
        ]);

        return redirect()->route('admin.roles.index')->with('success', 'Role dan Hak Akses berhasil diperbarui.');
    }

    public function destroy(Role $role)
    {
        abort_if(! auth()->user()->hasPermission('roles.update'), 403);

        if ($role->is_system) {
            return back()->with('error', 'System role tidak dapat dihapus.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Role masih digunakan oleh pengguna.');
        }

        $oldName = $role->name;
        $role->permissions()->detach();
        $role->delete();

        AuditLogService::record('delete', 'roles', $role, ['name' => $oldName], null);

        return redirect()->route('admin.roles.index')->with('success', 'Role berhasil dihapus.');
    }
}
