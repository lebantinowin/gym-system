<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class ImportLegacyAttendance extends Command
{
    protected $signature = 'gym:import-attendance {source : Name of the legacy database on the same server}
        {--with-workouts : Include legacy workout records}
        {--with-payments : Include legacy payment records}
        {--with-journal-nutrition : Include journal entries and meals}';

    protected $description = 'Import legacy accounts and daily attendance into an empty Laravel database';

    public function handle(): int
    {
        $target = DB::connection();
        $sourceName = $this->argument('source');

        if (! in_array($target->getDriverName(), ['mysql', 'mariadb'], true)
            || ! preg_match('/\A[a-zA-Z0-9_]+\z/', $sourceName)
            || strcasecmp($sourceName, $target->getDatabaseName()) === 0) {
            $this->error('Choose a separate MySQL or MariaDB source database on the same server.');

            return self::FAILURE;
        }

        $sourceConfig = $target->getConfig();
        $sourceConfig['database'] = $sourceName;
        unset($sourceConfig['url']);
        $source = DB::connectUsing('legacy_attendance_import', $sourceConfig);

        $withWorkouts = $this->option('with-workouts');
        $withPayments = $this->option('with-payments');
        $withJournalNutrition = $this->option('with-journal-nutrition');
        $users = $attendance = $workouts = $disabled = 0;

        $target->transaction(function () use ($source, $target, $withWorkouts, $withPayments, $withJournalNutrition, &$users, &$attendance, &$workouts, &$disabled): void {
            if ($target->table('users')->exists() || $target->table('attendance')->exists()
                || ($withWorkouts && $target->table('workouts')->exists())
                || ($withPayments && $target->table('payments')->exists())
                || ($withJournalNutrition && ($target->table('journal_entries')->exists() || $target->table('nutrition_logs')->exists()))) {
                throw new RuntimeException('Import requires empty destination tables.');
            }

            foreach ($source->table('users')->lazyById() as $row) {
                $role = $row->role === 'admin' ? 'admin' : 'user';
                $password = $row->password;

                if ($role === 'admin' && password_verify('admin123', $password)) {
                    $password = Hash::make(Str::random(64));
                    $disabled++;
                }

                $target->table('users')->insert([
                    'id' => $row->id,
                    'name' => $row->name,
                    'email' => $row->email,
                    'password' => $password,
                    'role' => $role,
                    'goal' => $row->goal ?? null,
                    'fitness_goal' => $row->fitness_goal ?? null,
                    'profile_picture' => $row->profile_picture ?? null,
                    'weight' => $row->weight ?? null,
                    'height' => $row->height ?? null,
                    'coach_style' => $row->coach_style ?? null,
                    'last_login' => $row->last_login ?? null,
                    'created_at' => $row->created_at,
                ]);
                $users++;
            }

            $source->table('attendance')->select(['id', 'user_id', 'date', 'attended'])->chunkById(500, function ($rows) use ($target, &$attendance): void {
                $target->table('attendance')->insert($rows->map(static fn ($row): array => (array) $row)->all());
                $attendance += $rows->count();
            });

            if ($withWorkouts) {
                $source->table('workouts')
                    ->select(['id', 'user_id', 'date', 'type', 'duration', 'calories_burned', 'notes', 'mood', 'exercises'])
                    ->chunkById(500, function ($rows) use ($target, &$workouts): void {
                        $target->table('workouts')->insert($rows->map(static fn ($row): array => (array) $row)->all());
                        $workouts += $rows->count();
                    });
            }

            if ($withPayments && $source->getSchemaBuilder()->hasTable('payments')) {
                $source->table('payments')->select(['id', 'user_id', 'amount', 'payment_date', 'method'])
                    ->chunkById(500, function ($rows) use ($target): void {
                        $target->table('payments')->insert($rows->map(static fn ($row): array => (array) $row)->all());
                    });
            }

            if ($withJournalNutrition) {
                $this->importJournalNutrition($source, $target);
            }
        });

        $this->info("Imported {$users} accounts and {$attendance} attendance records.");

        if ($withWorkouts) {
            $this->info("Imported {$workouts} workout records.");
        }

        if ($withPayments) {
            $this->info(sprintf('Imported payment records: %d.', $target->table('payments')->count()));
        }

        if ($withJournalNutrition) {
            $this->info(sprintf(
                'Imported %d journal entries and %d meals.',
                $target->table('journal_entries')->count(),
                $target->table('nutrition_logs')->count(),
            ));
        }

        if ($disabled > 0) {
            $this->warn("Replaced the legacy default password on {$disabled} admin account(s). Create a new admin account with gym:create-user --admin.");
        }

        return self::SUCCESS;
    }

    private function importJournalNutrition(Connection $source, Connection $target): void
    {
        $schema = $source->getSchemaBuilder();
        $journalTables = array_filter(
            ['mood_checkins', 'journal'],
            static fn (string $table): bool => $schema->hasTable($table),
        );

        foreach ($journalTables as $table) {
            $source->table($table)->chunkById(500, function ($rows) use ($target): void {
                $entries = $rows->map(static fn ($row): array => [
                    'user_id' => $row->user_id,
                    'date' => $row->date,
                    'mood' => $row->mood ?? '',
                    'weight' => $row->weight ?? null,
                    'chest' => $row->chest ?? null,
                    'waist' => $row->waist ?? null,
                    'hips' => $row->hips ?? null,
                    'notes' => $row->notes ?? null,
                    'archived' => (bool) ($row->archived ?? false),
                    'starred' => (bool) ($row->starred ?? false),
                    'created_at' => $row->created_at ?? null,
                    'updated_at' => $row->updated_at ?? null,
                ])->all();

                $target->table('journal_entries')->upsert($entries, ['user_id', 'date'], [
                    'mood', 'weight', 'chest', 'waist', 'hips', 'notes', 'archived', 'starred', 'created_at', 'updated_at',
                ]);
            });
        }

        if ($schema->hasTable('nutrition_logs')) {
            $source->table('nutrition_logs')->chunkById(500, function ($rows) use ($target): void {
                $target->table('nutrition_logs')->insert($rows->map(static fn ($row): array => [
                    'id' => $row->id,
                    'user_id' => $row->user_id,
                    'date' => $row->date,
                    'meal_type' => $row->meal_type,
                    'food_item' => $row->food_item,
                    'calories' => $row->calories,
                    'protein' => $row->protein ?? null,
                    'carbs' => $row->carbs ?? null,
                    'fat' => $row->fat ?? null,
                    'notes' => $row->notes ?? null,
                    'created_at' => $row->created_at ?? null,
                    'updated_at' => $row->updated_at ?? null,
                ])->all());
            });
        }
    }
}
