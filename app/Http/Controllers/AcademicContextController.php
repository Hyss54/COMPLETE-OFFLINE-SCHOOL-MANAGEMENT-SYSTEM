<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AcademicContextController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_id' => ['nullable', 'integer', 'exists:terms,id'],
        ]);

        $year = AcademicYear::findOrFail($validated['academic_year_id']);
        $request->session()->put('active_academic_year_id', $year->id);

        $term = null;
        if (! empty($validated['term_id'])) {
            $term = Term::where('academic_year_id', $year->id)->find($validated['term_id']);
        }
        $term = $term ?? $year->terms()->where('is_current', true)->first() ?? $year->terms()->first();

        if ($term) {
            $request->session()->put('active_term_id', $term->id);
        } else {
            $request->session()->forget('active_term_id');
        }

        return back()->with('success', "Switched context to {$year->name}" . ($term ? " — {$term->name}." : '.'));
    }
}
