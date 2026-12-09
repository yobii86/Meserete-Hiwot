# Mezmur Zemseretee Hiwot — Project Baseline & Documentation Audit Report

**Audit Date:** November 26, 2026  
**Workspace:** `MH-app-1.5.3`  
**Mobile App Version:** `1.5.3+38` (`mobile/mobile/pubspec.yaml`, commit `dd2dcb3` on 2026-11-23, plus uncommitted 2026-11-25 working-tree changes)  
**Mode:** Documentation-Only Baseline Audit (no application code, database, or configuration modified)

---

## 1. Project Overview & Stage 1 Direction

**Mezmur Zemseretee Hiwot** (also branded **መሠረተ ሕይወት / Mezmur Zelideta**, package `com.mezmur.zelideta`) is the Sunday School super-app for Meserete Hiwot Sunday School, Debre Enqu St. Lideta Lemaryam Church (Ethiopian Orthodox Tewahedo Church).

### Approved Stage 1 Launch Scope
Per the current project direction (2026-11-26), **Stage 1 launch focuses strictly on**:
1. Member information and management.
2. User profiles, roles, departments, and permissions.
3. Mezmur and hymn management.
4. Categories, lyrics, audio, favorites, and downloads.
5. Offline access (lyrics/audio downloads, member QR card, attendance queue, directory cache).
6. Sunday-school attendance.
7. Program attendance and participation.
8. Administrative communication related to Stage 1 (in-app notifications, FCM push, email, broadcasts, banners, guidance).

> [!IMPORTANT]
> **Education Module Policy for Stage 1:** Education-related functionality (`ትምህርት`, classes, courses, quizzes, assignments, grades, certificates, academic years) is extensively implemented in the codebase (`248` API routes, `features/edu/`), **but must remain completely hidden in the Stage 1 user experience**. Education is preserved in source for **planned future availability (Stage 2)** and is clearly separated from Stage 1 readiness throughout this baseline.

---

## 2. Current Architecture & Technology Stack

### 2.1 Backend (`laravel/`)
- **Framework & Language:** Laravel 12 (`laravel/framework: ^12.0`) on PHP `^8.2` (verified running **PHP 8.3.29**).
- **Key Dependencies (`laravel/composer.json`):** `dompdf/dompdf: ^3.1`, `laravel/tinker: ^2.10.1`.
- **Architectural Pattern:** Domain-oriented static/service-layer architecture under `laravel/app/Mz/` rather than Eloquent-heavy models:
  - `app/Mz/Auth/` (`Audit`, `AuthContext`, `Catalog`, `Holders`, `Passwords`, `Tokens`, `Totp`)
  - `app/Mz/Crypto/` (`DataEncryptor`, `EncryptedColumns`, `Seal`)
  - `app/Mz/Db/` (`DbDate`, `Locks`, `MzBuilder`, `MzConnection`, `UtcDateTime`)
  - `app/Mz/Http/` (`Ctx`, `Middleware`, `ModuleGate`, `SecurityHeaders`, `Throttle`, `Upload`)
  - `app/Mz/Jobs/` (`Jobs`, `ReminderJobs`, `ScheduledNotifications`) — after-response job runner (no cron required, though cron `mz:jobs` is recommended)
  - `app/Mz/Notifications/` (`DeepLinks`, `Fcm`, `Mailer`, `Notifications`, `Telegram`)
  - `app/Mz/Projects/` (14 project-management service classes)
  - `app/Mz/Services/` (72 domain services including `AuthService`, `Users`, `Members`, `Mezmurs`, `Categories`, `Programs`, `Attendance`, `AttendanceSessions`, `Permissions`, `Departments`, `Broadcasts`, `Notifications`, `OfflinePack`, `Sync`, `ReportExport`, `Library`, `Sinksar`, `Synaxarium`, `Edu*`)
  - `app/Mz/Support/` (`ApiError`, `Ethiopian`, `EthiopianCalendar`, `Jwt`, `V`, `Xlsx`, `Z`, schema validators)
- **Routing (`laravel/routes/`):** `routes/api.php` loads 37 modular route files in `routes/api/*.php`; `routes/web/public.php` handles share links and public pages.
  - **Verified route count (`php artisan route:list --json`):** **767 total routes** (**753 API routes**, **14 non-API/web routes**).

### 2.2 Mobile & Web Client (`mobile/mobile/`)
- **Framework & Language:** Flutter / Dart (`sdk: ^3.12.1`), app version `1.5.3+38` (`pubspec.yaml`).
- **State & Navigation:** `flutter_riverpod: ^3.4.3`, `go_router: ^18.0.1` (`StatefulShellRoute.indexedStack` in `lib/app/shell.dart` and `lib/app/router.dart`).
- **Networking & Resilience:** `dio: ^5.11.1`, `connectivity_plus: ^7.3.1`, `imunify_solver.dart` (client-side WAF challenge solver), `file_upload_helper.dart` (cross-platform Web/Mobile multipart uploads).
- **Local Storage & Security:** `sqflite: ^2.4.4`, `sqflite_common_ffi_web: ^1.2.0` (IndexedDB on Web), `flutter_secure_storage: ^11.2.0`, `pointycastle: ^4.0.0` (AES-256-GCM queue sealing), `local_auth: ^2.3.0`.
- **Audio & Media:** `just_audio: ^0.10.6`, `just_audio_background: ^0.0.1-beta.17`, `audio_session: ^0.2.4`, `youtube_player_iframe: 5.2.2`, `pdfrx: 2.4.8`.
- **Notifications & Native Android:** `firebase_core`, `firebase_messaging`, `flutter_local_notifications`, `timezone`, plus native Kotlin Android alarm & Sinksar AppWidget classes (`MainActivity.kt`, `AlarmScheduler.kt`, `AlarmService.kt`, `AlarmReceiver.kt`).
- **Localization:** **2,715** translation keys in both `lib/l10n/app_en.arb` and `lib/l10n/app_am.arb` (100% key parity).

---

## 3. Database & Offline Storage Architecture

- **Server Database:** MySQL / MariaDB (production `hersolot_appdb`; local unit tests use SQLite `:memory:` via `phpunit.xml`, while `tests/Integration/IntegrationTestCase.php` targets MySQL `mh_app_test`).
- **Migrations (`laravel/database/migrations/`):** **51 migration files** in the source tree, including 3 uncommitted migrations dated `2026_11_25_*`:
  - `2026_11_25_000001_library_requests_books_fk_and_copy_id.php`
  - `2026_11_25_000002_media_conversions_idempotency_columns.php`
  - `2026_11_25_000003_clean_synaxarium_stray_d.php`
- **Client Offline SQLite (`mobile/mobile/lib/core/storage/local_db.dart`):** Schema **version 6** with 6 tables:
  1. `offline_mezmurs` — downloaded Mezmurs, lyrics JSON, local audio/cover paths, download status/progress.
  2. `sync_queue` — offline operations (`op_id`, `user_id`, `type`, `payload`, `client_ts`, `attempts`) replayed via `POST /sync`.
  3. `reminders` — local-first personal/program/borrowing reminders.
  4. `favorites` — offline favorite Mezmur IDs and JSON.
  5. `book_favorites` — offline favorite book IDs per user.
  6. `cache` — cached API responses with `is_sealed`, `perm_hash`, `required_perm` metadata.
  7. `directory` — staff-only offline member directory (QR UUID, name, member ID, member group, avatar URL) for offline attendance & borrowing.

---

## 4. API Overview

`753` API routes are organized across `37` files in `laravel/routes/api/`:

| Domain | Route File(s) | API Route Count / Scope |
|---|---|---|
| **Auth & Session** | `auth.php`, `me.php`, `personal.php` | `auth/*` (8), `me/*` (33), sessions, profile, PIN reset |
| **Members, Org & HR** | `users.php`, `member_groups.php`, `member_ids.php`, `org.php`, `professions.php`, `import.php` | `users/*` (16), `departments/*` (15), member IDs, groups, professions, bulk import |
| **Mezmur & Content** | `content.php`, `promotions.php`, `media_migration.php` | `mezmurs/*` (17), `categories/*` (10), `advertisements/*` (10), `pages/*` (10), media migration |
| **Programs & Attendance** | `programs.php` | `programs/*` (48), `attendance/*` (16), `permissions/*` (6), occurrences, reminders, sync conflicts |
| **Offline & System** | `app.php`, `system.php`, `supervision.php`, `guidance.php`, `diagnostics.php`, `releases.php`, `telegram.php`, `testing.php` | `/offline/pack`, `/sync`, `reports/*` (8), `guidance/*` (12), `settings/*`, `releases/*`, `audit-logs`, `activity-logs` |
| **Admin & RBAC** | `admins.php`, `admin_notifications.php` | `admins/*` (12), `admin/*` (18), broadcasts, notification health |
| **Education (Hidden in Stage 1)** | `edu.php`, `edu_academics.php`, `edu_announcements.php`, `edu_assignments.php`, `edu_learning.php` | `edu/*` (**248** routes) — gated by `mz.module:education` |
| **Extended / Post-Stage 1** | `library.php`, `borrowing.php`, `property.php`, `projects.php`, `chat.php`, `selections.php`, `weddings.php`, `sinksar.php`, `synaxarium.php` | `library/*` (45), `borrowings/*` (20), `items/*` (13), `projects/*` (52), `selections/*` (18), `weddings/*` (9), `chat/*` (9), Sinksar/Synaxarium |

---

## 5. Authentication, Roles, Permissions & Stage 1 Access Control

- **Authentication:** Phone/email + 4–6 digit PIN (`AuthService::register`, `AuthService::login`), 5 failed attempts → 15-minute lock. Access JWT + non-expiring rotating refresh tokens (`Tokens.php`). Ordinary members are bound to 1 trusted device; administrators may use multiple devices.
- **RBAC (`laravel/app/Mz/Auth/Catalog.php`):** **78 granular permissions** (up from 63 in older docs), plus `system_authority`, `high_admin`, and `admin` role tiers.
- **Super Admin Check (`mobile/mobile/lib/models/user.dart`):** `AppUser::isSuperAdmin` checks `roleLevel >= 90` or `roleSlug` in `['superadmin', 'super_admin', 'system_authority', 'high_admin']`.
- **Module Gate (`laravel/app/Mz/Http/ModuleGate.php` & `Settings.php`):**
  - `Settings::MODULES_POLICY_DEFAULT` currently defaults **`education_enabled => true`** and **`mezmur_enabled => true`**.
  - `ModuleGate::allows($auth, 'education')` returns `true` for `$auth->isSystem` and for any user with `education.manage`, `education.register`, or `education.content`, even if `education_enabled` is `false`.
  - In Flutter (`router.dart`), when `user.moduleAccess.education == false`, `/hub` redirects to `/home` and `/edu/*` redirects to `/home` with a snackbar.
  - **Gap for Stage 1:** `AppNavigationDrawer` (`shell.dart:351`) renders the Education drawer item unconditionally, and `AdminHomeScreen` (`admin_home.dart:132`) renders the Education Management group for any user with `education.*` permissions (including Super Admins) without checking `moduleAccess.education` or a Stage 1 flag.

---

## 6. Offline Functionality

- **Mezmur Offline Vault (`DownloadManager` in `download_service.dart`):** Stores lyrics and metadata in `offline_mezmurs`, with optional audio/cover files in local app storage.
- **Background Offline Pack (`OfflinePackService` in `offline_pack.dart`):** Refreshes on sign-in, reconnect, and every 30 minutes: caches `my_card` (member QR), fetches `/offline/pack` (directory, assigned programs, marks, lendable items), and prefetches featured Mezmurs and member avatars.
- **Encrypted Sync Queue (`SyncService` in `sync_service.dart`):** Queues offline mutations (`attendance.session.start`, `attendance.session.end`, `attendance.record`, `favorites`, `downloads`, `reminders`, `borrowing`, `library`, `project.task.update`, `edu.lesson.complete`). Payloads containing digital signatures are sealed with AES-256-GCM (`QueueSeal`) using a key stored in `flutter_secure_storage`. Server-side `Sync.php` reconciles conflicts into the HR conflict review queue.

---

## 7. Testing & Verification Status (Observed 2026-11-26)

| Suite | Command | Result (2026-11-26) | Notes |
|---|---|---|---|
| **Flutter Tests** | `flutter test --no-pub` | **320 passed, 12 skipped, 0 failed** (02:45) | Executed across 49 test files in `mobile/mobile/test/`. |
| **Laravel Unit (Default PHP 128M)** | `php vendor/bin/phpunit --testsuite Unit --no-coverage` | **FATAL ERROR (OOM)** at test ~183 | Exhausted `134,217,728` bytes in `masterminds/html5/src/HTML5/Parser/Scanner.php:351` (Dompdf HTML parsing). |
| **Laravel Unit (512M)** | `php -d memory_limit=512M vendor/bin/phpunit --testsuite Unit --no-coverage` | **231 tests, 1,834 assertions: 227 passed, 3 failures, 1 error** (02:30, peak 150 MB) | 1 error (`MediaMigration::resolveSafe` null arg) + 3 failures (`EducationLibraryAndCatalogTest` x2, `MasterFixesAttendanceBooksMediaSchedulingTest` x1). |
| **Laravel Integration** | Not executed | **Not verified** | `IntegrationTestCase` connects to MySQL `mh_app_test`; skipped to obey read-only safety rules. |
| **Live Production Server** | Not connected | **Not verified** | No SSH/DB connection made during this audit. |

---

## 8. Outdated & Conflicting Documentation Identified

1. **Version & Scope Drift:**
   - `IMPLEMENTATION_STATUS.md` (2026-10-16) and `Mezmur_Zemseretee_Hiwot_System_Documentation.md` (2026-10-16) still reported `1.5.3+16` / `+19`, 570 routes, 63 permissions, 15 export kinds, and 98 features. Actual codebase is `1.5.3+38` with **767 routes**, **78 permissions**, **16 `ReportExport::KINDS`**, **51 migrations**, and **2,715 l10n keys**.
   - `APPLICATION_IMPLEMENTATION_AUDIT.md` reported `1.5.3+27` and claimed "zero regressions", while `EXECUTIVE_SUMMARY.md` (2026-11-11) reported `1.5.3+30` and 741 routes.
2. **Test Result Discrepancies:**
   - `Test_and_Regression_Report.md` and `Final_Release_Audit.md` (2026-11-19) claimed `ALL TEST SUITES PASSED — ZERO REGRESSIONS`. On 2026-11-26, the Laravel Unit suite has **1 error and 3 failures** (and crashes with 128 MB default PHP memory limit), largely due to uncommitted 2026-11-25 edits in `MediaMigration.php`, `Library.php`/`LibraryCirculation.php`, and attendance blocking logic.
3. **Conflicting Project Direction:**
   - `Implementation_Roadmap.md` (2026-11-20) and `Prompt-1.5.3.txt` focus heavily on expanding Education (Universal Quiz Builder, Education Dashboard caching, Grade 1–12 curriculum), which **conflicts with the approved Stage 1 launch direction** requiring Education to remain completely hidden in the Stage 1 UX.

---

## 9. Known Bugs, Limitations, Security & Technical Debt

### 9.1 Uncommitted Working-Tree State & Failing Unit Tests
- **33 modified tracked files** and **6 untracked files** (dated `2026-11-25`) exist in the working tree without a commit.
- **`MediaMigration::resolveSafe()` TypeError:** `MasterArchitectureWPVerificationTest::testMediaMigrationAudioLimitCeiling` fails because `MediaMigration.php:412` passes `null` to `resolveSafe(string $rel)`.
- **Library Copy Management Failures:** `EducationLibraryAndCatalogTest::test_physical_book_copies_management` and `test_cannot_delete_physical_copy_on_active_loan` fail against the modified `Library.php` / `LibraryCirculation.php`.
- **Past Program Attendance Error Code:** `MasterFixesAttendanceBooksMediaSchedulingTest::testPastProgramAttendanceIsBlocked` expects `PAST_PROGRAM_ATTENDANCE_BLOCKED` but receives `MEMBER_NOT_EXPECTED`.
- **PHP Memory Exhaustion in PDF Tests:** Default 128 MB PHP `memory_limit` causes a fatal OOM in `html5/Parser/Scanner.php` during PDF generation tests.

### 9.2 Stage 1 Education-Hiding Gaps
- `Settings::MODULES_POLICY_DEFAULT` sets `education_enabled => true` by default; Stage 1 requires `education_enabled => false` unless explicitly enabled for Stage 2.
- `AppNavigationDrawer` (`mobile/mobile/lib/app/shell.dart`) shows the Education link unconditionally.
- `AdminHomeScreen` (`mobile/mobile/lib/features/admin/admin_home.dart`) displays the "Education Management" section to Super Admins and `education.*` holders regardless of Stage 1 visibility.
- `ModuleGate::allows()` exempts `education.manage`, `education.register`, and `education.content` holders from the module gate.

### 9.3 Security & Operational Risks
- **Plaintext Credentials in Repo Files:** Production SSH/DB credentials and `APP_KEY` are documented in `MEMORY.md`, and `.env-ssh` / `deploy.py` exist in the workspace root. These should be rotated and removed from tracked/plaintext documentation.
- **No Cron Job for `mz:jobs`:** Background reminders and scheduled tasks rely on after-response HTTP ticks (`Jobs::tick`), meaning low-traffic periods can delay reminders.
- **iOS Build Unverified:** `ios/` configuration exists, but no macOS/Xcode build or App Store release has been verified.
- **Diagnostic & Scratch Scripts in Root:** Numerous one-off `.py` scripts (`check_*.py`, `deploy.py`) sit in the repository root.

---

## 10. Prioritized Stage 1 Development Roadmap

| Priority | Task | Scope & Rationale |
|---|---|---|
| **P0 (Immediate)** | **Reconcile & Stabilize Uncommitted 2026-11-25 Changes** | Fix the 4 failing Laravel Unit tests (`MediaMigration::resolveSafe` null guard, `Library`/`LibraryCirculation` copy assertions, `Attendance` past-program error code) and commit or cleanly revert the Nov 25 working-tree changes. |
| **P0 (Immediate)** | **Enforce Stage 1 Education UX Hiding** | Set `education_enabled => false` in `Settings::MODULES_POLICY_DEFAULT` (or Stage 1 config), gate the Education item in `AppNavigationDrawer` (`shell.dart`), and hide `AdminScope.education` cards in `AdminHomeScreen` when Education is disabled for Stage 1. |
| **P1 (High)** | **Stage 1 End-to-End Verification** | Verify all Stage 1 user journeys on Android + Web: PIN auth & device lock, Member profile/ID/QR, Mezmur playback/LRC/favorites/offline downloads, Program reminders/alarms, Sunday-school & program attendance (online + offline sync + HR conflicts), and Stage 1 admin broadcasts. |
| **P1 (High)** | **Security & Credential Hygiene** | Rotate exposed credentials, remove plaintext passwords/keys from `MEMORY.md` and root scripts, and verify `.gitignore` coverage. |
| **P2 (Medium)** | **Operational Reliability** | Configure server cron for `php artisan mz:jobs`, increase PHP CLI memory limit or optimize Dompdf HTML size in PDF exports, and set up CI for both `flutter test` and `phpunit`. |
| **P3 (Future — Stage 2)** | **Education Module Activation & Remaining Work** | Re-enable Education (`modules.policy`), complete retake exams/certificates (D7), question bank deprecation/cleanup, and iOS build verification. |
