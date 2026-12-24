<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Product;
use Illuminate\Database\Seeder;

class BundleSeeder extends Seeder
{
    public function run(): void
    {
        $pollo = Product::where('name', 'Pollo asado')->first();
        $caldo = Product::where('name', 'Caldo de res')->first();
        $limonada = Product::where('name', 'Limonada natural')->first();
        $churrasco = Product::where('name', 'Churrasco con papas')->first();
        $pepian = Product::where('name', 'Pepián de res')->first();
        $kakik = Product::where('name', "Kak'ik")->first();
        $tamales = Product::where('name', 'Tamales colorados')->first();
        $frijoles = Product::where('name', 'Frijoles volteados')->first();
        $platanos = Product::where('name', 'Plátanos fritos')->first();
        $arroz = Product::where('name', 'Arroz con leche')->first();
        $sopa = Product::where('name', 'Sopa de tortilla')->first();
        $jocon = Product::where('name', 'Pollo en jocon')->first();
        $hilachas = Product::where('name', 'Hilachas')->first();
        $atol = Product::where('name', 'Atol de elote')->first();
        $enchiladas = Product::where('name', 'Enchiladas chapinas')->first();

        $bundles = [
            [
                'bundle' => ['name' => 'Combo Familiar', 'price' => 65.00, 'is_active' => true],
                'products' => [[$pollo, 1], [$limonada, 2], [$arroz, 2]],
            ],
            [
                'bundle' => ['name' => 'Almuerzo Ejecutivo', 'price' => 55.00, 'is_active' => true],
                'products' => [[$caldo, 1], [$frijoles, 1], [$limonada, 1]],
            ],
            [
                'bundle' => ['name' => 'Combo Parrillero', 'price' => 85.00, 'sale_price' => 70.00, 'sale_percentage' => 17.65, 'is_active' => true],
                'products' => [[$churrasco, 1], [$limonada, 1]],
            ],
            [
                'bundle' => ['name' => 'Festín Guatemalteco', 'price' => 72.00, 'is_active' => true],
                'products' => [[$pepian, 1], [$arroz, 1], [$limonada, 1]],
            ],
            [
                'bundle' => ['name' => 'Merienda Tradicional', 'price' => 35.00, 'is_active' => true],
                'products' => [[$tamales, 2], [$atol, 1]],
            ],
            [
                'bundle' => ['name' => 'Combo Maya', 'price' => 68.00, 'is_active' => true],
                'products' => [[$kakik, 1], [$platanos, 1], [$limonada, 1]],
            ],
            [
                'bundle' => ['name' => 'Almuerzo Completo', 'price' => 60.00, 'is_active' => true],
                'products' => [[$sopa, 1], [$frijoles, 1], [$platanos, 1]],
            ],
            [
                'bundle' => ['name' => 'Combo Jocon', 'price' => 65.00, 'sale_price' => 55.00, 'sale_percentage' => 15.38, 'is_active' => true],
                'products' => [[$jocon, 1], [$arroz, 1], [$limonada, 1]],
            ],
            [
                'bundle' => ['name' => 'Dúo de Pollo', 'price' => 90.00, 'is_active' => true],
                'products' => [[$pollo, 2], [$limonada, 2]],
            ],
            [
                'bundle' => ['name' => 'Combo Desayuno', 'price' => 30.00, 'is_active' => true],
                'products' => [[$frijoles, 1], [$platanos, 1], [$atol, 1]],
            ],
            [
                'bundle' => ['name' => 'Combo Hilachas', 'price' => 58.00, 'is_active' => true],
                'products' => [[$hilachas, 1], [$frijoles, 1], [$limonada, 1]],
            ],
            [
                'bundle' => ['name' => 'Festín de Enchiladas', 'price' => 45.00, 'is_active' => false],
                'products' => [[$enchiladas, 2], [$limonada, 1]],
            ],
            [
                'bundle' => ['name' => 'Combo Especial del Chef', 'price' => 95.00, 'sale_price' => 80.00, 'sale_percentage' => 15.79, 'is_active' => true],
                'products' => [[$churrasco, 1], [$pepian, 1], [$limonada, 2]],
            ],
            [
                'bundle' => ['name' => 'Combo Ligero', 'price' => 28.00, 'is_active' => true],
                'products' => [[$sopa, 1], [$limonada, 1]],
            ],
            [
                'bundle' => ['name' => 'Gran Festín Familiar', 'price' => 180.00, 'sale_price' => 150.00, 'sale_percentage' => 16.67, 'is_active' => true],
                'products' => [[$pollo, 2], [$churrasco, 1], [$pepian, 1], [$limonada, 4]],
            ],
        ];

        foreach ($bundles as $entry) {
            $bundle = Bundle::create($entry['bundle']);
            $sync = [];
            foreach ($entry['products'] as [$product, $qty]) {
                if ($product) {
                    $sync[$product->id] = ['quantity' => $qty];
                }
            }
            $bundle->products()->sync($sync);
        }
    }
}
