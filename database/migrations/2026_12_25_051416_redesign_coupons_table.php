<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('discount_type', 20)->default('percentage')->after('code');
            $table->boolean('is_active')->default(true)->after('discount');
            $table->unsignedSmallInteger('max_uses')->nullable()->after('is_active');
            $table->unsignedInteger('uses_count')->default(0)->after('max_uses');
        });

        // Existing used coupons → uses_count=1, max_uses=1
        DB::table('coupons')->whereNotNull('used_at')->whereNull('deleted_at')
            ->update(['uses_count' => 1, 'max_uses' => 1]);

        // Existing unused coupons → max_uses=1 (preserve single-use behavior)
        DB::table('coupons')->whereNull('used_at')->whereNull('deleted_at')
            ->update(['max_uses' => 1]);

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('used_at');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->timestamp('used_at')->nullable()->after('discount');
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['discount_type', 'is_active', 'max_uses', 'uses_count']);
        });
    }
};
