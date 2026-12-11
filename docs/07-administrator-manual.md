# Administrator Manual — Complete Offline School Management System

## 1. First-Time Institutional Setup
1. Sign in as `superadmin` and immediately change your password via **Top Right Profile Menu → My Profile & Password**.
2. Go to **Administration → School Settings**:
   - Set School Name, Short Name, Motto, GES/Registration Code, Address, GhanaPost GPS, and upload your local School Logo.
   - Choose Curriculum Framework (`Ghanaian NaCCA / BECE / WASSCE`, `International`, or `Hybrid`).
   - Toggle optional modules (`Enable Boarding`, `Enable Transport`).
   - Review security defaults (`session_timeout_minutes`, `max_login_attempts`, `lockout_duration_minutes`) and identifier prefixes (`EIA-STU`, `ADM`, `EIA-STF`, `RCP`).

## 2. Academic Structure Configuration
Navigate to **School Structure**:
- **Years & Terms**: Create academic years (`2026/2027`) and terms (`First Term`–`Third Term`) and click **Set Active / Activate**.
- **Levels, Classes & Arms**: Seeded with `KG 1–2`, `Primary 1–6`, `JHS 1–3`, and `SHS 1–3`. Add custom levels (e.g., *Creche*, *Cambridge A-Level*), classes, and streams/arms at any time with zero code edits.
- **Programmes & Subject Combinations**: Map core & elective subjects per SHS programme (`General Science`, `General Arts`, `Business`, `Visual Arts`, `Home Economics`, `Technical`).
- **Promotion & Graduation Rules**: Configure minimum average %, attendance %, max failed subjects, and fee/library clearance flags per level.

## 3. User Accounts, RBAC & Password Resets
Navigate to **Administration → User Accounts** and **Roles & Permissions**:
- All 17 institutional roles are pre-configured; create custom roles or adjust any role's permission checkboxes (except `super_admin`, which retains full control).
- **Locked Accounts**: After repeated failed logins, accounts lock automatically (`login_logs` records `locked`). Click **Unlock** or **Reset Password** to assign a temporary password and force password change on next sign-in.
- **Archiving**: Staff/users who leave should be **Archived** (preserving historical audit/financial trails) rather than hard-deleted.

## 4. Audit Trails & Offline Health Monitoring
- **Audit & Login Logs**: Inspect every critical action (settings updates, marks approvals, fee receipts, reversals, user edits) and login/timeout events under **Administration → Audit & Login Logs**.
- **LAN Status Indicator**: The top navbar badge polls `/api/health` every 25 seconds to confirm MariaDB connectivity and server reachability.

## 5. Backup & Disaster Recovery Operations
Navigate to **Administration → Backups & Restore**:
1. **Configure Destination**: Set `backup_storage_path` to an external USB drive (`E:\SchoolBackups`), secondary HDD, or mounted LAN NAS share.
2. **Manual Backup**: Choose `Full (Database + Uploaded Docs)` and click **Create Verified Backup Archive**.
3. **Verify Integrity**: Click **Verify** on any backup row to validate its ZIP structure and SHA-256 checksum.
4. **Restore**: Click **Restore**, confirm your **Super Administrator password** — the system automatically takes a `pre_restore` safety backup first, then restores `database.sql` and logs the event in `restore_logs`.
