<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            'productos',
            'categorias',
            'marcas',
            'tipos',
            'combos',
            'pedidos',
            'cupones',
            'clientes',
            'usuarios',
            'roles',
            'web',
            'horario',
        ];

        $actions = ['read', 'create', 'update', 'delete'];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$module}.{$action}",
                    'guard_name' => 'web',
                ]);
            }
        }

        // Standalone permissions that don't follow the CRUD pattern
        Permission::firstOrCreate([
            'name' => 'pedidos.fulfill',
            'guard_name' => 'web',
        ]);
    }
}
