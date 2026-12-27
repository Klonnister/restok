<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index(): Response
    {
        $allPermissions = Permission::orderBy('name')->get(['name']);

        $permissionGroups = $allPermissions
            ->groupBy(fn ($p) => explode('.', $p->name)[0])
            ->map(fn ($perms, $module) => [
                'module' => $module,
                'permissions' => $perms->pluck('name')->values(),
            ])
            ->sortBy('module')
            ->values();

        return Inertia::render('users/Roles', [
            'roles' => Role::with('permissions')
                ->whereNotIn('name', ['dev', 'owner', 'customer'])
                ->orderBy('name')
                ->get()
                ->map(fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'alias' => $role->alias,
                    'permissions' => $role->permissions->pluck('name')->toArray(),
                ]),
            'permissionGroups' => $permissionGroups,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->can('roles.create')) {
            return back()->with('error', 'No tienes permiso para crear roles.');
        }

        $allPermissionNames = Permission::pluck('name')->toArray();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')],
            'alias' => ['nullable', 'string', 'max:100'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($allPermissionNames)],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'alias' => $validated['alias'] ?? null,
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        $displayName = $validated['alias'] ?? $validated['name'];

        return back()->with('success', "Rol '{$displayName}' creado.");
    }

    public function update(Role $role, Request $request): RedirectResponse
    {
        if (! $request->user()->can('roles.update')) {
            return back()->with('error', 'No tienes permiso para editar roles.');
        }

        if ($role->name === 'dev') {
            return back()->with('error', 'El rol dev no puede modificarse.');
        }

        $allPermissionNames = Permission::pluck('name')->toArray();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($role->id)],
            'alias' => ['nullable', 'string', 'max:100'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($allPermissionNames)],
        ]);

        $role->update([
            'name' => $validated['name'],
            'alias' => $validated['alias'] ?? null,
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        $displayName = $validated['alias'] ?? $validated['name'];

        return back()->with('success', "Rol '{$displayName}' actualizado.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (! auth()->user()->can('roles.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar roles.');
        }

        if ($role->name === 'dev') {
            return back()->with('error', 'El rol dev no puede eliminarse.');
        }

        $role->delete();

        return back()->with('success', 'Rol eliminado.');
    }
}
