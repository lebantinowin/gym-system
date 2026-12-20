<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Several visits can now reference one receipt. Each visit still has just one sale_id.
        if (! Schema::hasIndex('attendance', 'attendance_sale_id_index')) {
            Schema::table('attendance', fn (Blueprint $table) => $table->index('sale_id'));
        }
        if (Schema::hasIndex('attendance', 'attendance_sale_id_unique')) {
            Schema::table('attendance', fn (Blueprint $table) => $table->dropUnique('attendance_sale_id_unique'));
        }

        if (! Schema::hasColumn('sales', 'receipt_details')) {
            Schema::table('sales', fn (Blueprint $table) => $table->json('receipt_details')->nullable());
        }
    }

    public function down(): void
    {
        // Restoring uniqueness or dropping the snapshots would invalidate saved receipts.
    }
};
