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
        $dishType = ProductType::where('code', 'dishes')->first();
        $miscellaneous = ProductType::where('code', 'miscellaneous')->first();

        $comida = Category::where('name', 'Comida')->first();
        $utiles = Category::where('name', 'Shampoos')->first();

        // --- Comida ---
        Product::create([
            'category_id' => $comida->id,
            'product_type_id' => $dishType->id,
            'name' => 'Pollo asado',
            'description' => 'Pechuga a la plancha con arroz y ensalada',
            'price' => 45.00,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $comida->id,
            'product_type_id' => $dishType->id,
            'name' => 'Caldo de res',
            'description' => 'Caldo tradicional con verduras y tortillas',
            'price' => 38.00,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $comida->id,
            'product_type_id' => $dishType->id,
            'name' => 'Limonada natural',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $comida->id,
            'product_type_id' => $dishType->id,
            'name' => 'Churrasco con papas',
            'description' => 'Corte de res a la parrilla con papas fritas',
            'price' => 75.00,
            'sale_price' => 60.00,
            'sale_percentage' => 20.00,
            'is_available' => true,
        ]);

        $extraDishes = [
            ['name' => 'Pepián de res',          'price' => 52.00, 'description' => 'Guiso tradicional guatemalteco con chiles y ajonjolí'],
            ['name' => 'Kak\'ik',                'price' => 55.00, 'description' => 'Caldo de pavo con especias mayas'],
            ['name' => 'Tamales colorados',       'price' => 20.00, 'description' => 'Tamales rellenos de pollo con recado rojo, 2 unidades'],
            ['name' => 'Frijoles volteados',      'price' => 18.00, 'description' => null],
            ['name' => 'Plátanos fritos',         'price' => 12.00, 'description' => 'Plátano maduro frito, porción de 4'],
            ['name' => 'Arroz con leche',         'price' => 14.00, 'description' => 'Postre tradicional con canela'],
            ['name' => 'Sopa de tortilla',        'price' => 30.00, 'description' => 'Caldo de pollo con tiras de tortilla'],
            ['name' => 'Revolcado',               'price' => 48.00, 'description' => 'Guiso de cabeza de cerdo en salsa de tomate'],
            ['name' => 'Pollo en jocon',          'price' => 50.00, 'description' => 'Pollo en salsa verde de miltomates y pepitoria'],
            ['name' => 'Chancletas de güicoy',    'price' => 16.00, 'description' => 'Güicoy relleno de dulce'],
            ['name' => 'Quesadillas guatemaltecas', 'price' => 10.00, 'description' => 'Quesadilla de queso seco, 2 unidades'],
            ['name' => 'Atol de elote',           'price' => 12.00, 'description' => null],
            ['name' => 'Enchiladas chapinas',     'price' => 22.00, 'description' => 'Tostadas con carne, pepián y verdura'],
            ['name' => 'Garnachas',               'price' => 15.00, 'description' => 'Tostadas pequeñas con carne picada y salsa'],
            ['name' => 'Estofado de pollo',       'price' => 47.00, 'description' => 'Pollo en recado con aceitunas y alcaparras'],
            ['name' => 'Salpicón de res',         'price' => 40.00, 'description' => 'Carne picada con hierbabuena y limón'],
            ['name' => 'Hilachas',                'price' => 44.00, 'description' => 'Carne deshebrada en salsa de tomate rojo'],
            ['name' => 'Relleno negro',           'price' => 56.00, 'description' => 'Pavo en mole negro quemado'],
        ];

        foreach ($extraDishes as $dish) {
            Product::create([
                'category_id' => $comida->id,
                'product_type_id' => $dishType->id,
                'name' => $dish['name'],
                'description' => $dish['description'],
                'price' => $dish['price'],
                'is_available' => true,
            ]);
        }

        // --- Shampoos ---
        Product::create([
            'category_id' => $utiles->id,
            'product_type_id' => $miscellaneous->id,
            'name' => 'Shampoo Head & Shoulders 400ml',
            'description' => 'Control de caspa',
            'price' => 42.00,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $utiles->id,
            'product_type_id' => $miscellaneous->id,
            'name' => 'Shampoo Pantene Hidratación 400ml',
            'description' => null,
            'price' => 38.00,
            'is_available' => true,
        ]);

        Product::create([
            'category_id' => $utiles->id,
            'product_type_id' => $miscellaneous->id,
            'name' => 'Shampoo Dove Regeneración 200ml',
            'description' => 'Fórmula con proteínas',
            'price' => 25.00,
            'is_available' => false,
        ]);
    }
}
