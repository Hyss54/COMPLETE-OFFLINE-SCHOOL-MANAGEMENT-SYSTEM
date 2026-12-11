# Complete Offline School Management System (K–SHS)

A production-ready, **100% offline-first, LAN-hosted Enterprise School Management System** built with **Laravel 12, PHP 8.2/8.3+, MariaDB/MySQL, Bootstrap 5, and Chart.js** for international-standard institutions operating from **Kindergarten (KG 1–2)** through **Primary (P1–6)**, **Junior High School (JHS 1–3)**, and **Senior High School (SHS 1–3)**, supporting **Ghanaian NaCCA / BECE / WASSCE** and configurable international curricula.

## Key Capabilities
- **100% Offline Architecture**: All CSS, JS, Bootstrap Icons, Chart.js, Inter local fonts, PDF generation (`barryvdh/laravel-dompdf`), and SVG QR generation (`bacon/bacon-qr-code`) are bundled locally with strict CSP (`default-src 'self'`).
- **17-Role RBAC & Hardened Security**: Backend-enforced permissions, brute-force account lockout, automatic idle session timeout, admin-controlled password resets, private document streaming, and immutable login & audit logs.
- **Configurable Academic Structure**: Academic years, terms, custom educational levels, classes, streams/arms, departments, SHS programmes & subject combinations, calendars, promotion rules, and graduation requirements.
- **Student Lifecycle & QR ID Cards**: Admissions workflow → Permanent Student ID (`EIA-STU-YYYY-XXXX`), multi-guardian & authorized pickup records, class history, transfers, dual-cleared withdrawals, and printable/PDF QR Student Identity Cards.
- **Academics, Timetables, Attendance, Exams & Promotions**: Conflict-free timetable builder, daily attendance with audited corrections, NaCCA 40/60 & WASSCE 30/70 schemes, KG competency grading, BECE/WASSCE grading, approval-locked broadsheets/report cards/transcripts, and non-destructive student promotion.
- **Finance & Account Controls**: Term fee structures, bulk invoicing, scholarships/discounts, idempotent fee collection preventing duplicate receipts, Bursar-approved reversals/adjustments, expense vouchers, cashbook ledger, and PDF/CSV reporting.
- **Institutional Operations**: Staff & HR (restricted payroll), Library (copy locking & overdue fines), Inventory & Assets (negative-stock guard & reorder alerts), Transport, Toggleable Boarding, Discipline, and Nurse-restricted Sickbay/Medical records.
- **Offline Communications & Disaster Recovery**: Targeted internal announcements/messages, Unified Reports Center, and SHA-256 verified ZIP local/USB/LAN database + document backup & password-authenticated restore.

## Quick Start
See [Installation & LAN Setup Guide](docs/06-installation-and-lan-setup.md) and:
```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan serve --host=0.0.0.0 --port=8000
```
Default Super Administrator login: `superadmin` / `Admin@2026!` *(change immediately after first sign-in)*.

## Documentation
- [System Architecture](docs/01-system-architecture.md)
- [System Requirements](docs/02-system-requirements.md)
- [Database Schema](docs/03-database-schema.md)
- [Entity Relationship Diagrams](docs/04-erd.md)
- [Implementation Roadmap](docs/05-implementation-roadmap.md)
- [Installation & LAN Setup](docs/06-installation-and-lan-setup.md)
- [Administrator Manual](docs/07-administrator-manual.md)
- [User Manuals](docs/08-user-manuals.md)
- [Testing Documentation](docs/09-testing-documentation.md)
