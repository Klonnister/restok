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
            ProductSeeder::class,
            BrandSeeder::class,
            BundleSeeder::class,
            CustomerSeeder::class,
            OrderSeeder::class,
            OrderItemSeeder::class,
            CouponSeeder::class,
            AiModelSeeder::class,
            UserSeeder::class,
        ]);
    }
}
