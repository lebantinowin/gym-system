<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

foreach (glob(database_path('migrations/*.php')) as $file) {
    $name = basename($file, '.php');
    // Only the original legacy import predates the system settings migration.
    // Never mark later repairs or future schema changes as already applied.
    if ($name >= '2026_12_07_142206' || DB::table('migrations')->where('migration', $name)->exists()) {
        continue;
    }

    DB::table('migrations')->insertOrIgnore([
        'migration' => $name,
        'batch' => 1,
    ]);
}
