<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Null means the item is sold without tracking stock. Never assign opening counts to imports.
        if (! Schema::hasColumn('pos_items', 'stock_on_hand')) {
            Schema::table('pos_items', function (Blueprint $table) {
                $table->unsignedInteger('stock_on_hand')->nullable();
                $table->unsignedInteger('low_stock_threshold')->nullable();
                $table->decimal('unit_cost', 12, 2)->nullable();
                $table->string('cost_currency', 10)->nullable();
            });
        }
        if (! Schema::hasColumn('sales', 'checkout_token')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->uuid('checkout_token')->nullable()->unique();
            });
        }

        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                // Retain ledger entries and item names after a product leaves the recycle bin.
                $table->unsignedBigInteger('pos_item_id')->index();
                $table->string('item_name');
                $table->unsignedBigInteger('recorded_by');
                $table->unsignedBigInteger('sale_id')->nullable();
                $table->string('kind', 20);
                $table->integer('quantity_change');
                $table->unsignedInteger('balance')->nullable();
                $table->decimal('unit_cost', 12, 2);
                $table->string('currency', 10);
                $table->string('note')->nullable();
                $table->timestamps();
                $table->unique(['sale_id', 'pos_item_id']);
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->uuid('entry_token')->unique();
                $table->date('spent_on');
                $table->string('category', 40);
                $table->string('description');
                $table->decimal('amount', 12, 2);
                $table->string('currency', 10);
                $table->string('payment_method', 32);
                $table->unsignedBigInteger('recorded_by');
                $table->timestamp('voided_at')->nullable();
                $table->unsignedBigInteger('voided_by')->nullable();
                $table->string('void_reason')->nullable();
                $table->timestamps();
                $table->index(['currency', 'spent_on']);
            });
        }
    }

    public function down(): void
    {
        // Forward only. Removing stock quantities or expense history would lose accounting data.
    }
};
