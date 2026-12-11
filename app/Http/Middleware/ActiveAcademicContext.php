<?php

namespace App\Http\Middleware;

use App\Models\AcademicYear;
use App\Models\Term;
use App\Services\System\SettingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ActiveAcademicContext
{
    public function __construct(private readonly SettingService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $years = AcademicYear::with('terms')->orderByDesc('start_date')->get();

        $selectedYearId = $request->session()->get('active_academic_year_id');
        $activeYear = $years->firstWhere('id', $selectedYearId)
            ?? $years->firstWhere('is_current', true)
            ?? $years->first();

        $terms = $activeYear ? $activeYear->terms : collect();
        $selectedTermId = $request->session()->get('active_term_id');
        $activeTerm = $terms->firstWhere('id', $selectedTermId)
            ?? $terms->firstWhere('is_current', true)
            ?? $terms->first();

        if ($activeYear) {
            $request->session()->put('active_academic_year_id', $activeYear->id);
        }
        if ($activeTerm) {
            $request->session()->put('active_term_id', $activeTerm->id);
        }

        $school = $this->settings->school();

        app()->instance('activeAcademicYear', $activeYear);
        app()->instance('activeTerm', $activeTerm);

        View::share([
            'smsSchool' => $school,
            'smsSettings' => $this->settings->allMap(),
            'smsYears' => $years,
            'smsTerms' => $terms,
            'activeAcademicYear' => $activeYear,
            'activeTerm' => $activeTerm,
            'smsUnreadNotifications' => $request->user()
                ? $request->user()->notificationLogs()->where('is_read', false)->count()
                : 0,
        ]);

        return $next($request);
    }
}
