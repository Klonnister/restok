<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ProductType;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $dish = ProductType::where('code', 'dishes')->first();
        $misc = ProductType::where('code', 'miscellaneous')->first();

        // Platillos
        $dishCategories = [
            ['name' => 'Comida',       'description' => 'Platillos y bebidas del menú'],
            ['name' => 'Desayunos',    'description' => 'Desayunos típicos y especiales'],
            ['name' => 'Almuerzos',    'description' => 'Platos fuertes del mediodía'],
            ['name' => 'Cenas',        'description' => 'Platillos para la noche'],
            ['name' => 'Sopas',        'description' => 'Caldos y sopas tradicionales'],
            ['name' => 'Antojitos',    'description' => 'Garnachas, enchiladas y tamales'],
            ['name' => 'Postres',      'description' => 'Dulces y postres guatemaltecos'],
            ['name' => 'Bebidas',      'description' => 'Aguas, jugos y bebidas naturales'],
            ['name' => 'Bebidas calientes', 'description' => 'Café, té y atoles'],
            ['name' => 'Para llevar',  'description' => 'Porciones empacadas para llevar'],
            ['name' => 'Especiales',   'description' => 'Platillos especiales de temporada'],
            ['name' => 'Vegetariano',  'description' => 'Opciones sin carne'],
            ['name' => 'Infantil',     'description' => 'Porciones y platillos para niños'],
        ];

        foreach ($dishCategories as $cat) {
            Category::create([
                'name' => $cat['name'],
                'description' => $cat['description'],
                'is_active' => true,
                'product_type_id' => $dish->id,
            ]);
        }

        // Misceláneos
        Category::create(['name' => 'Shampoos', 'description' => 'Shampoos y acondicionadores', 'is_active' => true, 'product_type_id' => $misc->id]);
    }
}
