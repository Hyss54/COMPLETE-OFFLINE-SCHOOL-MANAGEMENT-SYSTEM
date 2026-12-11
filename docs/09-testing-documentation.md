# Testing & Quality Assurance Documentation

## 1. Test Environment
- **Database**: Dedicated MariaDB test schema (`school_sms_test`) configured in [phpunit.xml](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/phpunit.xml). SQLite is never used.
- **Test Framework**: PHPUnit 11 via `php artisan test`.

## 2. Test Coverage Matrix

| Suite | Scope Verified |
|---|---|
| [Phase1FoundationTest.php](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/tests/Feature/Phase1FoundationTest.php) | `/api/health` MariaDB check, strict CSP headers, zero-CDN local assets, 17 seeded roles & KG1–SHS3 structure, brute-force lockout & admin unlock/reset, backend RBAC 403 enforcement, idle session timeout, custom educational level/class/settings creation. |
| [Phase2StudentAdministrationTest.php](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/tests/Feature/Phase2StudentAdministrationTest.php) | Full admission → permanent Student ID (`EIA-STU-...`) workflow, duplicate enrollment guard, Admission PDF, ID Card PDF & QR lookup, class transfer history preservation, dual-clearance withdrawal lock, strict parent/student record scoping. |
| [Phase3AcademicManagementTest.php](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/tests/Feature/Phase3AcademicManagementTest.php) | Timetable teacher/classroom/break conflict rejection, daily attendance & audited corrections, teacher-scoped marks entry, exam approval lock, broadsheet CSV, report card PDF, academic transcript, non-destructive promotion. |
| [Phase4FinancialManagementTest.php](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/tests/Feature/Phase4FinancialManagementTest.php) | Fee structures, scholarship discounts, idempotent bulk invoicing, partial payment & UUID `idempotency_key` duplicate rejection, receipt/statement PDFs, Bursar-only adjustment/reversal approval, expense voucher workflow, teacher finance isolation & parent scoping. |
| [Phase5OperationsTest.php](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/tests/Feature/Phase5OperationsTest.php) | HR staff registration/leave/restricted payroll, library copy lock & overdue fines, inventory negative-stock guard, boarding bed lock & module toggle, strict School Nurse medical isolation (403 for teachers/accountants/registrars/librarians). |
| [Phase6ManagementReportingBackupsTest.php](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/tests/Feature/Phase6ManagementReportingBackupsTest.php) | All 17 role dashboards rendering 200 OK, targeted offline announcements & internal messages, unified Report Hub PDF/CSV exports & permission guards, ZIP backup creation, SHA-256 verification, wrong-password restore rejection, CLI `sms:backup`. |
| [Phase7DeploymentAcceptanceTest.php](file:///c:/Users/Lenovo%20Thinkpad/Desktop/COMPLETE-OFFLINE-SCHOOL-MANAGEMENT-SYSTEM/tests/Feature/Phase7DeploymentAcceptanceTest.php) | End-to-end MariaDB backup-and-restore data recovery roundtrip, local asset bundle file existence check, and zero-external-URL view verification. |

## 3. Running the Full Verification Suite
```bash
php artisan migrate:fresh --seed --force
php artisan test
```
