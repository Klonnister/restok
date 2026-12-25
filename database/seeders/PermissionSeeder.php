<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            'products',
            'categories',
            'brands',
            'types',
            'bundles',
            'orders',
            'coupons',
            'customers',
            'users',
            'roles',
            'web',
            'schedule',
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
            'name' => 'orders.fulfill',
            'guard_name' => 'web',
        ]);

        Permission::firstOrCreate([
            'name' => 'orders.activate',
            'guard_name' => 'web',
        ]);

        // IA module permissions
        foreach (['ai.text.create', 'ai.image.create', 'ai.templates.create', 'ai.usage.read', 'ai.tokens.read'] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }
    }
}
