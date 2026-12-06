<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $headAndShoulders = Brand::create(['name' => 'Head & Shoulders']);
        $pantene = Brand::create(['name' => 'Pantene']);
        $dove = Brand::create(['name' => 'Dove']);

        Product::where('name', 'Shampoo Head & Shoulders 400ml')
            ->update(['brand_id' => $headAndShoulders->id]);

        Product::where('name', 'Shampoo Pantene Hidratación 400ml')
            ->update(['brand_id' => $pantene->id]);

        Product::where('name', 'Shampoo Dove Regeneración 200ml')
            ->update(['brand_id' => $dove->id]);
    }
}
