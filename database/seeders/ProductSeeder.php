<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $dish = ProductType::where('name', 'dish')->first();
        $miscellaneous = ProductType::where('name', 'miscellaneous')->first();

        $comida = Category::where('name', 'Comida')->first();
        $utiles = Category::where('name', 'Útiles')->first();

        // --- Comida ---
        Product::create([
            'category_id' => $comida->id,
            'product_type_id' => $dish->id,
            'name' => 'Pollo asado',
            'description' => 'Pechuga a la plancha con arroz y ensalada',
            'price' => 45.00,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $comida->id,
            'product_type_id' => $dish->id,
            'name' => 'Caldo de res',
            'description' => 'Caldo tradicional con verduras y tortillas',
            'price' => 38.00,
            'is_available' => true,
            'sort_order' => 2,
        ]);

        Product::create([
            'category_id' => $comida->id,
            'product_type_id' => $dish->id,
            'name' => 'Limonada natural',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
            'sort_order' => 3,
        ]);

        // --- Shampoos ---
        Product::create([
            'category_id' => $utiles->id,
            'product_type_id' => $miscellaneous->id,
            'name' => 'Shampoo Head & Shoulders 400ml',
            'description' => 'Control de caspa',
            'price' => 42.00,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $utiles->id,
            'product_type_id' => $miscellaneous->id,
            'name' => 'Shampoo Pantene Hidratación 400ml',
            'description' => null,
            'price' => 38.00,
            'is_available' => true,
            'sort_order' => 2,
        ]);

        Product::create([
            'category_id' => $utiles->id,
            'product_type_id' => $miscellaneous->id,
            'name' => 'Shampoo Dove Regeneración 200ml',
            'description' => 'Fórmula con proteínas',
            'price' => 25.00,
            'is_available' => false,
            'sort_order' => 3,
        ]);
    }
}
