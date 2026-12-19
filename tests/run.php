<?php

use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';

// XAMPP ships the SQLite driver but often leaves it disabled in php.ini.
// Enable it only for the test process, without changing Apache or the CLI.
$command = [PHP_BINARY];
if (! extension_loaded('pdo_sqlite') && PHP_OS_FAMILY === 'Windows') {
    $command[] = '-d';
    $command[] = 'extension=pdo_sqlite';
}

$process = new Process([...$command, 'vendor/bin/phpunit', ...array_slice($argv, 1)], dirname(__DIR__));
$process->setTimeout(null);
exit($process->run(static function (string $type, string $output) {
    fwrite($type === Process::ERR ? STDERR : STDOUT, $output);
}));
