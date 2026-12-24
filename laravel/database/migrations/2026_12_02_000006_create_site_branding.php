<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->char('accent_color', 7);
            $table->char('sidebar_color', 7);
            $table->char('currency', 3);
            $table->string('logo_path')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        DB::table('site_settings')->insert([
            'id' => 1,
            'name' => 'Gym CRM',
            'accent_color' => '#156b56',
            'sidebar_color' => '#142b25',
            'currency' => 'USD',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
