<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            ['code' => 'BIENVEN10', 'discount_type' => 'percentage', 'discount' => 10, 'max_uses' => 1],
            ['code' => 'VERANO20',  'discount_type' => 'percentage', 'discount' => 20, 'max_uses' => 1],
            ['code' => 'PROMO15',   'discount_type' => 'percentage', 'discount' => 15, 'max_uses' => 1],
            ['code' => 'DESCQ50',   'discount_type' => 'amount',     'discount' => 50, 'max_uses' => 5],
            ['code' => 'PROMO2025', 'discount_type' => 'percentage', 'discount' => 25, 'max_uses' => null],
        ];

        foreach ($coupons as $data) {
            Coupon::firstOrCreate(
                ['code' => $data['code']],
                array_merge($data, ['is_active' => true, 'uses_count' => 0])
            );
        }
    }
}
