<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentDisciplinaryRecord;
use App\Models\StudentMedicalRecord;
use App\Models\Term;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WelfareController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function disciplineIndex(): View
    {
        $activeYear = app()->bound('activeAcademicYear') ? app('activeAcademicYear') : AcademicYear::where('is_current', true)->first();
        $activeTerm = app()->bound('activeTerm') ? app('activeTerm') : Term::where('is_current', true)->first();

        return view('operations.welfare.discipline', [
            'records' => StudentDisciplinaryRecord::with(['student.currentClass', 'reporter'])->latest('incident_date')->paginate(20),
            'students' => Student::where('status', 'active')->orderBy('surname')->get(),
            'activeYear' => $activeYear,
            'activeTerm' => $activeTerm,
        ]);
    }

    public function storeDiscipline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
            'incident_date' => ['required', 'date'],
            'severity' => ['required', 'in:minor,moderate,major,critical'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string'],
            'sanction' => ['nullable', 'string', 'max:180'],
            'corrective_action' => ['nullable', 'string'],
            'parent_notified' => ['nullable', 'boolean'],
            'counseling_referred' => ['nullable', 'boolean'],
        ]);

        $record = StudentDisciplinaryRecord::create([
            ...$validated,
            'parent_notified' => $request->boolean('parent_notified'),
            'counseling_referred' => $request->boolean('counseling_referred'),
            'reported_by' => Auth::id(),
            'status' => 'open',
        ]);

        $this->audit->log('discipline', 'record_incident', "Recorded {$record->severity} disciplinary case for student #{$record->student_id}", $record);
        return back()->with('success', 'Disciplinary record saved.');
    }

    public function updateDiscipline(Request $request, StudentDisciplinaryRecord $record): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,investigating,resolved,closed'],
            'investigation_notes' => ['nullable', 'string'],
            'sanction' => ['nullable', 'string', 'max:180'],
        ]);

        $record->update([...$validated, 'reviewed_by' => Auth::id()]);
        $this->audit->log('discipline', 'update_incident', "Updated disciplinary record #{$record->id} -> {$record->status}", $record);
        return back()->with('success', 'Disciplinary case updated.');
    }

    public function medicalIndex(Request $request): View
    {
        $query = StudentMedicalRecord::with(['student.currentClass', 'recorder']);
        if ($studentId = $request->input('student_id')) {
            $query->where('student_id', $studentId);
        }

        return view('operations.welfare.medical', [
            'records' => $query->latest('visit_date')->paginate(20)->withQueryString(),
            'students' => Student::where('status', 'active')->orderBy('surname')->get(),
        ]);
    }

    public function storeMedical(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'record_type' => ['required', 'in:baseline_profile,clinic_visit,incident,medication,referral'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'allergies' => ['nullable', 'string'],
            'chronic_conditions' => ['nullable', 'string'],
            'visit_date' => ['required', 'date'],
            'symptoms' => ['nullable', 'string'],
            'diagnosis_notes' => ['nullable', 'string'],
            'medication_given' => ['nullable', 'string'],
            'referred_to' => ['nullable', 'string', 'max:150'],
        ]);

        $record = StudentMedicalRecord::create([
            ...$validated,
            'recorded_by' => Auth::id(),
        ]);

        $this->audit->log('medical', 'record_visit', "Recorded restricted medical entry ({$record->record_type}) for student #{$record->student_id}", $record);
        return back()->with('success', 'Restricted medical record saved.');
    }
}
