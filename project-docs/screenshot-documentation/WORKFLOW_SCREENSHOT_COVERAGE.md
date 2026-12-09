# Workflow Screenshot Coverage & Backend Reconciliation

## 1. Coverage Dashboard

| Metric | Count / Value |
|---|---|
| **Total Discovered Route Definitions (`router.dart`, `admin_routes.dart`, `project_routes.dart`)** | `148` primary route entries (excluding redirect aliases) |
| **Total Flutter Screen / Dialog / Sheet / View Classes** | `262` |
| **Total Captured & Verified Physical-Device Screenshots** | `163` PNGs (`1080×2340`) |
| **Distinct Pages & Views Captured** | `134+` |
| **Pages Blocked by `FLAG_SECURE` (`SecureScreen`)** | `3` (`/settings/me`, `/settings/profile`, `/admin/users/:id`) |
| **Pages Inaccessible Due to Permissions** | `1` (`/system` — requires `System Authority` login) |
| **Guest / Signed-Out Pages Preserved** | `6` (`/splash`, `/login`, `/register`, `/forgot`, `/system-login`, `/update`) |
| **Parameterized / Data-Dependent Sub-Pages Not Triggered** | `~36` (detail views requiring specific record IDs, active quiz attempts, or alarm triggers) |
| **Laravel Backend API Route Files** | `38` files (`~840+` API endpoints) |

---

## 2. Key Multi-Step Workflows Coverage

| Workflow | Steps Covered | Screenshot IDs | Gaps |
|---|---|---|---|
| **Hub -> Mezmur Discovery & Playback** | Hub -> Mezmur Home -> Search -> Categories -> Category Detail -> Track Player -> Now Playing -> My Library | `HUB-001`, `MEZ-001`, `MEZ-002`, `MEZ-003`, `MEZ-004`, `MEZ-005`, `PLY-001`, `MEZ-006` | Tap-artwork-for-lyrics expanded state |
| **Hub -> Education Learning & Progress** | Hub -> Edu Home -> Learn Catalog -> Classes -> Library -> My Books -> Progress -> Scores -> Services -> Register | `EDU-001`–`EDU-017` | Active enrolled class & quiz-taking (needs assigned student data) |
| **Education Administration** | Admin Panel -> Courses -> Manage Classes -> Content/Materials/Subject/Unit/Lesson -> Registrations -> Attendance -> Scores -> Grades -> Book Catalog -> Quizzes -> Magazines -> Progression -> Calendar -> Review -> Library Circulation | `EADM-001`–`EADM-020` | Sub-detail editors for existing records |
| **Member Payments & Admin Finance** | My Payments -> Admin Contributions -> Receipt Review -> Fines | `FIN-001`, `FIN-003`, `FIN-004`, `FIN-005` | Submit Receipt bottom sheet interaction |
| **Attendance & Programs** | My Attendance Calendar -> Programs List -> Unified Calendar -> Admin Attendance -> Permissions -> Corrections -> Rules -> Conflicts -> Program Editor | `ATT-001`–`ATT-006`, `PRG-001`–`PRG-005` | Live QR attendance scanner (`_ScannerScreen`) |
| **Inventory & Property** | Inventory Dashboard -> Items -> Tracked Assets -> Stock Movements -> Borrowings -> Issue/Bulk Borrowing -> Property Requests -> Direct Policy | `INV-001`–`INV-009` | Borrowing detail (`/admin/borrowings/:id`) |
| **Roles, Departments & System Admin** | Admin Home -> Users -> Member IDs/Groups -> Change Requests -> Departments -> Dept Members -> Admins -> Admin Editor -> Roles -> Settings -> Releases -> Guidance -> Reports -> Audit/Activity -> Media Migration | `ADM-001`–`006`, `MEM-001`–`004`, `DEP-001`–`002`, `ROL-001`–`003`, `SYS-001`–`004`, `RPT-001`–`003` | `SYS-003` Diagnostics finished-loading state (USB went offline before 5s re-capture) |

---

## 3. Laravel Backend Reconciliation

All 38 route files in `laravel/routes/api/` were inspected:
- **Mapped to Flutter Frontend:** `admins.php`, `admin_notifications.php`, `app.php`, `auth.php`, `borrowing.php`, `chat.php`, `content.php`, `diagnostics.php`, `edu.php`, `edu_academics.php`, `edu_announcements.php`, `edu_assignments.php`, `edu_learning.php`, `guidance.php`, `import.php`, `library.php`, `me.php`, `media_migration.php`, `member_groups.php`, `member_ids.php`, `org.php`, `personal.php`, `professions.php`, `programs.php`, `projects.php`, `promotions.php`, `property.php`, `releases.php`, `selections.php`, `sinksar.php`, `supervision.php`, `users.php`, `weddings.php`.
- **Backend-Only / Internal / Infrastructure:**
  - `testing.php` (1 route): QA/testing helper endpoint (no UI).
  - `telegram.php` (1 route): Telegram bot webhook/linking callback (triggered externally; UI only shows link status in `SettingsScreen`).
  - `synaxarium.php` (6 routes): Legacy/companion synaxarium endpoints alongside `sinksar.php` (UI uses `sinksar.php` via `SinksarScreen`).
  - `web/public.php`: Public web landing pages for shared deep links (`/m/{id}`, `/p/{id}`, `/c/{id}`, `/pg/{id}`).
