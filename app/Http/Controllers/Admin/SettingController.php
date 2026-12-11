<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\School;
use App\Models\SystemSetting;
use App\Services\Security\AuditService;
use App\Services\System\ServerHealthService;
use App\Services\System\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly AuditService $audit,
    ) {}

    public function index(ServerHealthService $health): View
    {
        $school = School::with('campuses')->firstOrFail();
        $systemSettings = SystemSetting::orderBy('group_name')->orderBy('setting_key')->get()->groupBy('group_name');

        return view('admin.settings.index', [
            'school' => $school,
            'systemSettings' => $systemSettings,
            'serverHealth' => $health->status(),
        ]);
    }

    public function updateSchool(Request $request): RedirectResponse
    {
        $school = School::firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'short_name' => ['nullable', 'string', 'max:40'],
            'motto' => ['nullable', 'string', 'max:200'],
            'curriculum_type' => ['required', 'in:ghana_nacca,international,hybrid'],
            'registration_code' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string'],
            'digital_gps_address' => ['nullable', 'string', 'max:40'],
            'currency_code' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'boarding_enabled' => ['nullable', 'boolean'],
            'transport_enabled' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $data = collect($validated)->except('logo')->all();
        $data['boarding_enabled'] = $request->boolean('boarding_enabled');
        $data['transport_enabled'] = $request->boolean('transport_enabled');

        if ($request->hasFile('logo')) {
            $uploadDir = public_path('uploads/branding');
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileName = 'school_logo_' . time() . '.' . $request->file('logo')->extension();
            $request->file('logo')->move($uploadDir, $fileName);
            $data['logo_path'] = 'uploads/branding/' . $fileName;
        }

        DB::transaction(function () use ($school, $data) {
            $old = $school->only(array_keys($data));
            $school->update($data);
            $this->settings->set('boarding_module_enabled', $data['boarding_enabled'], 'modules', 'boolean');
            $this->settings->set('transport_module_enabled', $data['transport_enabled'], 'modules', 'boolean');
            $this->settings->clearCache();
            $this->audit->log('settings', 'update_school', 'Updated school profile and institutional settings', $school, $old, $data);
        });

        return back()->with('success', 'Institution profile updated.');
    }

    public function updateSystem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['settings'] as $key => $value) {
                $existing = SystemSetting::where('setting_key', $key)->first();
                if ($existing) {
                    $this->settings->set($key, $value ?? '');
                }
            }
            $this->audit->log('settings', 'update_system', 'Updated offline system configuration parameters', null, null, $validated['settings']);
        });

        return back()->with('success', 'System settings saved.');
    }

    public function storeCampus(Request $request): RedirectResponse
    {
        $school = School::firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $campus = Campus::create([
            'school_id' => $school->id,
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_main' => false,
            'is_active' => true,
        ]);

        $this->settings->clearCache();
        $this->audit->log('settings', 'create_campus', "Added campus {$campus->name}", $campus);

        return back()->with('success', "Campus {$campus->name} added.");
    }
}
