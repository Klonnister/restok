<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ProductType;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $dish  = ProductType::where('code', 'dishes')->first();
        $misc  = ProductType::where('code', 'miscellaneous')->first();

        Category::create(['name' => 'Comida',   'description' => 'Platillos y bebidas del menú', 'is_active' => true, 'product_type_id' => $dish->id]);
        Category::create(['name' => 'Shampoos', 'description' => 'Shampoos y acondicionadores',  'is_active' => true, 'product_type_id' => $misc->id]);
    }
}
