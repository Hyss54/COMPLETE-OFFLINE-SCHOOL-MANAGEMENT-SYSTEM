<?php

use App\Services\System\BackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sms:backup {--scope=full}', function (BackupService $backups) {
    $log = $backups->createBackup('scheduled', (string) $this->option('scope'));
    $this->info("Scheduled backup created: {$log->file_path}");
})->purpose('Run automated local backup of MariaDB database and private documents');

Schedule::command('sms:backup --scope=full')->dailyAt('17:30');
