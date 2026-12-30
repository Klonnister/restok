<?php

namespace Database\Seeders;

use App\Models\CompanyMeta;
use Illuminate\Database\Seeder;

class CompanyMetaSeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            'name' => 'Restok',
            'logo' => url('/images/logos/logo-color.png'),
        ];

        foreach ($entries as $code => $value) {
            CompanyMeta::updateOrCreate(['code' => $code], ['value' => $value]);
        }
    }
}
