<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $dev = User::firstOrCreate(
            ['email' => 'deherfi25@gmail.com'],
            [
                'name' => 'Dev',
                'password' => Hash::make('venus1234'),
                'status' => 'active',
                'email_verified_at' => now(),
                'receives_order_notifications' => true,
            ]
        );

        $dev->syncRoles('dev');

        $owner = User::firstOrCreate(
            ['email' => 'dennishumher25@hotmail.com'],
            [
                'name' => 'Owner',
                'password' => Hash::make('venus1234'),
                'status' => 'active',
                'email_verified_at' => now(),
                'receives_order_notifications' => true,
            ]
        );

        $owner->syncRoles('owner');

        $staff = User::firstOrCreate(
            ['email' => 'staff@restok.test'],
            [
                'name' => 'Staff',
                'password' => Hash::make('venus1234'),
                'status' => 'active',
                'email_verified_at' => now(),
                'receives_order_notifications' => true,
            ]
        );

        $staff->syncRoles('staff');

        $staffRole = Role::where('name', 'staff')->first();

        if ($staffRole) {
            User::factory(12)->create([
                'status' => 'active',
                'email_verified_at' => now(),
            ])->each(fn ($u) => $u->syncRoles('staff'));
        }
    }
}
