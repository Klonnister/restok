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
        // Add unique constraint to users.phone now that all customers are migrated
        Schema::table('users', function (Blueprint $table) {
            $table->unique('phone');
        });

        // Add new FK from orders.customer_id → users.id
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('customer_id')->references('id')->on('users')->nullOnDelete();
        });

        // Drop the customers table
        Schema::dropIfExists('customers');
    }

    public function down(): void
    {
        // Intentionally left empty — restoring customers table is not safely reversible
    }
};
