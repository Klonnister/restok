<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): Response
    {
        $allPermissions = Permission::orderBy('name')->get(['name']);
        $modules        = $allPermissions
            ->map(fn ($p) => explode('.', $p->name)[0])
            ->unique()->sort()->values();

        return Inertia::render('users/Roles', [
            'roles'   => Role::with('permissions')
                ->where('name', '!=', 'dev')
                ->orderBy('name')
                ->get()
                ->map(fn ($role) => [
                    'id'          => $role->id,
                    'name'        => $role->name,
                    'alias'       => $role->alias,
                    'permissions' => $role->permissions->pluck('name')->toArray(),
                ]),
            'modules' => $modules,
            'actions' => ['read', 'create', 'update', 'delete'],
        ]);
    }

    public function update(Role $role, Request $request): RedirectResponse
    {
        if ($role->name === 'dev') {
            return back()->with('error', 'El rol dev no puede modificarse.');
        }

        $allPermissionNames = Permission::pluck('name')->toArray();

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($role->id)],
            'alias'         => ['nullable', 'string', 'max:100'],
            'permissions'   => ['array'],
            'permissions.*' => ['string', Rule::in($allPermissionNames)],
        ]);

        $role->update([
            'name'  => $validated['name'],
            'alias' => $validated['alias'] ?? null,
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        $displayName = $validated['alias'] ?? $validated['name'];

        return back()->with('success', "Rol '{$displayName}' actualizado.");
    }
}
