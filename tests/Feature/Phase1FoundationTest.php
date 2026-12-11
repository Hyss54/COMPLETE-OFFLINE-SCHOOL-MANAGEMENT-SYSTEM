<?php

namespace Tests\Feature;

use App\Models\EducationalLevel;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_health_endpoint_reports_mariadb_and_offline_headers(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJson([
                'status' => 'healthy',
                'database' => 'connected',
                'offline_mode' => true,
            ]);

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
    }

    public function test_guest_is_redirected_to_login_and_assets_are_strictly_local(): void
    {
        $this->get('/')->assertRedirect('/login');

        $loginPage = $this->get('/login');
        $loginPage->assertOk();

        $html = $loginPage->getContent();
        $this->assertStringContainsString('/assets/css/bootstrap.min.css', $html);
        $this->assertStringContainsString('/assets/js/bootstrap.bundle.min.js', $html);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('cdnjs.cloudflare.com', $html);
    }

    public function test_seeded_17_roles_and_kg_to_shs3_structure_exist(): void
    {
        $this->assertSame(17, Role::count());
        $this->assertDatabaseHas('educational_levels', ['code' => 'KG', 'grading_mode' => 'competency']);
        $this->assertDatabaseHas('educational_levels', ['code' => 'PRI', 'grading_mode' => 'numerical']);
        $this->assertDatabaseHas('educational_levels', ['code' => 'JHS', 'grading_mode' => 'bece']);
        $this->assertDatabaseHas('educational_levels', ['code' => 'SHS', 'grading_mode' => 'wassce']);
        $this->assertDatabaseHas('classes', ['code' => 'KG1']);
        $this->assertDatabaseHas('classes', ['code' => 'SHS3', 'is_terminal_class' => true]);
    }

    public function test_superadmin_login_logs_success_and_renders_dashboard_without_cdns(): void
    {
        $response = $this->post('/login', [
            'username' => 'superadmin',
            'password' => 'Admin@2026!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('login_logs', [
            'username_attempted' => 'superadmin',
            'status' => 'success',
        ]);

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk();
        $this->assertStringContainsString('/assets/js/chart.umd.js', $dashboard->getContent());
        $this->assertStringNotContainsString('cdn.', $dashboard->getContent());
    }

    public function test_brute_force_login_locks_account_and_admin_can_unlock_via_password_reset(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'username' => 'superadmin',
                'password' => 'WrongPassword123',
            ]);
        }

        $admin = User::where('username', 'superadmin')->firstOrFail();
        $this->assertTrue($admin->isLocked());
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $admin->id,
            'status' => 'locked',
        ]);

        // Even correct password is blocked while locked
        $this->post('/login', [
            'username' => 'superadmin',
            'password' => 'Admin@2026!',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // Create second super admin to unlock & reset
        $admin2 = User::factory()->create(['username' => 'admin2']);
        $superRole = Role::where('slug', 'super_admin')->firstOrFail();
        $admin2->roles()->attach($superRole->id, ['is_primary' => true]);

        $this->actingAs($admin2)
            ->post("/admin/users/{$admin->id}/reset-password", [
                'new_password' => 'NewAdmin@2026!',
                'new_password_confirmation' => 'NewAdmin@2026!',
                'must_change_password' => '1',
            ])
            ->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertFalse($admin->isLocked());
        $this->assertTrue($admin->must_change_password);
    }

    public function test_backend_rbac_strictly_blocks_unauthorized_roles(): void
    {
        $teacher = User::factory()->create(['username' => 'teacher1']);
        $teacherRole = Role::where('slug', 'class_teacher')->firstOrFail();
        $teacher->roles()->attach($teacherRole->id, ['is_primary' => true]);

        $this->actingAs($teacher);

        // Allowed routes
        $this->get('/dashboard')->assertOk();
        $this->get('/academic/structure')->assertOk();

        // Blocked admin & structure write routes
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/admin/audit-logs')->assertForbidden();
        $this->post('/academic/structure/levels', [
            'name' => 'Illegal Level',
            'code' => 'ILL',
            'category' => 'custom',
            'sort_order' => 99,
            'grading_mode' => 'numerical',
        ])->assertForbidden();
    }

    public function test_idle_session_timeout_logs_out_user_and_records_timeout(): void
    {
        $admin = User::where('username', 'superadmin')->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['last_activity_ts' => time() - (45 * 60)])
            ->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $admin->id,
            'status' => 'timeout',
        ]);
    }

    public function test_super_admin_can_configure_custom_level_class_settings_and_switch_context(): void
    {
        $admin = User::where('username', 'superadmin')->firstOrFail();
        $this->actingAs($admin);

        // Add custom educational level without touching code
        $this->post('/academic/structure/levels', [
            'name' => 'Creche & Nursery',
            'code' => 'CRE',
            'category' => 'custom',
            'sort_order' => 0 ?: 1,
            'grading_mode' => 'competency',
            'has_programmes' => '0',
        ])->assertSessionHasNoErrors();

        $level = EducationalLevel::where('code', 'CRE')->firstOrFail();

        // Add class under custom level
        $this->post('/academic/structure/classes', [
            'educational_level_id' => $level->id,
            'name' => 'Nursery 1',
            'code' => 'NUR1',
            'sequence_order' => 1,
            'capacity' => 25,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('classes', ['code' => 'NUR1', 'educational_level_id' => $level->id]);

        // Update school settings
        $this->post('/admin/settings/school', [
            'name' => 'Ghana International Model School',
            'short_name' => 'GIMS',
            'curriculum_type' => 'hybrid',
            'currency_code' => 'GHS',
            'currency_symbol' => 'GH₵',
            'boarding_enabled' => '1',
            'transport_enabled' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schools', ['short_name' => 'GIMS', 'curriculum_type' => 'hybrid']);
        $this->assertDatabaseHas('audit_logs', ['module' => 'settings', 'action' => 'update_school']);

        // Verify all Phase 1 pages render cleanly with zero Blade/SQL errors
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/roles')->assertOk();
        $this->get('/admin/settings')->assertOk();
        $this->get('/admin/audit-logs')->assertOk();
        $this->get('/admin/audit-logs?tab=logins')->assertOk();
        $this->get('/profile')->assertOk();
        foreach (['years', 'levels', 'departments', 'programmes', 'subjects', 'calendar', 'rules'] as $tab) {
            $this->get("/academic/structure?tab={$tab}")->assertOk();
        }
    }
}
