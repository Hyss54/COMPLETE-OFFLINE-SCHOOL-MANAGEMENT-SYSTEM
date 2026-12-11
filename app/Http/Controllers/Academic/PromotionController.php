<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Services\Academic\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(private readonly PromotionService $promotions) {}

    public function index(Request $request): View
    {
        $years = AcademicYear::orderByDesc('start_date')->get();
        $classes = SchoolClass::with('nextClass')->where('is_active', true)->orderBy('sequence_order')->get();

        $fromYearId = (int) ($request->input('from_year_id') ?: ($years->firstWhere('is_current', true)?->id ?? $years->first()?->id));
        $fromClassId = (int) ($request->input('from_class_id') ?: $classes->first()?->id);
        $fromClass = $classes->firstWhere('id', $fromClassId);

        $recommendations = ($fromClass && $fromYearId)
            ? $this->promotions->recommendationsForClass($fromClass, $fromYearId)
            : collect();

        return view('academics.promotions.index', compact(
            'years', 'classes', 'fromYearId', 'fromClassId', 'fromClass', 'recommendations'
        ));
    }

    public function execute(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_class_id' => ['required', 'integer', 'exists:classes,id'],
            'from_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'to_year_id' => ['required', 'integer', 'exists:academic_years,id', 'different:from_year_id'],
            'decisions' => ['required', 'array'],
            'decisions.*' => ['required', 'in:promoted,repeated,probation,graduated,withdrawn'],
            'remarks' => ['nullable', 'array'],
        ]);

        $fromClass = SchoolClass::findOrFail($validated['from_class_id']);
        $fromYear = AcademicYear::findOrFail($validated['from_year_id']);
        $toYear = AcademicYear::findOrFail($validated['to_year_id']);

        $count = $this->promotions->executePromotions(
            $fromClass,
            $fromYear,
            $toYear,
            $validated['decisions'],
            $validated['remarks'] ?? []
        );

        return back()->with('success', "Processed progression for {$count} student(s). All historical academic records preserved.");
    }
}
