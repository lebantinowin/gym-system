<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaUpgradeTest extends TestCase
{
    public function test_reapplying_repairs_keeps_existing_records_and_ids(): void
    {
        $user = User::factory()->create(['created_at' => now()->subYear()]);
        DB::table('attendance')->insert(['user_id' => $user->id, 'date' => '2025-04-25', 'attended' => 1]);
        DB::table('chats')->insert(['user_id' => $user->id, 'message' => 'Saved text']);
        $user->delete();

        $before = [];
        foreach (['users', 'attendance', 'chats', 'system_settings'] as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->get()->toArray();
        }

        $this->applyRepairs();

        foreach ($before as $table => $records) {
            $this->assertEquals($records, DB::table($table)->orderBy('id')->get()->toArray());
        }
    }

    public function test_placeholder_rows_are_retained_without_inventing_an_owner(): void
    {
        // Reproduce an older Laravel installation inside the in-memory database.
        $this->assertDatabaseCount('attendance', 0);
        Schema::drop('attendance');
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
        DB::table('attendances')->insert(['id' => 51, 'created_at' => '2025-03-16 01:00:00']);

        $this->applyRepairs();

        $this->assertDatabaseHas('attendance', [
            'id' => 51, 'created_at' => '2025-03-16 01:00:00', 'user_id' => null, 'date' => null,
        ]);
        $this->assertTrue(Schema::hasIndex('attendance', ['user_id', 'date'], 'unique'));
    }

    private function applyRepairs(): void
    {
        (require database_path('migrations/2026_12_18_000001_complete_gym_schema.php'))->up();
        (require database_path('migrations/2026_12_18_000002_add_missing_framework_tables.php'))->up();
    }
}
