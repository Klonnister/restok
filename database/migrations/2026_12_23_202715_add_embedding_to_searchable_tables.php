<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        DB::statement('ALTER TABLE products   ADD COLUMN IF NOT EXISTS embedding vector(1536)');
        DB::statement('ALTER TABLE bundles    ADD COLUMN IF NOT EXISTS embedding vector(1536)');
        DB::statement('ALTER TABLE brands     ADD COLUMN IF NOT EXISTS embedding vector(1536)');
        DB::statement('ALTER TABLE categories ADD COLUMN IF NOT EXISTS embedding vector(1536)');
    }

    public function down(): void
    {
        foreach (['products', 'bundles', 'brands', 'categories'] as $table) {
            DB::statement("ALTER TABLE {$table} DROP COLUMN IF EXISTS embedding");
        }
    }
};
