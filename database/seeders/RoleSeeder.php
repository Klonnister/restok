<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $devRole   = Role::firstOrCreate(['name' => 'dev',   'guard_name' => 'web']);
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $staffRole = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

        $devRole->alias   = $devRole->alias   ?? 'Dev';
        $ownerRole->alias = $ownerRole->alias ?? 'Propietario';
        $staffRole->alias = $staffRole->alias ?? 'Personal';

        $devRole->save();
        $ownerRole->save();
        $staffRole->save();

        // dev always has every permission
        $devRole->syncPermissions(Permission::all());

        $owner = User::firstOrCreate(
            ['email' => 'owner@restok.test'],
            [
                'name'     => 'Owner',
                'password' => Hash::make('password'),
                'status'   => 'active',
                'email_verified_at' => now(),
            ]
        );
        $owner->assignRole($ownerRole);

        $dev = User::where('email', 'deherfi25@gmail.com')->first();
        if ($dev) {
            $dev->status = 'active';
            $dev->save();
            $dev->syncRoles($devRole);
        }
    }
}
