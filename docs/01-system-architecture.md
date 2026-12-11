# Complete Offline School Management System — System Architecture

## 1. Architectural Vision & Principles

This platform is an **offline-first, LAN-hosted Enterprise School Management System (SMS)** built for an international-standard K–12 institution operating **Kindergarten (KG 1–KG 2)**, **Primary (Primary 1–6)**, **Junior High School (JHS 1–3)**, and **Senior High School (SHS 1–3)**, supporting both **Ghanaian NaCCA / BECE / WASSCE** structures and configurable international curricula.

### Core Architectural Tenets
1. **Zero Internet Dependency**: Every CSS framework, JavaScript library, icon pack, web font, PDF generator, spreadsheet processor, and QR generator runs locally. No CDN calls, no external auth providers, and no cloud API dependencies.
2. **Centralized LAN Client-Server Model**: One dedicated school server runs Apache/Nginx + PHP 8.2/8.3+ (Laravel) + MariaDB/MySQL. Office workstations (Headmaster, Accounts, Registrar, Admissions, Examination, Library, Sickbay, Stores, Staff Room) connect over the school LAN (`http://192.168.1.10` or local mDNS hostname `school.local`).
3. **ACID Transaction Integrity**: Critical academic and financial operations (fee payments, receipt numbering, invoice generation, marks approvals, student admissions/promotions) execute inside MariaDB transactions with pessimistic/optimistic locking and idempotency tokens to prevent duplicate financial entries.
4. **Defense-in-Depth Security**: Strict backend RBAC enforcement via middleware and Laravel Policies/Gates across all 17 roles, CSRF protection, rate-limited authentication, login tracking, automatic inactivity timeout, administrator-controlled password resets, restricted medical/salary/disciplinary storage, and immutable audit trails.
5. **Service-Oriented Modular Monolith**: Controllers stay thin; business logic lives in domain-organized Service classes under `app/Services/` and `app/Domain/`, backed by normalized Eloquent models and FormRequest validation.

---

## 2. Offline LAN Deployment Topology

```mermaid
flowchart LR
    subgraph LAN["School Local Area Network (192.168.1.0/24 - No Internet Required)"]
        SRV["Central School Server (192.168.1.10)\nApache/Nginx + PHP 8.3 + Laravel\nMariaDB 10.4+/11 + Local File Storage"]
        NAS["Local Backup Target\nUSB Drive / External HDD / LAN NAS"]
        PRT["Local Network Printers\nReceipts / ID Cards / Report Cards"]

        PC1["Headmaster & Asst. Heads"]
        PC2["Accounts & Bursar Office"]
        PC3["Admissions & Registrar"]
        PC4["Examination Office"]
        PC5["Teachers, Library, Sickbay, Stores"]

        PC1 -->|HTTP/HTTPS LAN| SRV
        PC2 -->|HTTP/HTTPS LAN| SRV
        PC3 -->|HTTP/HTTPS LAN| SRV
        PC4 -->|HTTP/HTTPS LAN| SRV
        PC5 -->|HTTP/HTTPS LAN| SRV
        SRV -->|mysqldump + zip| NAS
        PC2 --> PRT
        PC4 --> PRT
    end
```

### Offline Resilience & Connectivity Diagnostics
- **Live Health Endpoint (`/api/health`)**: Polled periodically by the browser shell without interrupting forms. Checks PHP runtime, MariaDB connection latency, disk free space, active backup status, and server clock.
- **Connection Banner & Graceful Degradation**: When a workstation temporarily loses Wi-Fi/LAN connectivity, the UI displays a clear amber/red offline banner, disables duplicate-prone submit actions, preserves unsaved form drafts in `localStorage` keyed by user/route, and automatically re-verifies server availability before re-enabling submission.
- **Idempotency Keys**: Every financial payment, invoice, and admission approval form includes a unique UUID idempotency token checked server-side inside the DB transaction.

---

## 3. Application Layer Architecture

```text
app/
├── Http/
│   ├── Controllers/          # Thin web & internal REST controllers
│   │   ├── Api/              # Health check, live search, AJAX endpoints
│   │   ├── Auth/             # Login, timeout lock, admin password reset
│   │   ├── Admin/            # Users, roles, permissions, settings, backups, audit
│   │   ├── Academic/         # Levels, classes, streams, subjects, calendars, rules
│   │   └── ...               # Phase 2–6 module controllers
│   ├── Middleware/
│   │   ├── EnsurePermission.php     # Backend permission enforcement
│   │   ├── EnforceSessionTimeout.php# Idle session lock/logout
│   │   ├── ActiveAcademicContext.php# Resolves selected year & term
│   │   └── SecurityHeaders.php      # Local CSP blocking external origins
│   └── Requests/             # Strict FormRequest validation
├── Models/                   # Eloquent models grouped by domain
├── Policies/                 # Fine-grained record authorization (e.g. own class/child)
├── Services/
│   ├── Security/
│   │   ├── AuditService.php         # Immutable system & financial audit trail
│   │   ├── RbacService.php          # Role/permission resolution & caching
│   │   └── AuthSecurityService.php  # Lockout & login logging
│   ├── System/
│   │   ├── ServerHealthService.php  # MariaDB, storage, LAN status checks
│   │   ├── SettingService.php       # Cached institutional configuration
│   │   └── BackupService.php        # Local mysqldump/restore orchestration
│   ├── Academic/
│   │   ├── AcademicStructureService.php
│   │   └── NumberGeneratorService.php # Admission/Student/Staff/Receipt IDs
│   └── ...                   # Phase 2–6 services (Finance, Exams, Attendance, etc.)
└── Support/
    ├── OfflineAssets.php     # Asset manifest helper
    └── Permissions.php       # Canonical permission constants
```

---

## 4. Security & Content Security Policy (CSP)

To guarantee offline operation and prevent accidental external calls or XSS:
- `SecurityHeaders` middleware emits a strict `Content-Security-Policy`:
  `default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self';`
- Any attempt by a view or script to load a CDN asset is blocked by the browser immediately during testing.
- Passwords use Laravel's `bcrypt`/`argon2id` hashing.
- Failed login attempts trigger progressive throttling and account lockout recorded in `login_logs`.
- Inactive sessions automatically expire based on institutional `session_timeout_minutes` setting.
- Sensitive documents (student medical attachments, staff contracts, expense vouchers) are stored in `storage/app/private/` and served only through authenticated, permission-checked download controllers—never publicly exposed under `public/storage/`.

---

## 5. Configurable Multi-Curriculum Design (NaCCA & International)

- **Educational Levels**: Seeded with Kindergarten (KG 1–2), Primary (P 1–6), JHS (JHS 1–3), SHS (SHS 1–3), all stored in `educational_levels` and `classes` with custom sort order, code prefixes, grading scheme linkage, and promotion policies—allowing administrators to add Pre-School/Creche or IB/Cambridge grades with zero code changes.
- **Assessment & Grading**:
  - **KG**: Competency-based descriptors (e.g., *Emerging*, *Developing*, *Proficient*, *Advanced*) without forced percentage ranking.
  - **Primary & JHS**: NaCCA 40% SBA (Continuous Assessment) + 60% End-of-Term Examination (configurable per scheme), BECE 1–9 aggregate support.
  - **SHS**: Core + Elective programme combinations (Science, General Arts, Business, Visual Arts, Home Economics, Technical/TVET), WASSCE A1–F9 grading scale.
- **Institutional Branding & Localization**: Currency symbol (default `GHS` / `₵`, configurable), timezone, school crest, motto, postal/digital GPS address, and academic calendar presets.

---

## 6. Local Reporting, Documents & Backup Pipeline

- **PDF Generation**: Local `barryvdh/laravel-dompdf` (pure PHP, zero headless Chrome or online API) rendering Blade print templates for ID cards (with SVG/PNG QR codes via `bacon/bacon-qr-code` or `endroid/qr-code`), receipts, broadsheets, report cards, and transcripts.
- **Excel & CSV Export/Import**: Local `phpoffice/phpspreadsheet` (or native streaming CSV + XLSX writer) with template downloads and transaction-wrapped imports.
- **Print-Friendly CSS**: `@media print` stylesheets configured for A4 portrait/landscape and 80mm thermal/A5 fee receipts on local network printers.
- **Backups**: Local `mysqldump` execution + ZIP archive of `storage/app/private` and `storage/app/public`, SHA-256 checksum verification, backup target path configuration (local folder, USB drive, mapped network drive), and super-admin re-authenticated restore workflow.
