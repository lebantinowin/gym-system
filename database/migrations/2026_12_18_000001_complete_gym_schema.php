<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Early Laravel installs used plural placeholders. The original app uses
        // singular names. Never replace a populated table or merge conflicting IDs.
        foreach (['attendances' => 'attendance', 'user_activities' => 'user_activity'] as $old => $current) {
            if (! Schema::hasTable($current) && Schema::hasTable($old)) {
                Schema::rename($old, $current);
            }
        }

        $this->complete('users', function (Blueprint $table) {
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
        });

        $this->complete('attendance', function (Blueprint $table, bool $hasRows) {
            $table->foreignId('user_id')->nullable($hasRows);
            $table->date('date')->nullable($hasRows);
            $table->boolean('attended')->default(true);
        });

        $this->complete('mood_checkins', function (Blueprint $table, bool $hasRows) {
            $table->foreignId('user_id')->nullable($hasRows);
            $table->date('date')->nullable($hasRows);
            $table->string('mood', 10)->nullable($hasRows);
            $table->text('notes')->nullable();
            $table->boolean('archived')->default(false);
            $table->boolean('starred')->default(false);
        });

        $this->complete('notifications', function (Blueprint $table, bool $hasRows) {
            $table->foreignId('user_id')->nullable($hasRows);
            $table->string('type', 50)->default('system');
            $table->string('title', 100)->nullable($hasRows);
            $table->text('message')->nullable($hasRows);
            $table->string('icon', 50)->default('fas fa-bell');
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        $this->complete('chats', function (Blueprint $table, bool $hasRows) {
            $table->foreignId('user_id')->nullable($hasRows);
            $table->text('message')->nullable($hasRows);
            $table->boolean('is_ai')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        $this->complete('messages', function (Blueprint $table, bool $hasRows) {
            $table->foreignId('sender_id')->nullable($hasRows);
            $table->foreignId('receiver_id')->nullable($hasRows);
            $table->text('message')->nullable($hasRows);
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        $this->complete('nutrition_logs', function (Blueprint $table, bool $hasRows) {
            $table->foreignId('user_id')->nullable($hasRows);
            $table->date('date')->nullable($hasRows);
            $table->string('meal_type', 30)->nullable($hasRows);
            $table->string('food_item')->nullable($hasRows);
            $table->unsignedInteger('calories')->nullable($hasRows);
            $table->decimal('protein', 5, 2)->nullable();
            $table->decimal('carbs', 5, 2)->nullable();
            $table->decimal('fat', 5, 2)->nullable();
            $table->text('notes')->nullable();
        });

        $this->complete('feedback', function (Blueprint $table, bool $hasRows) {
            $table->foreignId('user_id')->nullable($hasRows);
            $table->foreignId('admin_id')->nullable();
            $table->string('title')->nullable($hasRows);
            $table->text('message')->nullable($hasRows);
            $table->string('status', 30)->default('pending');
            $table->timestamps();
        });

        $this->complete('ai_responses', function (Blueprint $table, bool $hasRows) {
            $table->string('trigger_word', 50)->nullable($hasRows);
            $table->text('response')->nullable($hasRows);
            $table->string('category', 50)->nullable($hasRows);
        });

        $this->complete('user_activity', function (Blueprint $table, bool $hasRows) {
            $table->foreignId('user_id')->nullable($hasRows);
            $table->string('activity_type', 50)->nullable($hasRows);
            $table->text('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    private function complete(string $name, Closure $define): void
    {
        if (! Schema::hasTable($name)) {
            Schema::create($name, fn (Blueprint $table) => $table->id());
        }

        $existing = Schema::getColumnListing($name);
        $hasRows = DB::table($name)->exists();

        Schema::table($name, function (Blueprint $table) use ($define, $existing, $hasRows) {
            // removeColumn removes a pending definition from the blueprint.
            // It does not issue DROP COLUMN against the database.
            $define($table, $hasRows);
            foreach ($existing as $column) {
                $table->removeColumn($column);
            }

            foreach ($table->getColumns() as $column) {
                if (in_array($column->name, ['user_id', 'admin_id', 'sender_id', 'receiver_id'], true)) {
                    $table->index($column->name);
                }
            }
        });

        if (in_array($name, ['attendance', 'mood_checkins'], true)
            && ! Schema::hasIndex($name, ['user_id', 'date'], 'unique')) {
            $duplicates = DB::table($name)->whereNotNull('user_id')->whereNotNull('date')
                ->groupBy('user_id', 'date')->havingRaw('COUNT(*) > 1')->exists();
            if ($duplicates) {
                throw new RuntimeException("Duplicate user/date pairs in {$name}. Review the records before retrying.");
            }
            Schema::table($name, fn (Blueprint $table) => $table->unique(['user_id', 'date']));
        }
    }

    public function down(): void
    {
        // Forward-only. An upgrade cannot tell newly populated columns from legacy data.
    }
};
