<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Driver;
use App\Models\FuelRecord;
use App\Models\RouteStop;
use App\Models\Student;
use App\Models\StudentTransportAssignment;
use App\Models\Term;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Services\System\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TransportController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    private function ensureEnabled(): void
    {
        if (! ($this->settings->school()?->transport_enabled ?? true)) {
            abort(403, 'Transport Management module is currently disabled in School Settings.');
        }
    }

    public function index(): View
    {
        $this->ensureEnabled();
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
        $activeTerm = app()->bound('activeTerm') ? app('activeTerm') : Term::where('is_current', true)->first();

        return view('operations.transport.index', [
            'vehicles' => Vehicle::orderBy('registration_no')->get(),
            'drivers' => Driver::orderBy('full_name')->get(),
            'routes' => TransportRoute::with(['vehicle', 'driver', 'stops'])->orderBy('route_name')->get(),
            'assignments' => StudentTransportAssignment::with(['student.currentClass', 'route', 'stop'])->latest()->get(),
            'maintenanceLogs' => VehicleMaintenance::with('vehicle')->latest('maintenance_date')->limit(20)->get(),
            'fuelLogs' => FuelRecord::with('vehicle')->latest('fuel_date')->limit(20)->get(),
            'students' => Student::where('status', 'active')->orderBy('surname')->get(),
            'activeYear' => $activeYear,
            'activeTerm' => $activeTerm,
        ]);
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'registration_no' => ['required', 'string', 'max:30', 'unique:vehicles,registration_no'],
            'vehicle_name' => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:4', 'max:120'],
        ]);

        Vehicle::create([...$validated, 'registration_no' => strtoupper($validated['registration_no'])]);
        return back()->with('success', 'School vehicle registered.');
    }

    public function storeDriver(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'license_no' => ['required', 'string', 'max:50', 'unique:drivers,license_no'],
            'license_expiry' => ['required', 'date'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        Driver::create($validated);
        return back()->with('success', 'Driver registered.');
    }

    public function storeRoute(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'route_name' => ['required', 'string', 'max:120'],
            'route_code' => ['required', 'string', 'max:20', 'unique:transport_routes,route_code'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'driver_id' => ['nullable', 'integer', 'exists:drivers,id'],
            'term_fee' => ['required', 'numeric', 'min:0'],
        ]);

        TransportRoute::create([...$validated, 'route_code' => strtoupper($validated['route_code'])]);
        return back()->with('success', 'Transport route created.');
    }

    public function storeStop(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'transport_route_id' => ['required', 'integer', 'exists:transport_routes,id'],
            'stop_name' => ['required', 'string', 'max:120'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'stop_order' => ['required', 'integer', 'min:1'],
        ]);

        RouteStop::create($validated);
        return back()->with('success', 'Route stop added.');
    }

    public function assignStudent(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
            'transport_route_id' => ['required', 'integer', 'exists:transport_routes,id'],
            'route_stop_id' => ['nullable', 'integer', 'exists:route_stops,id'],
        ]);

        StudentTransportAssignment::updateOrCreate(
            ['student_id' => $validated['student_id'], 'academic_year_id' => $validated['academic_year_id'], 'term_id' => $validated['term_id']],
            ['transport_route_id' => $validated['transport_route_id'], 'route_stop_id' => $validated['route_stop_id'] ?? null, 'status' => 'active']
        );

        return back()->with('success', 'Student assigned to bus route.');
    }

    public function storeMaintenance(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'maintenance_date' => ['required', 'date'],
            'description' => ['required', 'string'],
            'cost' => ['required', 'numeric', 'min:0'],
            'vendor' => ['nullable', 'string', 'max:120'],
        ]);

        VehicleMaintenance::create([...$validated, 'recorded_by' => Auth::id()]);
        return back()->with('success', 'Vehicle maintenance log recorded.');
    }

    public function storeFuel(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'fuel_date' => ['required', 'date'],
            'liters' => ['required', 'numeric', 'min:0.1'],
            'cost' => ['required', 'numeric', 'min:0'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
        ]);

        FuelRecord::create([...$validated, 'recorded_by' => Auth::id()]);
        return back()->with('success', 'Fuel log recorded.');
    }
}
