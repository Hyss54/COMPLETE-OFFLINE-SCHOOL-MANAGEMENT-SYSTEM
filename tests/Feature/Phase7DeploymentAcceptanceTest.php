<?php

namespace Tests\Feature;

use App\Models\BackupLog;
use App\Models\Department;
use App\Models\RestoreLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Phase7DeploymentAcceptanceTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_local_offline_assets_exist_and_zero_external_urls_in_views(): void
    {
        $requiredAssets = [
            public_path('assets/css/bootstrap.min.css'),
            public_path('assets/css/bootstrap-icons.min.css'),
            public_path('assets/css/fonts.css'),
            public_path('assets/css/app.css'),
            public_path('assets/js/bootstrap.bundle.min.js'),
            public_path('assets/js/chart.umd.js'),
            public_path('assets/js/app.js'),
            public_path('assets/fonts/bootstrap-icons/bootstrap-icons.woff2'),
            public_path('assets/fonts/inter/inter-latin-400-normal.woff2'),
            public_path('assets/fonts/inter/inter-latin-600-normal.woff2'),
        ];

        foreach ($requiredAssets as $path) {
            $this->assertFileExists($path);
            $this->assertGreaterThan(0, filesize($path));
        }

        $bladeFiles = File::allFiles(resource_path('views'));
        foreach ($bladeFiles as $file) {
            $content = File::get($file->getPathname());
            $this->assertDoesNotMatchRegularExpression('/https?:\/\//i', $content, "External URL found in {$file->getFilename()}");
        }
    }

    public function test_end_to_end_mariadb_backup_and_restore_recovers_deleted_data(): void
    {
        $admin = User::where('username', 'superadmin')->firstOrFail();
        $backupDir = storage_path('app/test_restore_roundtrip');
        File::deleteDirectory($backupDir);

        $this->actingAs($admin);

        // 1. Create a committed department record
        $dept = Department::create([
            'code' => 'DRTEST',
            'name' => 'Disaster Recovery Test Dept',
            'type' => 'academic',
        ]);
        $this->assertDatabaseHas('departments', ['code' => 'DRTEST']);

        // 2. Take database backup via controller
        $this->post('/admin/backups', [
            'scope' => 'database',
            'custom_path' => $backupDir,
        ])->assertSessionHasNoErrors();

        $backup = BackupLog::latest('id')->firstOrFail();
        $this->assertFileExists($backup->file_path);

        // 3. Simulate accidental deletion of the record
        $dept->forceDelete();
        $this->assertDatabaseMissing('departments', ['code' => 'DRTEST']);

        // 4. Restore with Super Admin password verification
        $this->post("/admin/backups/{$backup->id}/restore", [
            'admin_password' => 'Admin@2026!',
        ])->assertSessionHasNoErrors();

        // 5. Verify deleted record is recovered and restore log recorded
        $this->assertDatabaseHas('departments', ['code' => 'DRTEST']);
        $this->assertDatabaseHas('restore_logs', ['source_path' => $backup->file_path, 'status' => 'completed']);

        File::deleteDirectory($backupDir);
    }
}
