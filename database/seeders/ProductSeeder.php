<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $dish = ProductType::where('code', 'dishes')->first();
        $misc = ProductType::where('code', 'miscellaneous')->first();

        // ── Categorías de platillos ───────────────────────────────────────────
        $desayunos = Category::where('name', 'Desayunos')->first();
        $almuerzos = Category::where('name', 'Almuerzos')->first();
        $cenas = Category::where('name', 'Cenas')->first();
        $sopas = Category::where('name', 'Sopas')->first();
        $antojitos = Category::where('name', 'Antojitos')->first();
        $postres = Category::where('name', 'Postres')->first();
        $bebidas = Category::where('name', 'Bebidas')->first();
        $bebidasC = Category::where('name', 'Bebidas calientes')->first();
        $especiales = Category::where('name', 'Especiales')->first();
        $vegetariano = Category::where('name', 'Vegetariano')->first();
        $infantil = Category::where('name', 'Infantil')->first();

        // ── Categoría de misceláneos ──────────────────────────────────────────
        $shampoos = Category::where('name', 'Shampoos')->first();

        // ── Marcas de platillos ───────────────────────────────────────────────
        $brahva = Brand::where('name', 'Brahva')->first();
        $gallo = Brand::where('name', 'Gallo')->first();
        $pepsi = Brand::where('name', 'Pepsi')->first();
        $cocaCola = Brand::where('name', 'Coca-Cola')->first();
        $jarritos = Brand::where('name', 'Jarritos')->first();
        $kerns = Brand::where('name', "Kern's")->first();
        $lipton = Brand::where('name', 'Lipton')->first();
        $nescafe = Brand::where('name', 'Nescafé')->first();
        $incaparina = Brand::where('name', 'Incaparina')->first();

        // ── Marcas de misceláneos ─────────────────────────────────────────────
        $headShoulders = Brand::where('name', 'Head & Shoulders')->first();
        $pantene = Brand::where('name', 'Pantene')->first();
        $dove = Brand::where('name', 'Dove')->first();

        // ── Platillos ─────────────────────────────────────────────────────────
        $dishes = [
            // Desayunos
            ['category' => $desayunos, 'brand' => null,     'name' => 'Frijoles volteados',        'description' => null,                                             'price' => 18.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $desayunos, 'brand' => null,     'name' => 'Plátanos fritos',           'description' => 'Plátano maduro frito, porción de 4',             'price' => 12.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $desayunos, 'brand' => null,     'name' => 'Quesadillas guatemaltecas', 'description' => 'Quesadilla de queso seco, 2 unidades',           'price' => 10.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $desayunos, 'brand' => null,     'name' => 'Huevos rancheros',          'description' => 'Huevos en salsa de tomate con tortillas',        'price' => 25.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],

            // Almuerzos
            ['category' => $almuerzos, 'brand' => null,     'name' => 'Pollo asado',               'description' => 'Pechuga a la plancha con arroz y ensalada',      'price' => 45.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $almuerzos, 'brand' => null,     'name' => 'Churrasco con papas',       'description' => 'Corte de res a la parrilla con papas fritas',   'price' => 75.00, 'sale_price' => 60.00, 'sale_pct' => 20.00, 'available' => true],
            ['category' => $almuerzos, 'brand' => null,     'name' => 'Pepián de res',             'description' => 'Guiso tradicional guatemalteco con chiles y ajonjolí', 'price' => 52.00, 'sale_price' => null, 'sale_pct' => null, 'available' => true],
            ['category' => $almuerzos, 'brand' => null,     'name' => 'Revolcado',                 'description' => 'Guiso de cabeza de cerdo en salsa de tomate',    'price' => 48.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $almuerzos, 'brand' => null,     'name' => 'Pollo en jocon',            'description' => 'Pollo en salsa verde de miltomates y pepitoria', 'price' => 50.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $almuerzos, 'brand' => null,     'name' => 'Salpicón de res',           'description' => 'Carne picada con hierbabuena y limón',           'price' => 40.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $almuerzos, 'brand' => null,     'name' => 'Hilachas',                  'description' => 'Carne deshebrada en salsa de tomate rojo',       'price' => 44.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],

            // Cenas
            ['category' => $cenas,     'brand' => null,     'name' => 'Estofado de pollo',         'description' => 'Pollo en recado con aceitunas y alcaparras',     'price' => 47.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $cenas,     'brand' => null,     'name' => 'Tacos dorados',             'description' => 'Tacos rellenos de pollo con guacamol',           'price' => 30.00, 'sale_price' => 25.00, 'sale_pct' => 17.00, 'available' => true],

            // Sopas
            ['category' => $sopas,     'brand' => null,     'name' => 'Caldo de res',              'description' => 'Caldo tradicional con verduras y tortillas',     'price' => 38.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $sopas,     'brand' => null,     'name' => "Kak'ik",                    'description' => 'Caldo de pavo con especias mayas',               'price' => 55.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $sopas,     'brand' => null,     'name' => 'Sopa de tortilla',          'description' => 'Caldo de pollo con tiras de tortilla',           'price' => 30.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],

            // Antojitos
            ['category' => $antojitos, 'brand' => null,     'name' => 'Tamales colorados',         'description' => 'Tamales rellenos de pollo con recado rojo, 2 unidades', 'price' => 20.00, 'sale_price' => null, 'sale_pct' => null, 'available' => true],
            ['category' => $antojitos, 'brand' => null,     'name' => 'Enchiladas chapinas',       'description' => 'Tostadas con carne, pepián y verdura',           'price' => 22.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $antojitos, 'brand' => null,     'name' => 'Garnachas',                 'description' => 'Tostadas pequeñas con carne picada y salsa',     'price' => 15.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],

            // Postres
            ['category' => $postres,   'brand' => null,     'name' => 'Arroz con leche',           'description' => 'Postre tradicional con canela',                  'price' => 14.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $postres,   'brand' => null,     'name' => 'Chancletas de güicoy',      'description' => 'Güicoy relleno de dulce',                        'price' => 16.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $postres,   'brand' => null,     'name' => 'Buñuelos',                  'description' => 'Buñuelos de yuca con miel de piloncillo',        'price' => 15.00, 'sale_price' => null,  'sale_pct' => null,  'available' => false],

            // Bebidas (con marca)
            ['category' => $bebidas,   'brand' => $cocaCola,  'name' => 'Coca-Cola 350ml',         'description' => null,                                             'price' => 10.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $bebidas,   'brand' => $pepsi,     'name' => 'Pepsi 350ml',             'description' => null,                                             'price' => 10.00, 'sale_price' => null,  'sale_pct' => null,  'available' => false],
            ['category' => $bebidas,   'brand' => $jarritos,  'name' => 'Jarritos Tamarindo',      'description' => null,                                             'price' => 12.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $bebidas,   'brand' => $kerns,     'name' => "Jugo Kern's Naranja",     'description' => null,                                             'price' => 8.00,  'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $bebidas,   'brand' => $gallo,     'name' => 'Cerveza Gallo',           'description' => 'Botella 355ml',                                  'price' => 20.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $bebidas,   'brand' => $brahva,    'name' => 'Cerveza Brahva',          'description' => 'Botella 355ml',                                  'price' => 18.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $bebidas,   'brand' => null,       'name' => 'Limonada natural',        'description' => null,                                             'price' => 15.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],

            // Bebidas calientes (con marca)
            ['category' => $bebidasC,  'brand' => $nescafe,   'name' => 'Café Nescafé',            'description' => null,                                             'price' => 12.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $bebidasC,  'brand' => $lipton,    'name' => 'Té Lipton',               'description' => 'Té de durazno, fresa o limón',                   'price' => 10.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $bebidasC,  'brand' => $incaparina, 'name' => 'Atol Incaparina',         'description' => null,                                             'price' => 10.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $bebidasC,  'brand' => null,       'name' => 'Atol de elote',           'description' => null,                                             'price' => 12.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],

            // Especiales
            ['category' => $especiales, 'brand' => null,     'name' => "Kak'ik de temporada",       'description' => 'Versión especial con pavo criollo',              'price' => 70.00, 'sale_price' => 60.00, 'sale_pct' => 14.00, 'available' => true],
            ['category' => $especiales, 'brand' => null,     'name' => 'Relleno negro',             'description' => 'Pavo en mole negro quemado',                     'price' => 56.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],

            // Vegetariano
            ['category' => $vegetariano, 'brand' => null,    'name' => 'Ensalada de vegetales',     'description' => 'Mix de vegetales frescos con aderezo de limón',  'price' => 28.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $vegetariano, 'brand' => null,    'name' => 'Sopa de verduras',          'description' => 'Caldo de verduras con fideos',                   'price' => 25.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],

            // Infantil
            ['category' => $infantil,  'brand' => null,     'name' => 'Nuggets de pollo',          'description' => 'Porción de 6 nuggets con papas',                 'price' => 30.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
            ['category' => $infantil,  'brand' => null,     'name' => 'Mini tacos',                'description' => 'Porción de 3 tacos pequeños',                    'price' => 22.00, 'sale_price' => null,  'sale_pct' => null,  'available' => true],
        ];

        foreach ($dishes as $d) {
            Product::create([
                'product_type_id' => $dish->id,
                'category_id' => $d['category']?->id,
                'brand_id' => $d['brand']?->id,
                'name' => $d['name'],
                'description' => $d['description'],
                'price' => $d['price'],
                'sale_price' => $d['sale_price'],
                'sale_percentage' => $d['sale_pct'],
                'is_available' => $d['available'],
            ]);
        }

        // ── Misceláneos ───────────────────────────────────────────────────────
        $miscProducts = [
            ['brand' => $headShoulders, 'name' => 'Shampoo Head & Shoulders 400ml', 'description' => 'Control de caspa',          'price' => 42.00, 'available' => true],
            ['brand' => $pantene,       'name' => 'Shampoo Pantene Hidratación 400ml', 'description' => null,                    'price' => 38.00, 'available' => true],
            ['brand' => $dove,          'name' => 'Shampoo Dove Regeneración 200ml',   'description' => 'Fórmula con proteínas', 'price' => 25.00, 'available' => false],
        ];

        foreach ($miscProducts as $m) {
            Product::create([
                'product_type_id' => $misc->id,
                'category_id' => $shampoos?->id,
                'brand_id' => $m['brand']?->id,
                'name' => $m['name'],
                'description' => $m['description'],
                'price' => $m['price'],
                'is_available' => $m['available'],
            ]);
        }
    }
}
