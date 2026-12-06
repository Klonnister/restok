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
                'name'     => 'Dev',
                'password' => Hash::make('neeko1234'),
                'status'   => 'active',
            ]
        );

        $dev->syncRoles('dev');

        $staff = User::firstOrCreate(
            ['email' => 'staff@restok.test'],
            [
                'name'     => 'Staff',
                'password' => Hash::make('password'),
                'status'   => 'active',
            ]
        );

        $staff->syncRoles('staff');
    }
}
