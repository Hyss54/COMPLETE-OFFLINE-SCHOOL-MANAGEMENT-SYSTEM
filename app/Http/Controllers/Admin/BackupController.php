<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupLog;
use App\Models\RestoreLog;
use App\Services\System\BackupService;
use App\Services\System\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly SettingService $settings,
    ) {}

    public function index(): View
    {
        return view('admin.backups.index', [
            'backupLogs' => BackupLog::with('creator')->latest('created_at')->paginate(15),
            'restoreLogs' => RestoreLog::with(['backup', 'restorer'])->latest('created_at')->limit(15)->get(),
            'backupPath' => $this->settings->get('backup_storage_path', storage_path('app/backups')),
            'scheduleTime' => $this->settings->get('backup_schedule_time', '17:30'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'in:database,documents,full'],
            'custom_path' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $log = $this->backups->createBackup('manual', $validated['scope'], $validated['custom_path'] ?: null);
            return back()->with('success', "Backup '{$log->backup_name}' created cleanly.");
        } catch (Throwable $e) {
            return back()->withErrors(['backup' => $e->getMessage()]);
        }
    }

    public function verify(BackupLog $backup): RedirectResponse
    {
        $ok = $this->backups->verifyBackup($backup);
        return $ok
            ? back()->with('success', "Backup '{$backup->backup_name}' verified (SHA-256 checksum valid).")
            : back()->withErrors(['backup' => "Verification failed: {$backup->fresh()->error_message}"]);
    }

    public function download(BackupLog $backup): BinaryFileResponse
    {
        abort_unless(file_exists($backup->file_path), 404, 'Backup file not found on disk.');
        return response()->download($backup->file_path);
    }

    public function restore(Request $request, BackupLog $backup): RedirectResponse
    {
        $validated = $request->validate([
            'admin_password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['admin_password'], Auth::user()->password)) {
            return back()->withErrors(['admin_password' => 'Administrator password verification failed. Restore aborted.']);
        }

        try {
            $this->backups->restoreBackup($backup);
            return back()->with('success', "Database restored from '{$backup->backup_name}' (pre-restore safety backup saved).");
        } catch (Throwable $e) {
            return back()->withErrors(['backup' => $e->getMessage()]);
        }
    }

    public function updateSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'backup_storage_path' => ['required', 'string', 'max:300'],
            'backup_schedule_time' => ['required', 'date_format:H:i'],
        ]);

        $this->settings->set('backup_storage_path', $validated['backup_storage_path'], 'backup', 'path');
        $this->settings->set('backup_schedule_time', $validated['backup_schedule_time'], 'backup', 'string');

        return back()->with('success', 'Backup target location and schedule updated.');
    }
}
