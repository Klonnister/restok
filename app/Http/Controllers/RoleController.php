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
            'roles'   => Role::with('permissions')->orderBy('name')->get()->map(fn ($role) => [
                'id'          => $role->id,
                'name'        => $role->name,
                'permissions' => $role->permissions->pluck('name')->toArray(),
            ]),
            'modules' => $modules,
            'actions' => ['read', 'create', 'update', 'delete'],
        ]);
    }

    public function update(Role $role, Request $request): RedirectResponse
    {
        if ($role->name === 'dev') {
            return back()->with('error', 'Los permisos del rol dev no se pueden modificar.');
        }

        $allPermissionNames = Permission::pluck('name')->toArray();

        $validated = $request->validate([
            'permissions'   => ['array'],
            'permissions.*' => ['string', Rule::in($allPermissionNames)],
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return back()->with('success', "Permisos de '{$role->name}' actualizados.");
    }
}
