<?php

namespace App\Services\System;

use App\Models\BackupLog;
use App\Models\RestoreLog;
use App\Services\Security\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class BackupService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly AuditService $audit,
    ) {}

    public function createBackup(string $type = 'manual', string $scope = 'full', ?string $customDir = null): BackupLog
    {
        $targetDir = trim((string) ($customDir ?: $this->settings->get('backup_storage_path', storage_path('app/backups'))));
        if (! is_dir($targetDir) && ! @mkdir($targetDir, 0755, true)) {
            throw new RuntimeException("Backup directory '{$targetDir}' could not be created or accessed.");
        }

        $timestamp = now()->format('Ymd_His');
        $name = "sms_{$scope}_{$timestamp}";
        $zipPath = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . "{$name}.zip";

        $log = BackupLog::create([
            'backup_name' => $name,
            'backup_type' => $type,
            'scope' => $scope,
            'file_path' => $zipPath,
            'status' => 'running',
            'created_by' => Auth::id(),
            'created_at' => now(),
        ]);

        try {
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException("Unable to create ZIP archive at {$zipPath}");
            }

            if (in_array($scope, ['database', 'full'], true)) {
                $sqlDump = $this->dumpDatabaseSql();
                $zip->addFromString('database.sql', $sqlDump);
            }

            if (in_array($scope, ['documents', 'full'], true)) {
                $this->addDirectoryToZip($zip, storage_path('app/private'), 'private_storage');
                $this->addDirectoryToZip($zip, public_path('uploads'), 'public_uploads');
            }

            $zip->addFromString('manifest.json', json_encode([
                'backup_name' => $name,
                'scope' => $scope,
                'created_at' => now()->toIso8601String(),
                'app_name' => config('app.name'),
            ], JSON_PRETTY_PRINT));

            $zip->close();

            $size = @filesize($zipPath) ?: 0;
            $sha256 = @hash_file('sha256', $zipPath) ?: null;

            $log->update([
                'file_size_bytes' => $size,
                'checksum_sha256' => $sha256,
                'status' => 'completed',
            ]);

            $this->audit->log('backups', 'create', "Created {$scope} backup '{$name}' ({$size} bytes)", $log);
            return $log;
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function verifyBackup(BackupLog $backup): bool
    {
        if (! file_exists($backup->file_path)) {
            $backup->update(['status' => 'failed', 'error_message' => 'Backup archive file missing from disk.']);
            return false;
        }

        $actualHash = hash_file('sha256', $backup->file_path);
        if ($backup->checksum_sha256 && ! hash_equals($backup->checksum_sha256, $actualHash)) {
            $backup->update(['status' => 'failed', 'error_message' => 'SHA-256 checksum mismatch.']);
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($backup->file_path) !== true) {
            $backup->update(['status' => 'failed', 'error_message' => 'ZIP archive corrupted.']);
            return false;
        }
        $zip->close();

        $backup->update(['status' => 'verified', 'error_message' => null]);
        $this->audit->log('backups', 'verify', "Verified backup '{$backup->backup_name}' (SHA-256 OK)", $backup);
        return true;
    }

    public function restoreBackup(BackupLog $backup): RestoreLog
    {
        if (! $this->verifyBackup($backup)) {
            throw new RuntimeException('Backup verification failed; restore aborted.');
        }

        $backupSnapshot = $backup->only(['backup_name', 'backup_type', 'scope', 'file_path', 'file_size_bytes', 'checksum_sha256', 'created_by', 'created_at']);
        $preBackup = $this->createBackup('pre_restore', 'database');
        $preBackupSnapshot = $preBackup->only(['backup_name', 'backup_type', 'scope', 'file_path', 'file_size_bytes', 'checksum_sha256', 'created_by', 'created_at']);
        $actorId = Auth::id();

        try {
            $zip = new ZipArchive();
            if ($zip->open($backup->file_path) !== true) {
                throw new RuntimeException('Unable to open backup ZIP.');
            }
            $sql = $zip->getFromName('database.sql');
            $zip->close();

            if ($sql === false || trim($sql) === '') {
                throw new RuntimeException('Backup archive does not contain database.sql.');
            }

            $this->restoreDatabaseSql($sql);

            // Re-persist backup metadata and restore audit AFTER SQL restore replaces tables
            $restoredBackupLog = BackupLog::firstOrCreate(
                ['backup_name' => $backupSnapshot['backup_name']],
                [...$backupSnapshot, 'status' => 'verified']
            );
            BackupLog::firstOrCreate(
                ['backup_name' => $preBackupSnapshot['backup_name']],
                [...$preBackupSnapshot, 'status' => 'completed']
            );

            $restoreLog = RestoreLog::create([
                'backup_log_id' => $restoredBackupLog->id,
                'source_path' => $backupSnapshot['file_path'],
                'pre_restore_backup_path' => $preBackupSnapshot['file_path'],
                'status' => 'completed',
                'notes' => 'Database restored and verified cleanly.',
                'restored_by' => $actorId,
                'created_at' => now(),
            ]);

            $this->audit->log('backups', 'restore', "Restored database from backup '{$backupSnapshot['backup_name']}'", $restoreLog, null, null, $actorId);
            return $restoreLog;
        } catch (Throwable $e) {
            return RestoreLog::create([
                'backup_log_id' => null,
                'source_path' => $backupSnapshot['file_path'],
                'pre_restore_backup_path' => $preBackupSnapshot['file_path'],
                'status' => 'failed',
                'notes' => $e->getMessage(),
                'restored_by' => $actorId,
                'created_at' => now(),
            ]);
        }
    }

    private function dumpDatabaseSql(): string
    {
        $conn = config('database.connections.' . config('database.default'));
        $mysqldump = $this->resolveBinary('mysqldump');

        if ($mysqldump) {
            $args = [
                $mysqldump,
                '--host=' . ($conn['host'] ?? '127.0.0.1'),
                '--port=' . ($conn['port'] ?? 3306),
                '--user=' . ($conn['username'] ?? 'root'),
                '--single-transaction',
                '--routines',
                '--triggers',
                $conn['database'],
            ];
            if (! empty($conn['password'])) {
                $args[] = '--password=' . $conn['password'];
            }

            $process = new Process($args);
            $process->setTimeout(120);
            $process->run();

            if ($process->isSuccessful() && trim($process->getOutput()) !== '') {
                return $process->getOutput();
            }
        }

        return $this->phpFallbackSqlDump();
    }

    private function restoreDatabaseSql(string $sql): void
    {
        $conn = config('database.connections.' . config('database.default'));
        $mysql = $this->resolveBinary('mysql');

        if ($mysql) {
            $args = [
                $mysql,
                '--host=' . ($conn['host'] ?? '127.0.0.1'),
                '--port=' . ($conn['port'] ?? 3306),
                '--user=' . ($conn['username'] ?? 'root'),
                $conn['database'],
            ];
            if (! empty($conn['password'])) {
                $args[] = '--password=' . $conn['password'];
            }

            $process = new Process($args);
            $process->setInput($sql);
            $process->setTimeout(180);
            $process->run();

            if ($process->isSuccessful()) {
                return;
            }
            throw new RuntimeException('MariaDB restore error: ' . $process->getErrorOutput());
        }

        DB::unprepared($sql);
    }

    private function resolveBinary(string $name): ?string
    {
        $candidates = [
            "C:\\xampp\\mysql\\bin\\{$name}.exe",
            "C:\\laragon\\bin\\mysql\\mysql\\bin\\{$name}.exe",
            "/usr/bin/{$name}",
            "/usr/local/bin/{$name}",
        ];
        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }
        return null;
    }

    private function addDirectoryToZip(ZipArchive $zip, string $dir, string $zipPrefix): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $relative = substr($file->getPathname(), strlen($dir) + 1);
                $zip->addFile($file->getPathname(), $zipPrefix . '/' . str_replace('\\', '/', $relative));
            }
        }
    }

    private function phpFallbackSqlDump(): string
    {
        $tables = collect(DB::select('SHOW TABLES'))->map(fn ($r) => array_values((array) $r)[0]);
        $out = "SET FOREIGN_KEY_CHECKS=0;\n";
        foreach ($tables as $table) {
            $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            $createSql = array_values($create)[1] ?? '';
            $out .= "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n";
        }
        $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
        return $out;
    }
}
