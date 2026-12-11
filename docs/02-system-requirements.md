# Complete Offline School Management System — System Requirements Document (SRD)

## 1. Purpose & Scope
This document defines the functional, non-functional, operational, and security requirements for the Complete Offline School Management System serving Kindergarten through Senior High School (K–SHS).

---

## 2. Stakeholder Roles (17 RBAC Roles)

| # | Role Slug | Display Name | Primary Scope |
|---|-----------|--------------|---------------|
| 1 | `super_admin` | Super Administrator | Full system control, RBAC, settings, backups/restores, audit logs |
| 2 | `headmaster` | Headmaster / Headmistress | Institutional overview, approvals, financial & academic summaries, staff/discipline oversight |
| 3 | `asst_head_academic` | Assistant Headmaster (Academics) | Academic operations, teacher monitoring, lesson plans, result reviews & approvals |
| 4 | `asst_head_admin` | Assistant Headmaster (Administration) | Administrative ops, staff records, student conduct, discipline, facilities |
| 5 | `accountant` | Accountant / Account Office | Billing, fee structures, fee collection, receipts, scholarships, expenses, cashbook |
| 6 | `admissions_officer` | Admissions Officer | Applications, entrance assessment, admission approvals, placement, enrolment |
| 7 | `registrar` | Registrar | Biodata, transfers, class placement, promotions, withdrawals, graduations, documents |
| 8 | `class_teacher` | Class Teacher | Assigned class dashboard, daily attendance, behaviour, SBA, parent comm logs |
| 9 | `subject_teacher` | Subject Teacher | Assigned subjects/classes, lesson plans, assignments, CA/exam marks entry |
| 10 | `exam_officer` | Examination Officer | Exam schedules, schemes, grading scales, verification, broadsheets, report cards, BECE/WASSCE |
| 11 | `librarian` | Librarian | Book catalog, copies, circulation, borrowing/returns, overdue & fines |
| 12 | `school_nurse` | School Nurse | Restricted student medical profiles, allergies, clinic visits, medications |
| 13 | `storekeeper` | Storekeeper | Assets, consumables, stock receipts/issues, suppliers, reorder alerts |
| 14 | `hr_officer` | Human Resource Officer | Staff registration, qualifications, attendance, leave applications, appraisals |
| 15 | `parent` | Parent / Guardian | Assigned children's attendance, results, fee statements, payment history, notices |
| 16 | `student` | Student | Personal profile, timetable, attendance, published results, assignments, library history |
| 17 | `bursar` | Bursar / Finance Supervisor | Verify financial transactions, daily collection summaries, approve financial adjustments |

---

## 3. Functional Requirements by Module

### Module A: Dashboards & Analytics
- Role-specific landing dashboards displaying only authorized metrics and quick actions.
- Executive KPIs: total/gender enrollment, breakdown by educational level, new admissions, withdrawals, teaching vs. non-teaching staff, daily attendance %, fee collections vs. outstanding debt, pending approvals, upcoming exams & events.
- Local Chart.js visualizations (enrollment trends, performance trends, collections vs. expenses).

### Module B: Admissions & Enrolment
- Multi-step workflow: Application → Biodata & Document Upload → Guardian Linkage (multiple guardians + authorized pickup persons) → Optional Entrance Assessment → Review & Approval → Auto-generated Admission Number & Permanent Student ID → Class Placement & Student Account Activation.

### Module C: Student Information Management
- Permanent immutable Student ID retained from KG through SHS.
- Complete 360° profile: biodata, guardians, class history, attendance, marks, fee ledger, restricted medical/disciplinary tabs, awards, transfers, graduations.
- Searchable directory with multi-criteria filters and printable Student ID cards with QR code.

### Module D: Academic Management
- Dynamic configuration of academic years, terms/semesters, educational levels, classes, streams/arms, departments, SHS programmes, subjects, and subject combinations.
- Teacher-subject and class-teacher assignments enforcing scoped data access.
- Lesson plans, schemes of work, syllabus coverage tracking, homework/assignments, and school calendar.

### Module E: Attendance Management
- Daily student attendance (`present`, `absent`, `late`, `excused`, `sick_leave`) by class teacher.
- Teaching & non-teaching staff attendance tracking.
- Automatic attendance percentage calculations and audited attendance correction workflow.

### Module F: Examinations & Results
- Configurable assessment types and weighted schemes (e.g., 40% CA + 60% Exam).
- Separate grading scales per level: competency-based descriptors for KG, numerical/NaCCA grading for Primary/JHS (BECE 1–9), WASSCE A1–F9 + core/elective programme logic for SHS.
- Marks entry → Subject verification → Exam Officer review → Academic Approval → Result publication lock.
- Automated class/subject averages, configurable position ranking (total marks or average), broadsheets, report cards, and academic transcripts.

### Module G: Promotion & Student Progression
- Rule-driven promotion recommendations, manual overrides, repetition, probation, graduation, withdrawal, and transfer.
- Historical class and result records are strictly preserved across academic years.

### Module H: Finance & Account Management
- Fee categories & structures per level/class/programme/boarding status/term.
- Invoices, partial payments, scholarships/discounts, instalment plans, multiple payment methods (Cash, Bank Transfer, Mobile Money, Cheque).
- Unique transaction references & sequential official receipts, duplicate submission prevention, daily/monthly/termly reports, cashbook, income & expenditure statements, and authorized reversal/adjustment workflow (no unauthorized receipt deletion).

### Module I: Timetable Management
- Period configuration, breaks, double periods, teacher availability, room allocation, automated conflict detection (teacher, class, room), and printable class/teacher timetables.

### Module J: Staff & HR Management
- Staff profiles with unique Staff ID, qualifications, employment history, leave workflows, appraisals, restricted salary/payroll records.

### Module K–P: Operations & Welfare
- **Library (K)**: ISBN catalog, multi-copy tracking, borrowing/returns, overdue fines.
- **Inventory (L)**: Fixed asset register & consumables stock receipts/issues, purchase orders, suppliers, reorder alerts.
- **Transport (M)**: Vehicles, drivers, routes/stops, student bus allocations, maintenance & fuel logs.
- **Boarding (N)**: Optional toggleable module for houses, dormitories, rooms, beds, roll calls, exeats/leave permissions.
- **Discipline (O)**: Incident reports, investigations, sanctions, parent notifications, counseling referrals, commendations.
- **Health (P)**: Strictly nurse/authorized restricted medical profiles, allergies, clinic visits, medication logs.

### Module Q & R: Communication, Reporting & System Ops
- Internal offline announcements, targeted notices, internal messaging, event reminders.
- Branded PDF/Excel/CSV exports for all institutional documents.
- Dedicated local backup & restore manager with external USB/LAN path support and checksum verification.

---

## 4. Non-Functional Requirements

| Category | Requirement |
|----------|-------------|
| **Offline Availability** | 100% core functionality without internet; zero external requests. |
| **Concurrency** | Support 30–100+ simultaneous LAN office/teacher sessions using MariaDB InnoDB row-level locking. |
| **Performance** | Standard CRUD & dashboard pages respond in < 300ms on local LAN; paginated tables (15/25/50/100 rows). |
| **Data Integrity** | Foreign key constraints, InnoDB transactions, immutable financial/audit records, soft-delete only for archivable records. |
| **Security** | Argon2id/Bcrypt passwords, CSRF tokens, prepared statements, RBAC backend checks on every route/action, brute-force lockout, auto-logout, private file streaming. |
| **Compatibility** | Modern desktop browsers (Chrome, Edge, Firefox) on standard school office PCs (4GB+ RAM, Windows/Linux). |
| **Maintainability** | Laravel MVC + Service layer, PSR-12 coding standards, automated PHPUnit/Pest feature & unit tests. |
