<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            ScheduleSeeder::class,
            ClosedPeriodSeeder::class,
            ProductTypeSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSeeder::class,
            BundleSeeder::class,
            CustomerSeeder::class,
            OrderSeeder::class,
            OrderItemSeeder::class,
            CouponSeeder::class,
            AiModelSeeder::class,
            CompanyMetaSeeder::class,
            UserSeeder::class,
        ]);
    }
}
