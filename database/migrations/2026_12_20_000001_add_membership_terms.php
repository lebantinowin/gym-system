<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A POS item becomes a plan only when an admin assigns its duration.
        if (! Schema::hasColumn('pos_items', 'membership_days')) {
            Schema::table('pos_items', function (Blueprint $table) {
                $table->unsignedSmallInteger('membership_days')->nullable();
            });
        }

        if (! Schema::hasTable('membership_terms')) {
            Schema::create('membership_terms', function (Blueprint $table) {
                $table->id();
                // Imported user IDs can be signed INT. Detach the link on permanent deletion.
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('recorded_by');
                $table->unsignedBigInteger('pos_item_id');
                $table->string('plan_name', 100);
                $table->decimal('price', 12, 2);
                $table->string('currency', 10);
                $table->date('starts_on');
                $table->date('ends_on');
                $table->unsignedBigInteger('sale_id')->nullable()->unique();
                $table->timestamps();
                $table->unique(['user_id', 'starts_on']);
                $table->index(['user_id', 'ends_on']);
            });
        }
    }

    public function down(): void
    {
        // Forward only. Retain payment links, plan settings and renewal history.
    }
};
