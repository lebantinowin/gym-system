<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('mood', 10);
            foreach (['weight', 'chest', 'waist', 'hips'] as $measurement) {
                $table->decimal($measurement, 5, 2)->nullable();
            }
            $table->text('notes')->nullable();
            $table->boolean('archived')->default(false);
            $table->boolean('starred')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'date']);
            $table->index(['user_id', 'archived', 'date']);
        });

        Schema::create('nutrition_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->enum('meal_type', ['breakfast', 'lunch', 'dinner', 'snack']);
            $table->string('food_item');
            $table->integer('calories');
            foreach (['protein', 'carbs', 'fat'] as $nutrient) {
                $table->decimal($nutrient, 5, 2)->nullable();
            }
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'date', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nutrition_logs');
        Schema::dropIfExists('journal_entries');
    }
};
