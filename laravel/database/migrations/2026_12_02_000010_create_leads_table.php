<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 100);
            $table->string('email')->nullable();
            $table->string('phone', 35)->nullable();
            $table->string('source', 80)->nullable();
            $table->string('stage', 16)->default('new');
            $table->date('follow_up_on')->nullable();
            $table->timestamps();
            $table->index(['stage', 'follow_up_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
