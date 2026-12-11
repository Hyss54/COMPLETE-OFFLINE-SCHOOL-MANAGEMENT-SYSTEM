<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\BoardingAllocation;
use App\Models\BoardingRollCall;
use App\Models\Dormitory;
use App\Models\DormitoryBed;
use App\Models\DormitoryRoom;
use App\Models\House;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Term;
use App\Services\Operations\BoardingService;
use App\Services\System\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class BoardingController extends Controller
{
    public function __construct(
        private readonly BoardingService $boarding,
        private readonly SettingService $settings,
    ) {}

    private function ensureEnabled(): void
    {
        if (! ($this->settings->school()?->boarding_enabled ?? true)) {
            abort(403, 'Boarding Management module is currently disabled in School Settings.');
        }
    }

    public function index(): View
    {
        $this->ensureEnabled();
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
        $activeTerm = app()->bound('activeTerm') ? app('activeTerm') : Term::where('is_current', true)->first();

        return view('operations.boarding.index', [
            'dormitories' => Dormitory::with(['house', 'supervisor', 'rooms.beds'])->orderBy('name')->get(),
            'houses' => House::where('is_active', true)->orderBy('name')->get(),
            'staffList' => Staff::where('employment_status', 'active')->orderBy('surname')->get(),
            'availableBeds' => DormitoryBed::with('room.dormitory')->where('status', 'available')->get(),
            'allocations' => BoardingAllocation::with(['student.currentClass', 'bed.room.dormitory'])->where('status', 'active')->latest()->get(),
            'rollCalls' => BoardingRollCall::with(['dormitory', 'student'])->latest('roll_date')->limit(30)->get(),
            'students' => Student::where('status', 'active')->orderBy('surname')->get(),
            'activeYear' => $activeYear,
            'activeTerm' => $activeTerm,
        ]);
    }

    public function storeDormitory(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'house_id' => ['nullable', 'integer', 'exists:houses,id'],
            'name' => ['required', 'string', 'max:100', 'unique:dormitories,name'],
            'gender' => ['required', 'in:male,female,mixed'],
            'supervisor_staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        Dormitory::create($validated);
        return back()->with('success', 'Dormitory created.');
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'dormitory_id' => ['required', 'integer', 'exists:dormitories,id'],
            'room_number' => ['required', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:40'],
        ]);

        DB::transaction(function () use ($validated) {
            $room = DormitoryRoom::create($validated);
            for ($i = 1; $i <= (int) $validated['capacity']; $i++) {
                DormitoryBed::create([
                    'dormitory_room_id' => $room->id,
                    'bed_code' => $room->room_number . '-B' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                    'status' => 'available',
                ]);
            }
        });

        return back()->with('success', 'Dormitory room and beds created.');
    }

    public function allocateBed(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'dormitory_bed_id' => ['required', 'integer', 'exists:dormitory_beds,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['required', 'integer', 'exists:terms,id'],
        ]);

        try {
            $student = Student::findOrFail($validated['student_id']);
            $bed = DormitoryBed::findOrFail($validated['dormitory_bed_id']);
            $this->boarding->allocateBed($student, $bed, (int) $validated['academic_year_id'], (int) $validated['term_id']);
            return back()->with('success', "Bed {$bed->bed_code} allocated to {$student->full_name}.");
        } catch (Throwable $e) {
            return back()->withErrors(['boarding' => $e->getMessage()]);
        }
    }

    public function checkoutBed(BoardingAllocation $allocation): RedirectResponse
    {
        $this->ensureEnabled();
        $this->boarding->checkoutBed($allocation);
        return back()->with('success', 'Student checked out and bed freed.');
    }

    public function recordRollCall(Request $request): RedirectResponse
    {
        $this->ensureEnabled();
        $validated = $request->validate([
            'dormitory_id' => ['required', 'integer', 'exists:dormitories,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'roll_date' => ['required', 'date'],
            'session_type' => ['required', 'in:morning,evening'],
            'status' => ['required', 'in:present,absent,exeat,sickbay'],
        ]);

        BoardingRollCall::updateOrCreate(
            ['student_id' => $validated['student_id'], 'roll_date' => $validated['roll_date'], 'session_type' => $validated['session_type']],
            ['dormitory_id' => $validated['dormitory_id'], 'status' => $validated['status'], 'recorded_by' => Auth::id()]
        );

        return back()->with('success', 'Boarding roll call recorded.');
    }
}
