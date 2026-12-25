<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);

        $customers = [
            ['name' => 'María García',   'phone' => '+50255551234', 'email' => 'maria@ejemplo.com'],
            ['name' => 'Carlos López',   'phone' => '+50255555678', 'email' => null],
            ['name' => 'Ana Martínez',   'phone' => '+50255559012', 'email' => 'ana@ejemplo.com'],
            ['name' => 'José Hernández', 'phone' => '+50255553456', 'email' => null],
        ];

        foreach ($customers as $data) {
            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'status' => 'active',
                'password' => Hash::make('1234'),
            ]);

            $user->assignRole($role);
        }
    }
}
