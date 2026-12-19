<?php

use App\Support\RecycleBin;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('gym:purge-trash', function () {
    $count = RecycleBin::purgeExpired();
    $this->info("Removed {$count} expired recycle bin entries.");
})->purpose('Remove profiles and products that have spent 30 days in the recycle bin');

Schedule::command('gym:purge-trash')->hourly()->withoutOverlapping();
