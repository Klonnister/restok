<?php

namespace Database\Seeders;

use App\Models\ProductType;
use Illuminate\Database\Seeder;

class ProductTypeSeeder extends Seeder
{
    public function run(): void
    {
        ProductType::create(['code' => 'dishes',        'name' => 'Platillos',   'icon' => 'lucide-utensils']);
        ProductType::create(['code' => 'miscellaneous', 'name' => 'Misceláneos', 'icon' => 'lucide-archive']);
    }
}
