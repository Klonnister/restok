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
        $devRole = Role::firstOrCreate(['name' => 'dev',      'guard_name' => 'web']);
        $ownerRole = Role::firstOrCreate(['name' => 'owner',    'guard_name' => 'web']);
        $staffRole = Role::firstOrCreate(['name' => 'staff',    'guard_name' => 'web']);
        $customerRole = Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);

        $devRole->alias = $devRole->alias ?? 'Desarrollador';
        $ownerRole->alias = $ownerRole->alias ?? 'Propietario';
        $staffRole->alias = $staffRole->alias ?? 'Staff';
        $customerRole->alias = $customerRole->alias ?? 'Cliente';

        $devRole->save();
        $ownerRole->save();
        $staffRole->save();
        $customerRole->save();

        // dev always has every permission
        $devRole->syncPermissions(Permission::all());

        // owner: everything except tipos and roles
        $ownerRole->syncPermissions(
            Permission::where('name', 'not like', 'types.%')
                ->where('name', 'not like', 'roles.%')
                ->get()
        );

        // staff: no access to cupones management

        // staff: full access to productos/marcas/categorias/combos,
        //        read+update only for pedidos/clientes/horario,
        //        no access to usuarios/roles/tipos
        $staffRole->syncPermissions(
            Permission::whereIn('name', [
                'products.read', 'products.create', 'products.update', 'products.delete',
                'brands.read', 'brands.create', 'brands.update', 'brands.delete',
                'categories.read', 'categories.create', 'categories.update', 'categories.delete',
                'bundles.read', 'bundles.create', 'bundles.update', 'bundles.delete',
                'orders.read', 'orders.update', 'orders.fulfill',
                'customers.read', 'customers.update',
                'schedule.read', 'schedule.update',
                'ai.read', 'ai.text.create',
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
