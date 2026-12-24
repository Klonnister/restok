<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_meta', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $now = now();

        DB::table('company_meta')->insert([
            ['code' => 'name',             'value' => null,  'created_at' => $now, 'updated_at' => $now],
            ['code' => 'logo',             'value' => null,  'created_at' => $now, 'updated_at' => $now],
            ['code' => 'accepts_pickup',   'value' => '1',   'created_at' => $now, 'updated_at' => $now],
            ['code' => 'accepts_dine_in',  'value' => '1',   'created_at' => $now, 'updated_at' => $now],
            ['code' => 'accepts_delivery', 'value' => '0',   'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('company_meta');
    }
};
