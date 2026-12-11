<?php

namespace Tests\Feature;

use App\Models\BackupLog;
use App\Models\MessageRecipient;
use App\Models\NotificationLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class Phase6ManagementReportingBackupsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function userWithRole(string $slug, string $username): User
    {
        $user = User::factory()->create(['username' => $username, 'must_change_password' => false]);
        $role = Role::where('slug', $slug)->firstOrFail();
        $user->roles()->attach($role->id, ['is_primary' => true]);
        return $user;
    }

    public function test_all_17_role_dashboards_render_cleanly(): void
    {
        $roles = Role::all();
        $this->assertCount(17, $roles);

        foreach ($roles as $role) {
            $user = $this->userWithRole($role->slug, "role_{$role->slug}");
            $this->actingAs($user)
                ->get('/dashboard')
                ->assertOk()
                ->assertSee($role->name);
        }
    }

    public function test_offline_announcements_target_audience_and_internal_messaging(): void
    {
        $headmaster = $this->userWithRole('headmaster', 'hm1');
        $teacher = $this->userWithRole('class_teacher', 'tch_comm');
        $parent = $this->userWithRole('parent', 'par_comm');

        $this->actingAs($headmaster);
        $this->post('/communications/announcements', [
            'title' => 'Staff Academic Briefing',
            'body' => 'Meeting at 2pm in Staff Room.',
            'audience_type' => 'teachers',
            'priority' => 'important',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('notification_logs', ['user_id' => $teacher->id, 'category' => 'announcement']);
        $this->assertSame(0, NotificationLog::where('user_id', $parent->id)->count());

        $this->post('/communications/messages', [
            'recipient_ids' => [$teacher->id],
            'subject' => 'Term Timetable Review',
            'body' => 'Please confirm Period 3 assignment.',
        ])->assertSessionHasNoErrors();

        $msgRec = MessageRecipient::where('recipient_id', $teacher->id)->firstOrFail();
        $this->actingAs($teacher);
        $this->get('/communications?tab=messages')->assertOk()->assertSee('Term Timetable Review');
        $this->post("/communications/messages/{$msgRec->id}/read")->assertSessionHasNoErrors();
        $this->assertTrue($msgRec->fresh()->is_read);
    }

    public function test_reports_hub_exports_and_permission_guards(): void
    {
        $headmaster = $this->userWithRole('headmaster', 'hm_rep');
        $teacher = $this->userWithRole('class_teacher', 'tch_rep');

        $this->actingAs($headmaster);
        $this->get('/reports')->assertOk();
        $pdfStudents = $this->get('/reports/students?format=pdf');
        $pdfStudents->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfStudents->headers->get('Content-Type'));
        $this->get('/reports/students?format=csv')->assertOk();
        $this->get('/reports/staff')->assertOk();
        $this->get('/reports/inventory')->assertOk();
        $this->get('/reports/discipline')->assertOk();
        $pdfFinance = $this->get('/reports/finance-summary');
        $pdfFinance->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfFinance->headers->get('Content-Type'));

        // Teacher cannot export finance or staff reports
        $this->actingAs($teacher);
        $this->get('/reports/finance-summary')->assertForbidden();
        $this->get('/reports/staff')->assertForbidden();
    }

    public function test_local_backup_creation_verification_and_password_guarded_restore(): void
    {
        $admin = User::where('username', 'superadmin')->firstOrFail();
        $headmaster = $this->userWithRole('headmaster', 'hm_bk');

        $this->actingAs($headmaster)->get('/admin/backups')->assertForbidden();

        $backupDir = storage_path('app/test_backups');
        File::deleteDirectory($backupDir);

        $this->actingAs($admin);
        $this->post('/admin/backups', [
            'scope' => 'full',
            'custom_path' => $backupDir,
        ])->assertSessionHasNoErrors();

        $backup = BackupLog::firstOrFail();
        $this->assertFileExists($backup->file_path);
        $this->assertNotEmpty($backup->checksum_sha256);

        $this->post("/admin/backups/{$backup->id}/verify")->assertSessionHasNoErrors();
        $this->assertSame('verified', $backup->fresh()->status);

        // Wrong password blocks restore
        $this->post("/admin/backups/{$backup->id}/restore", [
            'admin_password' => 'WrongPassword!',
        ])->assertSessionHasErrors('admin_password');

        // CLI scheduled backup command works
        $this->artisan('sms:backup --scope=database')->assertSuccessful();

        File::deleteDirectory($backupDir);
    }
}
