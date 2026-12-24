<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku', 40);
            $table->string('name', 120);
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedSmallInteger('quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
