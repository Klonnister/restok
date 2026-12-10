<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            $table->boolean('accepts_brand')->default(true)->after('accepts_orders');
            $table->boolean('accepts_category')->default(true)->after('accepts_brand');
        });
    }

    public function down(): void
    {
        Schema::table('product_types', function (Blueprint $table) {
            $table->dropColumn(['accepts_brand', 'accepts_category']);
        });
    }
};
