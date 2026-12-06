<?php

namespace Database\Seeders;

use App\Enums\OrderType;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Comida',   'description' => 'Platillos y bebidas del menú', 'order_type' => OrderType::Food,   'is_active' => true],
            ['name' => 'Shampoos', 'description' => 'Shampoos y acondicionadores',  'order_type' => OrderType::Retail, 'is_active' => true],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
