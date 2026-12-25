<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\ProductType;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $dish = ProductType::where('code', 'dishes')->first();
        $misc = ProductType::where('code', 'miscellaneous')->first();

        // Marcas para platillos
        $dishBrands = [
            'Brahva', 'Gallo', 'Cabro', 'Pepsi', 'Coca-Cola',
            'Jarritos', 'Del Monte', "Kern's", 'Monte Verde',
            'Lipton', 'Nescafé', 'Incaparina', 'La Moderna',
        ];

        foreach ($dishBrands as $brandName) {
            Brand::create(['name' => $brandName, 'product_type_id' => $dish->id]);
        }

        // Marcas para misceláneos
        Brand::create(['name' => 'Head & Shoulders', 'product_type_id' => $misc->id]);
        Brand::create(['name' => 'Pantene',          'product_type_id' => $misc->id]);
        Brand::create(['name' => 'Dove',             'product_type_id' => $misc->id]);
    }
}
