<?php

use App\Http\Controllers\Academic\AcademicOperationsController;
use App\Http\Controllers\Academic\AcademicStructureController;
use App\Http\Controllers\Academic\AttendanceController;
use App\Http\Controllers\Academic\ExaminationController;
use App\Http\Controllers\Academic\PromotionController;
use App\Http\Controllers\Academic\TimetableController;
use App\Http\Controllers\AcademicContextController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admissions\AdmissionController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Communication\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\Operations\BoardingController;
use App\Http\Controllers\Operations\HrController;
use App\Http\Controllers\Operations\InventoryController;
use App\Http\Controllers\Operations\LibraryController;
use App\Http\Controllers\Operations\TransportController;
use App\Http\Controllers\Operations\WelfareController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Students\StudentController;
use Illuminate\Support\Facades\Route;

// Offline LAN health endpoint (returns light status when guest, detailed when authenticated)
Route::get('/api/health', HealthController::class)->name('api.health');

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:15,1')->name('login.submit');
});

Route::middleware(['auth', 'session.timeout', 'academic.context'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Forced password change after admin reset
    Route::get('/force-password-change', [LoginController::class, 'editForcedPassword'])->name('password.force.edit');
    Route::post('/force-password-change', [LoginController::class, 'updateForcedPassword'])->name('password.force.update');

    // Dashboard & Context Switcher
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');
    Route::post('/context/switch', [AcademicContextController::class, 'switch'])->name('context.switch');

    // Self profile & notifications
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/notifications/{id}/read', [ProfileController::class, 'markNotificationRead'])->name('notifications.read');

    // Administration: Users, Roles, Settings, Audit Logs
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.view')->name('users.index');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.create')->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.update')->name('users.update');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->middleware('permission:users.reset_password')->name('users.reset-password');
        Route::post('/users/{user}/unlock', [UserController::class, 'unlock'])
            ->middleware('permission:users.reset_password')->name('users.unlock');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')->name('users.destroy');
        Route::post('/users/{id}/restore', [UserController::class, 'restore'])
            ->middleware('permission:users.delete')->name('users.restore');

        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.view')->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.manage')->name('roles.store');
        Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])
            ->middleware('permission:roles.manage')->name('roles.permissions');

        Route::get('/settings', [SettingController::class, 'index'])
            ->middleware('permission:settings.view')->name('settings.index');
        Route::post('/settings/school', [SettingController::class, 'updateSchool'])
            ->middleware('permission:settings.update')->name('settings.school');
        Route::post('/settings/system', [SettingController::class, 'updateSystem'])
            ->middleware('permission:settings.update')->name('settings.system');
        Route::post('/settings/campuses', [SettingController::class, 'storeCampus'])
            ->middleware('permission:settings.update')->name('settings.campuses.store');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit.view')->name('audit.index');

        Route::get('/backups', [BackupController::class, 'index'])
            ->middleware('permission:backups.manage')->name('backups.index');
        Route::post('/backups', [BackupController::class, 'store'])
            ->middleware('permission:backups.manage')->name('backups.store');
        Route::post('/backups/schedule', [BackupController::class, 'updateSchedule'])
            ->middleware('permission:backups.manage')->name('backups.schedule');
        Route::post('/backups/{backup}/verify', [BackupController::class, 'verify'])
            ->middleware('permission:backups.manage')->name('backups.verify');
        Route::get('/backups/{backup}/download', [BackupController::class, 'download'])
            ->middleware('permission:backups.manage')->name('backups.download');
        Route::post('/backups/{backup}/restore', [BackupController::class, 'restore'])
            ->middleware('permission:backups.manage')->name('backups.restore');
    });

    // Academic Structure & Configuration
    Route::prefix('academic/structure')->name('academic.structure.')->group(function () {
        Route::get('/', [AcademicStructureController::class, 'index'])
            ->middleware('permission:academic_structure.view')->name('index');

        Route::middleware('permission:academic_structure.manage')->group(function () {
            Route::post('/years', [AcademicStructureController::class, 'storeAcademicYear'])->name('years.store');
            Route::post('/years/{academicYear}/activate', [AcademicStructureController::class, 'activateAcademicYear'])->name('years.activate');
            Route::post('/terms', [AcademicStructureController::class, 'storeTerm'])->name('terms.store');
            Route::post('/terms/{term}/activate', [AcademicStructureController::class, 'activateTerm'])->name('terms.activate');
            Route::post('/levels', [AcademicStructureController::class, 'storeLevel'])->name('levels.store');
            Route::post('/classes', [AcademicStructureController::class, 'storeClass'])->name('classes.store');
            Route::post('/streams', [AcademicStructureController::class, 'storeStream'])->name('streams.store');
            Route::post('/departments', [AcademicStructureController::class, 'storeDepartment'])->name('departments.store');
            Route::post('/programmes', [AcademicStructureController::class, 'storeProgramme'])->name('programmes.store');
            Route::put('/programmes/{programme}/subjects', [AcademicStructureController::class, 'syncProgrammeSubjects'])->name('programmes.subjects');
            Route::post('/subjects', [AcademicStructureController::class, 'storeSubject'])->name('subjects.store');
            Route::post('/calendars', [AcademicStructureController::class, 'storeCalendarEvent'])->name('calendars.store');
            Route::post('/classrooms', [AcademicStructureController::class, 'storeClassroom'])->name('classrooms.store');
            Route::post('/promotion-rules', [AcademicStructureController::class, 'storePromotionRule'])->name('promotion-rules.store');
            Route::post('/graduation-requirements', [AcademicStructureController::class, 'storeGraduationRequirement'])->name('graduation-requirements.store');
        });
    });

    // Phase 2: Admissions & Enrolment (Module B)
    Route::prefix('admissions')->name('admissions.')->group(function () {
        Route::get('/', [AdmissionController::class, 'index'])
            ->middleware('permission:admissions.view')->name('index');
        Route::get('/create', [AdmissionController::class, 'create'])
            ->middleware('permission:admissions.create')->name('create');
        Route::post('/', [AdmissionController::class, 'store'])
            ->middleware('permission:admissions.create')->name('store');
        Route::get('/{admission}', [AdmissionController::class, 'show'])
            ->middleware('permission:admissions.view')->name('show');
        Route::get('/{admission}/pdf', [AdmissionController::class, 'printFormPdf'])
            ->middleware('permission:admissions.view')->name('pdf');
        Route::post('/{admission}/assess', [AdmissionController::class, 'assess'])
            ->middleware('permission:admissions.view')->name('assess');
        Route::post('/{admission}/reject', [AdmissionController::class, 'reject'])
            ->middleware('permission:admissions.approve')->name('reject');
        Route::post('/{admission}/approve-enroll', [AdmissionController::class, 'approveAndEnroll'])
            ->middleware('permission:admissions.approve')->name('approve-enroll');
    });

    // Phase 2: Student Information Management & ID Cards (Module C)
    Route::get('/my-children', [StudentController::class, 'myChildren'])
        ->middleware('permission:students.view_own_children')->name('students.my-children');
    Route::get('/my-student-profile', [StudentController::class, 'myProfile'])
        ->middleware('permission:students.view_self')->name('students.my-profile');
    Route::get('/students/qr/{qrToken}', [StudentController::class, 'qrLookup'])
        ->middleware('permission:students.view')->name('students.qr-lookup');
    Route::get('/student-documents/{document}/download', [StudentController::class, 'downloadDocument'])
        ->name('students.documents.download');

    Route::prefix('students')->name('students.')->group(function () {
        Route::get('/', [StudentController::class, 'index'])
            ->middleware('permission:students.view')->name('index');
        Route::get('/create', [StudentController::class, 'create'])
            ->middleware('permission:students.manage')->name('create');
        Route::post('/', [StudentController::class, 'store'])
            ->middleware('permission:students.manage')->name('store');
        Route::get('/{student}', [StudentController::class, 'show'])->name('show');
        Route::get('/{student}/photo', [StudentController::class, 'photo'])->name('photo');
        Route::get('/{student}/id-card', [StudentController::class, 'idCard'])->name('id-card');
        Route::get('/{student}/id-card-pdf', [StudentController::class, 'idCardPdf'])->name('id-card-pdf');

        Route::middleware('permission:students.manage')->group(function () {
            Route::put('/{student}', [StudentController::class, 'update'])->name('update');
            Route::post('/{student}/guardians', [StudentController::class, 'attachGuardian'])->name('guardians.store');
            Route::post('/{student}/emergency-contacts', [StudentController::class, 'addEmergencyContact'])->name('emergency-contacts.store');
            Route::post('/{student}/documents', [StudentController::class, 'uploadDocument'])->name('documents.store');
            Route::post('/{student}/transfers', [StudentController::class, 'transfer'])->name('transfers.store');
            Route::post('/{student}/withdrawals', [StudentController::class, 'initiateWithdrawal'])->name('withdrawals.store');
            Route::post('/withdrawals/{withdrawal}/approve', [StudentController::class, 'approveWithdrawal'])->name('withdrawals.approve');
            Route::post('/{student}/awards', [StudentController::class, 'recordAward'])->name('awards.store');
        });
    });

    // Phase 3: Academic Operations, Timetables, Attendance, Examinations & Promotions
    Route::prefix('academics')->name('academics.')->group(function () {
        // Operations: Allocations, Lesson Plans, Schemes of Work, Assignments (Module D)
        Route::get('/operations', [AcademicOperationsController::class, 'index'])
            ->middleware('permission:academics.view')->name('operations.index');
        Route::post('/operations/class-subjects', [AcademicOperationsController::class, 'storeClassSubject'])
            ->middleware('permission:academics.manage')->name('operations.class-subjects.store');
        Route::post('/operations/class-teachers', [AcademicOperationsController::class, 'assignClassTeacher'])
            ->middleware('permission:academics.manage')->name('operations.class-teachers.store');
        Route::post('/operations/subject-teachers', [AcademicOperationsController::class, 'assignSubjectTeacher'])
            ->middleware('permission:academics.manage')->name('operations.subject-teachers.store');
        Route::post('/operations/lesson-plans', [AcademicOperationsController::class, 'storeLessonPlan'])
            ->middleware('permission:academics.teach,academics.manage')->name('operations.lesson-plans.store');
        Route::post('/operations/lesson-plans/{lessonPlan}/review', [AcademicOperationsController::class, 'reviewLessonPlan'])
            ->middleware('permission:academics.manage')->name('operations.lesson-plans.review');
        Route::post('/operations/schemes', [AcademicOperationsController::class, 'storeSchemeOfWork'])
            ->middleware('permission:academics.teach,academics.manage')->name('operations.schemes.store');
        Route::post('/operations/coverage/{coverage}', [AcademicOperationsController::class, 'updateSyllabusCoverage'])
            ->middleware('permission:academics.teach,academics.manage')->name('operations.coverage.update');
        Route::post('/operations/assignments', [AcademicOperationsController::class, 'storeAssignment'])
            ->middleware('permission:academics.teach,academics.manage')->name('operations.assignments.store');

        // Timetables (Module I)
        Route::get('/timetables', [TimetableController::class, 'index'])
            ->middleware('permission:academics.view')->name('timetables.index');
        Route::post('/timetables/entries', [TimetableController::class, 'storeEntry'])
            ->middleware('permission:academics.manage')->name('timetables.entries.store');
        Route::delete('/timetables/entries/{entry}', [TimetableController::class, 'destroyEntry'])
            ->middleware('permission:academics.manage')->name('timetables.entries.destroy');

        // Attendance (Module E)
        Route::get('/attendance', [AttendanceController::class, 'index'])
            ->middleware('permission:attendance.view')->name('attendance.index');
        Route::post('/attendance/mark', [AttendanceController::class, 'mark'])
            ->middleware('permission:attendance.mark,attendance.correct')->name('attendance.mark');
        Route::post('/attendance/{record}/correct', [AttendanceController::class, 'correct'])
            ->middleware('permission:attendance.correct')->name('attendance.correct');
        Route::get('/attendance/staff', [AttendanceController::class, 'staffIndex'])
            ->middleware('permission:hr.view,academics.manage')->name('attendance.staff');
        Route::post('/attendance/staff', [AttendanceController::class, 'staffMark'])
            ->middleware('permission:hr.manage,academics.manage')->name('attendance.staff.mark');

        // Examinations, Report Cards & Transcripts (Module F)
        Route::get('/my-results', [ExaminationController::class, 'myResults'])
            ->middleware('permission:students.view_own_children,students.view_self')->name('exams.my-results');
        Route::get('/exams', [ExaminationController::class, 'index'])
            ->middleware('permission:exams.view')->name('exams.index');
        Route::post('/exams', [ExaminationController::class, 'store'])
            ->middleware('permission:exams.manage')->name('exams.store');
        Route::get('/exams/{examination}', [ExaminationController::class, 'show'])
            ->middleware('permission:exams.view')->name('exams.show');
        Route::post('/exams/{examination}/subjects', [ExaminationController::class, 'addExamSubject'])
            ->middleware('permission:exams.manage')->name('exams.subjects.store');
        Route::get('/exam-subjects/{examSubject}/marks', [ExaminationController::class, 'marksEntry'])
            ->middleware('permission:exams.enter_marks,exams.manage')->name('exams.marks');
        Route::post('/exam-subjects/{examSubject}/marks', [ExaminationController::class, 'saveMarks'])
            ->middleware('permission:exams.enter_marks,exams.manage')->name('exams.marks.save');
        Route::post('/exam-subjects/{examSubject}/verify', [ExaminationController::class, 'verifySubject'])
            ->middleware('permission:exams.manage')->name('exams.subjects.verify');
        Route::post('/exams/{examination}/approve', [ExaminationController::class, 'approve'])
            ->middleware('permission:exams.manage,exams.approve')->name('exams.approve');
        Route::post('/exams/{examination}/publish', [ExaminationController::class, 'publish'])
            ->middleware('permission:exams.approve')->name('exams.publish');
        Route::get('/exams/{examination}/broadsheet', [ExaminationController::class, 'broadsheet'])
            ->middleware('permission:exams.view')->name('exams.broadsheet');
        Route::get('/report-cards/{reportCard}', [ExaminationController::class, 'reportCard'])
            ->name('exams.report-card');
        Route::get('/report-cards/{reportCard}/pdf', [ExaminationController::class, 'reportCardPdf'])
            ->name('exams.report-card.pdf');
        Route::post('/report-cards/{reportCard}/comments', [ExaminationController::class, 'saveComment'])
            ->middleware('permission:exams.manage,exams.enter_marks,academics.teach')->name('exams.report-card.comment');
        Route::get('/students/{student}/transcript', [ExaminationController::class, 'transcript'])
            ->middleware('permission:exams.view')->name('exams.transcript');

        // Promotions & Student Progression (Module G)
        Route::get('/promotions', [PromotionController::class, 'index'])
            ->middleware('permission:exams.manage,students.manage')->name('promotions.index');
        Route::post('/promotions/execute', [PromotionController::class, 'execute'])
            ->middleware('permission:exams.approve,students.manage')->name('promotions.execute');
    });

    // Phase 4: Finance & Account Management (Module H)
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/my-fees', [FinanceController::class, 'myFees'])
            ->middleware('permission:students.view_own_children,students.view_self')->name('my-fees');

        Route::get('/', [FinanceController::class, 'index'])
            ->middleware('permission:finance.view')->name('index');
        Route::get('/structures', [FinanceController::class, 'structures'])
            ->middleware('permission:finance.view')->name('structures');
        Route::post('/categories', [FinanceController::class, 'storeCategory'])
            ->middleware('permission:finance.collect')->name('categories.store');
        Route::post('/structures', [FinanceController::class, 'storeStructure'])
            ->middleware('permission:finance.collect')->name('structures.store');
        Route::post('/invoices/generate', [FinanceController::class, 'generateInvoices'])
            ->middleware('permission:finance.collect')->name('invoices.generate');

        Route::get('/invoices/{invoice}', [FinanceController::class, 'showInvoice'])->name('invoices.show');
        Route::post('/invoices/{invoice}/pay', [FinanceController::class, 'recordPayment'])
            ->middleware('permission:finance.collect')->name('invoices.pay');
        Route::get('/receipts/{receipt}', [FinanceController::class, 'receipt'])->name('receipt');
        Route::get('/receipts/{receipt}/pdf', [FinanceController::class, 'receiptPdf'])->name('receipt.pdf');
        Route::get('/students/{student}/statement', [FinanceController::class, 'studentStatement'])->name('statement');
        Route::get('/students/{student}/statement/pdf', [FinanceController::class, 'studentStatementPdf'])->name('statement.pdf');

        Route::get('/discounts', [FinanceController::class, 'discounts'])
            ->middleware('permission:finance.view')->name('discounts');
        Route::post('/scholarships', [FinanceController::class, 'storeScholarship'])
            ->middleware('permission:finance.collect,finance.approve_adjustments')->name('scholarships.store');
        Route::post('/discounts', [FinanceController::class, 'storeDiscount'])
            ->middleware('permission:finance.collect,finance.approve_adjustments')->name('discounts.store');

        Route::get('/adjustments', [FinanceController::class, 'adjustments'])
            ->middleware('permission:finance.view')->name('adjustments');
        Route::post('/adjustments', [FinanceController::class, 'requestAdjustment'])
            ->middleware('permission:finance.collect,finance.approve_adjustments')->name('adjustments.store');
        Route::post('/adjustments/{adjustment}/act', [FinanceController::class, 'actOnAdjustment'])
            ->middleware('permission:finance.approve_adjustments')->name('adjustments.act');

        Route::get('/expenses', [FinanceController::class, 'expenses'])
            ->middleware('permission:finance.view')->name('expenses');
        Route::post('/expenses', [FinanceController::class, 'storeExpense'])
            ->middleware('permission:finance.expenses')->name('expenses.store');
        Route::post('/expenses/{expense}/process', [FinanceController::class, 'processExpense'])
            ->middleware('permission:finance.expenses,finance.approve_adjustments')->name('expenses.process');
        Route::post('/suppliers', [FinanceController::class, 'storeSupplier'])
            ->middleware('permission:finance.expenses,inventory.manage')->name('suppliers.store');

        Route::get('/reports', [FinanceController::class, 'reports'])
            ->middleware('permission:finance.view')->name('reports');
    });

    // Phase 5: Institutional Operations (HR, Library, Inventory, Transport, Boarding, Discipline, Medical)
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/', [HrController::class, 'index'])->middleware('permission:hr.view')->name('index');
        Route::post('/staff', [HrController::class, 'storeStaff'])->middleware('permission:hr.manage')->name('staff.store');
        Route::get('/staff/{staff}', [HrController::class, 'show'])->middleware('permission:hr.view')->name('show');
        Route::post('/staff/{staff}/qualifications', [HrController::class, 'addQualification'])->middleware('permission:hr.manage')->name('qualifications.store');
        Route::post('/staff/{staff}/documents', [HrController::class, 'uploadDocument'])->middleware('permission:hr.manage')->name('documents.store');
        Route::get('/documents/{document}', [HrController::class, 'downloadDocument'])->middleware('permission:hr.view')->name('documents.download');
        Route::post('/leave', [HrController::class, 'applyLeave'])->middleware('permission:hr.view')->name('leave.apply');
        Route::post('/leave/{leave}/act', [HrController::class, 'actOnLeave'])->middleware('permission:hr.manage')->name('leave.act');
        Route::post('/staff/{staff}/appraisals', [HrController::class, 'storeAppraisal'])->middleware('permission:hr.manage')->name('appraisals.store');
        Route::post('/payroll', [HrController::class, 'storePayroll'])->middleware('permission:hr.payroll')->name('payroll.store');
    });

    Route::prefix('library')->name('library.')->group(function () {
        Route::get('/my-borrowings', [LibraryController::class, 'myBorrowings'])
            ->middleware('permission:students.view_self')->name('my-borrowings');
        Route::get('/', [LibraryController::class, 'index'])->middleware('permission:library.view')->name('index');
        Route::post('/books', [LibraryController::class, 'storeBook'])->middleware('permission:library.manage')->name('books.store');
        Route::post('/checkout', [LibraryController::class, 'checkout'])->middleware('permission:library.manage')->name('checkout');
        Route::post('/borrowings/{borrowing}/return', [LibraryController::class, 'returnBook'])->middleware('permission:library.manage')->name('return');
        Route::post('/fines/{fine}/pay', [LibraryController::class, 'payFine'])->middleware('permission:library.manage')->name('fines.pay');
    });

    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->middleware('permission:inventory.view')->name('index');
        Route::post('/items', [InventoryController::class, 'storeItem'])->middleware('permission:inventory.manage')->name('items.store');
        Route::post('/receive', [InventoryController::class, 'receiveStock'])->middleware('permission:inventory.manage')->name('receive');
        Route::post('/issue', [InventoryController::class, 'issueStock'])->middleware('permission:inventory.manage')->name('issue');
        Route::post('/assets', [InventoryController::class, 'storeAsset'])->middleware('permission:inventory.manage')->name('assets.store');
        Route::post('/purchase-orders', [InventoryController::class, 'storePurchaseOrder'])->middleware('permission:inventory.manage')->name('po.store');
    });

    Route::prefix('transport')->name('transport.')->group(function () {
        Route::get('/', [TransportController::class, 'index'])->middleware('permission:transport.view')->name('index');
        Route::post('/vehicles', [TransportController::class, 'storeVehicle'])->middleware('permission:transport.manage')->name('vehicles.store');
        Route::post('/drivers', [TransportController::class, 'storeDriver'])->middleware('permission:transport.manage')->name('drivers.store');
        Route::post('/routes', [TransportController::class, 'storeRoute'])->middleware('permission:transport.manage')->name('routes.store');
        Route::post('/stops', [TransportController::class, 'storeStop'])->middleware('permission:transport.manage')->name('stops.store');
        Route::post('/assign', [TransportController::class, 'assignStudent'])->middleware('permission:transport.manage')->name('assign');
        Route::post('/maintenance', [TransportController::class, 'storeMaintenance'])->middleware('permission:transport.manage')->name('maintenance.store');
        Route::post('/fuel', [TransportController::class, 'storeFuel'])->middleware('permission:transport.manage')->name('fuel.store');
    });

    Route::prefix('boarding')->name('boarding.')->group(function () {
        Route::get('/', [BoardingController::class, 'index'])->middleware('permission:boarding.view')->name('index');
        Route::post('/dormitories', [BoardingController::class, 'storeDormitory'])->middleware('permission:boarding.manage')->name('dormitories.store');
        Route::post('/rooms', [BoardingController::class, 'storeRoom'])->middleware('permission:boarding.manage')->name('rooms.store');
        Route::post('/allocate', [BoardingController::class, 'allocateBed'])->middleware('permission:boarding.manage')->name('allocate');
        Route::post('/allocations/{allocation}/checkout', [BoardingController::class, 'checkoutBed'])->middleware('permission:boarding.manage')->name('checkout');
        Route::post('/roll-call', [BoardingController::class, 'recordRollCall'])->middleware('permission:boarding.manage')->name('roll-call');
    });

    Route::prefix('welfare')->name('welfare.')->group(function () {
        Route::get('/discipline', [WelfareController::class, 'disciplineIndex'])->middleware('permission:discipline.view')->name('discipline.index');
        Route::post('/discipline', [WelfareController::class, 'storeDiscipline'])->middleware('permission:discipline.manage')->name('discipline.store');
        Route::post('/discipline/{record}/update', [WelfareController::class, 'updateDiscipline'])->middleware('permission:discipline.manage')->name('discipline.update');

        Route::get('/medical', [WelfareController::class, 'medicalIndex'])->middleware('permission:medical.view')->name('medical.index');
        Route::post('/medical', [WelfareController::class, 'storeMedical'])->middleware('permission:medical.manage')->name('medical.store');
    });

    // Phase 6: Offline Communication & Unified Reporting Hub
    Route::prefix('communications')->name('communications.')->middleware('permission:communications.view')->group(function () {
        Route::get('/', [CommunicationController::class, 'index'])->name('index');
        Route::post('/announcements', [CommunicationController::class, 'storeAnnouncement'])
            ->middleware('permission:communications.manage')->name('announcements.store');
        Route::post('/messages', [CommunicationController::class, 'sendMessage'])->name('messages.send');
        Route::post('/messages/{recipient}/read', [CommunicationController::class, 'markMessageRead'])->name('messages.read');
        Route::post('/events', [CommunicationController::class, 'storeEvent'])
            ->middleware('permission:communications.manage')->name('events.store');
    });

    Route::prefix('reports')->name('reports.')->middleware('permission:reports.view')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/students', [ReportController::class, 'exportStudents'])->name('students');
        Route::get('/staff', [ReportController::class, 'exportStaff'])->name('staff');
        Route::get('/inventory', [ReportController::class, 'exportInventory'])->name('inventory');
        Route::get('/discipline', [ReportController::class, 'exportDiscipline'])->name('discipline');
        Route::get('/finance-summary', [ReportController::class, 'exportFinanceSummary'])->name('finance');
    });
});
