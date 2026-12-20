<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Both the existing attendance date and this time are gym-local wall time.
        // A date-only visit must never be treated as a midnight check-in.
        if (! Schema::hasColumn('attendance', 'check_in_time')) {
            Schema::table('attendance', fn (Blueprint $table) => $table->time('check_in_time')->nullable());
        }
        if (! Schema::hasColumn('attendance', 'visitor_type')) {
            Schema::table('attendance', fn (Blueprint $table) => $table->string('visitor_type', 16)->nullable());
        }
    }

    public function down(): void
    {
        // Keep the captured check-in details when rolling back the application.
    }
};
