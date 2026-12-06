<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('type');                                           // product | bundle
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');                                           // snapshot
            $table->decimal('unit_price', 8, 2);                             // snapshot
            $table->unsignedSmallInteger('quantity');
            $table->decimal('subtotal', 8, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
