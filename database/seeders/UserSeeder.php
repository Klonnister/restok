<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $dev = User::firstOrCreate(
            ['email' => 'deherfi25@gmail.com'],
            [
                'name' => 'Dev',
                'password' => Hash::make('neeko1234'),
                'status' => 'active',
            ]
        );

        $dev->syncRoles('dev');

        $owner = User::firstOrCreate(
            ['email' => 'owner@restok.test'],
            [
                'name' => 'Owner',
                'password' => Hash::make('password'),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        $owner->syncRoles('owner');

        $staff = User::firstOrCreate(
            ['email' => 'staff@restok.test'],
            [
                'name' => 'Staff',
                'password' => Hash::make('password'),
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        $staff->syncRoles('staff');
    }
}
