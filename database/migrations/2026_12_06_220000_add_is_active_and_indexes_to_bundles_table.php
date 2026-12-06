<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bundles', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('price');
            $table->index('is_active');
            $table->index('disabled_at');
        });
    }

    public function down(): void
    {
        Schema::table('bundles', function (Blueprint $table) {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['disabled_at']);
            $table->dropColumn('is_active');
        });
    }
};
