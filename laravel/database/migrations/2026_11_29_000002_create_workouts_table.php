<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 50);
            $table->integer('duration');
            $table->integer('calories_burned')->nullable();
            $table->text('notes')->nullable();
            $table->string('mood', 10)->nullable();
            $table->text('exercises')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'date', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workouts');
    }
};
