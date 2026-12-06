<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Comida',   'description' => 'Platillos y bebidas del menú', 'is_active' => true],
            ['name' => 'Shampoos', 'description' => 'Shampoos y acondicionadores',  'is_active' => true],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
