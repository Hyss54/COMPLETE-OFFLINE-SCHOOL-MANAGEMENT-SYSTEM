<?php

namespace App\Services\Academic;

use App\Models\Student;
use App\Models\StudentAdmission;
use App\Services\System\SettingService;

class NumberGeneratorService
{
    public function __construct(private readonly SettingService $settings) {}

    public function nextApplicationNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "APP-{$year}-";
        $latest = StudentAdmission::where('application_no', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('application_no');

        $seq = $latest ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1 : 1;
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function nextAdmissionNumber(): string
    {
        $year = now()->format('Y');
        $prefixCode = trim((string) $this->settings->get('admission_no_prefix', 'ADM'));
        $prefix = "{$prefixCode}-{$year}-";

        $latest = Student::withTrashed()
            ->where('admission_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('admission_number');

        $seq = $latest ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1 : 1;
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function nextPermanentStudentId(): string
    {
        $year = now()->format('Y');
        $prefixCode = trim((string) $this->settings->get('student_id_prefix', 'EIA-STU'));
        $prefix = "{$prefixCode}-{$year}-";

        $latest = Student::withTrashed()
            ->where('student_id_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('student_id_number');

        $seq = $latest ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1 : 1;
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
