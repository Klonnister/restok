<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $devRole = Role::firstOrCreate(['name' => 'dev',   'guard_name' => 'web']);
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $staffRole = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

        $devRole->alias = $devRole->alias ?? 'Desarrollador';
        $ownerRole->alias = $ownerRole->alias ?? 'Propietario';
        $staffRole->alias = $staffRole->alias ?? 'Staff';

        $devRole->save();
        $ownerRole->save();
        $staffRole->save();

        // dev always has every permission
        $devRole->syncPermissions(Permission::all());

        // owner: everything except tipos and roles
        $ownerRole->syncPermissions(
            Permission::where('name', 'not like', 'tipos.%')
                ->where('name', 'not like', 'roles.%')
                ->get()
        );

        // staff: no access to cupones management

        // staff: full access to productos/marcas/categorias/combos,
        //        read+update only for pedidos/clientes/horario,
        //        no access to usuarios/roles/tipos
        $staffRole->syncPermissions(
            Permission::whereIn('name', [
                'productos.read', 'productos.create', 'productos.update', 'productos.delete',
                'marcas.read', 'marcas.create', 'marcas.update', 'marcas.delete',
                'categorias.read', 'categorias.create', 'categorias.update', 'categorias.delete',
                'combos.read', 'combos.create', 'combos.update', 'combos.delete',
                'pedidos.read', 'pedidos.update', 'pedidos.fulfill',
                'clientes.read', 'clientes.update',
                'horario.read', 'horario.update',
            ])->get()
        );

        $dev = User::where('email', 'deherfi25@gmail.com')->first();
        if ($dev) {
            $dev->status = 'active';
            $dev->save();
            $dev->syncRoles($devRole);
        }
    }
}
