<?php

namespace App\Services\Operations;

use App\Models\LeaveApplication;
use App\Models\PayrollRecord;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\Security\AuditService;
use App\Services\System\SettingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HrService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly SettingService $settings,
    ) {}

    public function registerStaff(array $data): Staff
    {
        return DB::transaction(function () use ($data) {
            $prefixCode = trim((string) $this->settings->get('staff_id_prefix', 'EIA-STF'));
            $year = now()->format('Y');
            $prefix = "{$prefixCode}-{$year}-";
            $latest = Staff::withTrashed()->where('staff_id_number', 'like', "{$prefix}%")->orderByDesc('id')->value('staff_id_number');
            $seq = $latest ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1 : 1;
            $staffIdNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $userId = null;
            if (! empty($data['create_user_account']) && ! empty($data['role_id'])) {
                $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['first_name'] . '.' . $data['surname']));
                $username = substr($base ?: 'staff', 0, 40);
                $i = 1;
                while (User::withTrashed()->where('username', $username)->exists()) {
                    $username = substr($base, 0, 35) . $i;
                    $i++;
                }

                $user = User::create([
                    'username' => $username,
                    'full_name' => trim($data['first_name'] . ' ' . $data['surname']),
                    'email' => $data['email'] ?? null,
                    'phone' => $data['phone'],
                    'password' => $data['initial_password'] ?? 'Staff@2026!',
                    'is_active' => true,
                    'must_change_password' => true,
                    'created_by' => Auth::id(),
                ]);
                $role = Role::findOrFail($data['role_id']);
                $user->roles()->attach($role->id, ['is_primary' => true, 'assigned_by' => Auth::id()]);
                $userId = $user->id;
            }

            $staff = Staff::create([
                'user_id' => $userId,
                'staff_id_number' => $staffIdNo,
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'surname' => $data['surname'],
                'gender' => $data['gender'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'residential_address' => $data['residential_address'],
                'department_id' => $data['department_id'] ?? null,
                'staff_position_id' => $data['staff_position_id'],
                'staff_category' => $data['staff_category'],
                'employment_date' => $data['employment_date'],
                'employment_status' => 'active',
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $this->audit->log('hr', 'register_staff', "Registered staff {$staff->staff_id_number} ({$staff->full_name})", $staff);
            return $staff;
        });
    }

    public function actOnLeave(LeaveApplication $leave, string $status, ?string $notes = null): LeaveApplication
    {
        $leave->update([
            'status' => $status,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'review_notes' => $notes,
        ]);

        if ($status === 'approved') {
            $leave->staff->update(['employment_status' => 'on_leave']);
        }

        $this->audit->log('hr', "leave_{$status}", "Leave application #{$leave->id} {$status}", $leave);
        return $leave;
    }

    public function recordPayroll(array $data): PayrollRecord
    {
        $net = round((float) $data['basic_salary'] + (float) ($data['allowances'] ?? 0) - (float) ($data['deductions'] ?? 0), 2);

        $record = PayrollRecord::updateOrCreate(
            [
                'staff_id' => $data['staff_id'],
                'pay_month' => $data['pay_month'],
                'pay_year' => $data['pay_year'],
            ],
            [
                'basic_salary' => $data['basic_salary'],
                'allowances' => $data['allowances'] ?? 0,
                'deductions' => $data['deductions'] ?? 0,
                'net_salary' => max(0.0, $net),
                'status' => $data['status'] ?? 'approved',
                'approved_by' => Auth::id(),
            ]
        );

        $this->audit->log('hr', 'record_payroll', "Recorded payroll for staff #{$data['staff_id']} ({$data['pay_month']}/{$data['pay_year']})", $record);
        return $record;
    }
}
