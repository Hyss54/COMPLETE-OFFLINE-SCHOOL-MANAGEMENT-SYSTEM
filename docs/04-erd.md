# Complete Offline School Management System — Entity Relationship Diagrams (ERD)

The complete database is organized into four interconnected domain ERDs for clarity.

---

## 1. Security, RBAC & School Structure ERD

```mermaid
erDiagram
    USERS ||--o{ USER_ROLES : "assigned"
    ROLES ||--o{ USER_ROLES : "granted_to"
    ROLES ||--o{ ROLE_PERMISSIONS : "has"
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : "assigned_to"
    USERS ||--o{ USER_DEPARTMENTS : "belongs_to"
    DEPARTMENTS ||--o{ USER_DEPARTMENTS : "contains"
    USERS ||--o{ LOGIN_LOGS : "records"
    USERS ||--o{ AUDIT_LOGS : "triggers"
    USERS ||--o{ NOTIFICATION_LOGS : "receives"

    SCHOOLS ||--o{ CAMPUSES : "operates"
    ACADEMIC_YEARS ||--o{ TERMS : "contains"
    ACADEMIC_YEARS ||--o{ SCHOOL_CALENDARS : "schedules"
    TERMS ||--o{ SCHOOL_CALENDARS : "includes"
    EDUCATIONAL_LEVELS ||--o{ CLASSES : "organizes"
    EDUCATIONAL_LEVELS ||--o{ PROGRAMMES : "offers"
    CLASSES ||--o{ CLASS_STREAMS : "divides_into"
    CAMPUSES ||--o{ CLASS_STREAMS : "hosts"
    PROGRAMMES ||--o{ CLASS_STREAMS : "tracks"
    CAMPUSES ||--o{ CLASSROOMS : "contains"
```

---

## 2. Student Lifecycle, Admissions, Welfare & Academics ERD

```mermaid
erDiagram
    STUDENTS ||--o{ STUDENT_GUARDIANS : "linked"
    GUARDIANS ||--o{ STUDENT_GUARDIANS : "cares_for"
    STUDENT_ADMISSIONS ||--o| STUDENTS : "converts_to"
    STUDENTS ||--o{ STUDENT_DOCUMENTS : "stores"
    STUDENTS ||--o{ STUDENT_ENROLMENTS : "enrols"
    ACADEMIC_YEARS ||--o{ STUDENT_ENROLMENTS : "year"
    CLASSES ||--o{ STUDENT_ENROLMENTS : "placed_in"
    STUDENTS ||--o{ STUDENT_CLASS_HISTORY : "tracks"
    STUDENTS ||--o{ STUDENT_TRANSFERS : "requests"
    STUDENTS ||--o{ STUDENT_WITHDRAWALS : "initiates"
    STUDENTS ||--o{ STUDENT_AWARDS : "earns"
    STUDENTS ||--o{ STUDENT_EMERGENCY_CONTACTS : "lists"
    STUDENTS ||--o{ STUDENT_MEDICAL_RECORDS : "restricted_health"
    STUDENTS ||--o{ STUDENT_DISCIPLINARY_RECORDS : "conduct"

    SUBJECT_CATEGORIES ||--o{ SUBJECTS : "groups"
    DEPARTMENTS ||--o{ SUBJECTS : "owns"
    CLASSES ||--o{ CLASS_SUBJECTS : "takes"
    SUBJECTS ||--o{ CLASS_SUBJECTS : "taught_in"
    STAFF ||--o{ TEACHER_SUBJECT_ASSIGNMENTS : "teaches"
    STAFF ||--o{ CLASS_TEACHER_ASSIGNMENTS : "supervises"
    TIMETABLES ||--o{ TIMETABLE_ENTRIES : "schedules"
    PERIODS ||--o{ TIMETABLE_ENTRIES : "slot"
    CLASSROOMS ||--o{ TIMETABLE_ENTRIES : "venue"
    ATTENDANCE_SESSIONS ||--o{ STUDENT_ATTENDANCE : "records"
    STUDENT_ATTENDANCE ||--o{ ATTENDANCE_CORRECTIONS : "audits"
```

---

## 3. Examinations, Grading, Report Cards & Promotions ERD

```mermaid
erDiagram
    EDUCATIONAL_LEVELS ||--o{ ASSESSMENT_SCHEMES : "uses"
    EDUCATIONAL_LEVELS ||--o{ GRADING_SCALES : "applies"
    GRADING_SCALES ||--o{ GRADING_SCALE_DETAILS : "defines"
    ACADEMIC_YEARS ||--o{ EXAMINATIONS : "runs"
    TERMS ||--o{ EXAMINATIONS : "held_in"
    ASSESSMENT_SCHEMES ||--o{ EXAMINATIONS : "weights"
    GRADING_SCALES ||--o{ EXAMINATIONS : "grades"
    EXAMINATIONS ||--o{ EXAMINATION_SUBJECTS : "includes"
    EXAMINATIONS ||--o{ STUDENT_MARKS : "captures"
    EXAMINATION_SUBJECTS ||--o{ STUDENT_MARKS : "scores"
    STUDENTS ||--o{ STUDENT_MARKS : "obtains"
    EXAMINATIONS ||--o{ RESULT_APPROVALS : "workflows"
    EXAMINATIONS ||--o{ REPORT_CARDS : "generates"
    STUDENTS ||--o{ REPORT_CARDS : "receives"
    REPORT_CARDS ||--o{ REPORT_CARD_COMMENTS : "annotated"
    STUDENTS ||--o{ STUDENT_PROMOTIONS : "progresses"
    STUDENTS ||--o{ ACADEMIC_TRANSCRIPTS : "compiles"
```

---

## 4. Finance, HR, Operations & System Backups ERD

```mermaid
erDiagram
    FEE_CATEGORIES ||--o{ FEE_STRUCTURES : "priced_in"
    ACADEMIC_YEARS ||--o{ FEE_STRUCTURES : "effective"
    STUDENTS ||--o{ STUDENT_INVOICES : "billed"
    STUDENT_INVOICES ||--o{ INVOICE_ITEMS : "itemizes"
    FEE_CATEGORIES ||--o{ INVOICE_ITEMS : "categorizes"
    STUDENT_INVOICES ||--o{ STUDENT_PAYMENTS : "settled_by"
    PAYMENT_METHODS ||--o{ STUDENT_PAYMENTS : "via"
    STUDENT_PAYMENTS ||--|| PAYMENT_RECEIPTS : "issues"
    STUDENT_INVOICES ||--o{ FINANCIAL_ADJUSTMENTS : "adjusted_by"
    EXPENSE_CATEGORIES ||--o{ EXPENSES : "classifies"
    SUPPLIERS ||--o{ EXPENSES : "paid_to"
    PAYMENT_METHODS ||--o{ CASHBOOK_ENTRIES : "logged_in"

    STAFF_POSITIONS ||--o{ STAFF : "holds"
    STAFF ||--o{ STAFF_QUALIFICATIONS : "earns"
    STAFF ||--o{ LEAVE_APPLICATIONS : "submits"
    LEAVE_TYPES ||--o{ LEAVE_APPLICATIONS : "typed_as"
    STAFF ||--o{ PAYROLL_RECORDS : "paid_via"

    LIBRARY_CATEGORIES ||--o{ LIBRARY_BOOKS : "categorizes"
    LIBRARY_BOOKS ||--o{ BOOK_COPIES : "stocks"
    BOOK_COPIES ||--o{ BOOK_BORROWINGS : "loaned"
    BOOK_BORROWINGS ||--o| BOOK_RETURNS : "closed_by"
    BOOK_BORROWINGS ||--o{ LIBRARY_FINES : "assessed"

    INVENTORY_CATEGORIES ||--o{ INVENTORY_ITEMS : "groups"
    INVENTORY_ITEMS ||--o{ INVENTORY_TRANSACTIONS : "moves"
    SUPPLIERS ||--o{ PURCHASE_ORDERS : "fulfills"
    VEHICLES ||--o{ TRANSPORT_ROUTES : "assigned"
    TRANSPORT_ROUTES ||--o{ ROUTE_STOPS : "stops_at"
    DORMITORIES ||--o{ DORMITORY_ROOMS : "contains"
    DORMITORY_ROOMS ||--o{ DORMITORY_BEDS : "holds"
    DORMITORY_BEDS ||--o{ BOARDING_ALLOCATIONS : "assigned_to"
    BACKUP_LOGS ||--o{ RESTORE_LOGS : "restored_from"
```
