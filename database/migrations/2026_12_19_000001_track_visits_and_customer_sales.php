<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Imported databases use signed INT keys. Keep the exact column type and
        // its foreign key when allowing anonymous visits and retained receipts.
        foreach (['attendance', 'payments'] as $name) {
            if (! Schema::hasColumn($name, 'user_id')) {
                continue;
            }
            $column = collect(Schema::getColumns($name))->firstWhere('name', 'user_id');
            if ($column['nullable']) {
                continue;
            }
            if (DB::getDriverName() === 'mysql') {
                $type = $column['type'];
                if (! preg_match('/^(?:big|medium|small|tiny)?int(?:\(\d+\))?(?: unsigned)?$/iD', $type)) {
                    throw new RuntimeException("Unexpected key type on {$name}");
                }
                DB::statement("ALTER TABLE {$name} MODIFY user_id {$type} NULL");
            } else {
                Schema::table($name, fn (Blueprint $table) => $table->foreignId('user_id')->nullable()->change());
            }
        }

        if (! Schema::hasColumn('attendance', 'payment_status')) {
            Schema::table('attendance', function (Blueprint $table) {
                $table->string('walk_in_name', 100)->nullable();
                $table->string('payment_status', 16)->nullable()->index();
                $table->decimal('amount', 12, 2)->nullable();
                $table->string('currency', 10)->nullable();
                $table->unsignedBigInteger('sale_id')->nullable()->unique();
                $table->uuid('visit_token')->nullable()->unique();
            });
        }

        if (! Schema::hasColumn('sales', 'customer_id')) {
            Schema::table('sales', function (Blueprint $table) {
                // sales.user_id remains the cashier.
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->string('walk_in_name', 100)->nullable();
            });
        }

        // Old installations never advertised an expiry. Give any existing
        // recycle-bin entries a full recovery window without touching their dates.
        if (DB::table('users')->whereNotNull('deleted_at')->exists()
            || DB::table('pos_items')->whereNotNull('deleted_at')->exists()) {
            DB::table('system_settings')->insertOrIgnore([
                'key' => 'trash_grace_until', 'value' => now()->addDays(30)->toDateTimeString(),
            ]);
        }
    }

    public function down(): void
    {
        // Forward only. Dropping these columns would lose payments and walk-ins.
    }
};
