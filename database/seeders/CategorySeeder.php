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
            ['name' => 'Comida',  'description' => 'Platillos y bebidas del menú',          'order_type' => OrderType::Food,   'sort_order' => 1, 'is_active' => true],
            ['name' => 'Útiles',  'description' => 'Artículos de limpieza y mantenimiento', 'order_type' => OrderType::Retail, 'sort_order' => 2, 'is_active' => true],
            ['name' => 'Trastos', 'description' => 'Vajilla, vasos y utensilios',           'order_type' => OrderType::Retail, 'sort_order' => 3, 'is_active' => true],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
