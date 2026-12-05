<?php

namespace Database\Seeders;

use App\Enums\OrderType;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $comida = Category::where('name', 'Comida')->first();
        $utiles = Category::where('name', 'Útiles')->first();
        $trastos = Category::where('name', 'Trastos')->first();

        // --- Comida ---
        $polloAsado = Product::create([
            'category_id' => $comida->id,
            'name' => 'Pollo asado',
            'description' => 'Pechuga a la plancha con arroz y ensalada',
            'price' => 45.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Food,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $comida->id,
            'name' => 'Arroz frito con camarones',
            'description' => 'Arroz salteado con camarones y verduras',
            'price' => 55.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Food,
            'is_available' => true,
            'sort_order' => 2,
        ]);

        Product::create([
            'category_id' => $comida->id,
            'name' => 'Caldo de res',
            'description' => 'Caldo tradicional con verduras y tortillas',
            'price' => 38.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Food,
            'is_available' => true,
            'sort_order' => 3,
        ]);

        $limonada = Product::create([
            'category_id' => $comida->id,
            'name' => 'Limonada natural',
            'description' => null,
            'price' => 15.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Food,
            'is_available' => true,
            'sort_order' => 4,
        ]);

        $comboAlmuerzo = Product::create([
            'category_id' => $comida->id,
            'name' => 'Combo almuerzo',
            'description' => 'Pollo asado + limonada natural',
            'price' => 55.00,
            'type' => ProductType::Combo,
            'order_type' => OrderType::Food,
            'is_available' => true,
            'sort_order' => 5,
        ]);

        $comboAlmuerzo->components()->attach([$polloAsado->id, $limonada->id]);

        // --- Útiles ---
        Product::create([
            'category_id' => $utiles->id,
            'name' => 'Escoba',
            'description' => null,
            'price' => 35.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Retail,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $utiles->id,
            'name' => 'Trapeador',
            'description' => null,
            'price' => 28.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Retail,
            'is_available' => true,
            'sort_order' => 2,
        ]);

        Product::create([
            'category_id' => $utiles->id,
            'name' => 'Desinfectante 1L',
            'description' => 'Limpiador multiusos',
            'price' => 22.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Retail,
            'is_available' => true,
            'sort_order' => 3,
        ]);

        Product::create([
            'category_id' => $utiles->id,
            'name' => 'Bolsas de basura (10 u.)',
            'description' => null,
            'price' => 12.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Retail,
            'is_available' => true,
            'sort_order' => 4,
        ]);

        // --- Trastos ---
        Product::create([
            'category_id' => $trastos->id,
            'name' => 'Plato hondo',
            'description' => null,
            'price' => 18.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Retail,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $trastos->id,
            'name' => 'Vaso de vidrio',
            'description' => null,
            'price' => 9.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Retail,
            'is_available' => true,
            'sort_order' => 2,
        ]);

        Product::create([
            'category_id' => $trastos->id,
            'name' => 'Tenedor de acero',
            'description' => null,
            'price' => 7.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Retail,
            'is_available' => true,
            'sort_order' => 3,
        ]);

        Product::create([
            'category_id' => $trastos->id,
            'name' => 'Taza cerámica',
            'description' => null,
            'price' => 25.00,
            'type' => ProductType::Dish,
            'order_type' => OrderType::Retail,
            'is_available' => true,
            'sort_order' => 4,
        ]);
    }
}
