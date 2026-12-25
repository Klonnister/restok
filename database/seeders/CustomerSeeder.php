<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['name' => 'María García',    'phone' => '+50255551234', 'email' => 'maria@ejemplo.com'],
            ['name' => 'Carlos López',    'phone' => '+50255555678', 'email' => null],
            ['name' => 'Ana Martínez',    'phone' => '+50255559012', 'email' => 'ana@ejemplo.com'],
            ['name' => 'José Hernández',  'phone' => '+50255553456', 'email' => null],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}
