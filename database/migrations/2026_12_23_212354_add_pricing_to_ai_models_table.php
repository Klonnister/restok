<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_models', function (Blueprint $table) {
            $table->decimal('input_token_price', 12, 8)->nullable()->after('config');
            $table->decimal('output_token_price', 12, 8)->nullable()->after('input_token_price');
        });
    }

    public function down(): void
    {
        Schema::table('ai_models', function (Blueprint $table) {
            $table->dropColumn(['input_token_price', 'output_token_price']);
        });
    }
};
