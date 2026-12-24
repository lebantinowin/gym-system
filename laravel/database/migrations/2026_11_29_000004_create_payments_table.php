<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->dateTime('payment_date');
            $table->string('method', 50)->nullable();
            $table->uuid('submission_id')->nullable()->unique();
            $table->timestamps();
            $table->index(['payment_date', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
