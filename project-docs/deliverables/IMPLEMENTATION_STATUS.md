# Implementation Status — Meserete Hiwot Super-App

**Audit Date:** 2026-11-26  
**Source Tree:** `1.5.3+38` (`mobile/mobile/pubspec.yaml`, commit `dd2dcb3` + uncommitted `2026-11-25` changes)  
**Verified Metrics:** `767` Laravel routes (`753` API, `14` web/non-API; `248` `/edu` API routes) · `78` RBAC permissions (`Catalog::DEFINITIONS`) · `51` migrations · `16` export kinds (`ReportExport::KINDS`) · `2,715` localization keys (`app_en.arb`/`app_am.arb`).

> [!IMPORTANT]
> **Stage 1 Launch Direction (2026-11-26):** Stage 1 focuses on **Members, Profiles/Roles/Departments/Permissions, Mezmur & Categories/Lyrics/Audio/Favorites/Downloads, Offline Access, Sunday-School & Program Attendance, and Stage 1 Admin Communication**. The **Education** module is extensively implemented in source but **must remain completely hidden in the Stage 1 UX** (planned for Stage 2).

## Classification Legend (6-Category Audit Standard)

1. **Implemented and verified** — Code, routes/screens, and migrations exist, and automated tests pass (or behavior was directly verified in source + tests).
2. **Partially implemented** — Core code/schema exists, but key workflows, Stage 1 gating, or edge cases remain incomplete.
3. **Implemented but not verified** — Code/config exists in the tree, but lacks passing end-to-end verification or has failing/unrun tests.
4. **Not implemented** — Planned or documented, but no functional implementation exists.
5. **Planned for future development** — Deferred beyond Stage 1 (including Stage 2 Education activation).
6. **Outdated or no longer applicable** — Superseded, withdrawn, or contradicted by current Stage 1 direction.

---

## Summary by Category

| Classification | Count | Scope Notes |
|---|---:|---|
| 1. Implemented and verified | 64 | Stage 1 core (Auth, Members, Mezmur, Audio, Offline, Programs, Attendance, Admin/RBAC, Guidance, Comms) + verified Sinksar/Projects/Choir subsystems |
| 2. Partially implemented | 7 | Stage 1 Education-hiding gaps (`shell.dart`, `admin_home.dart`, `Settings.php`), Platform-wide admin offline, Library copy/reading polish, Student dashboard/retakes |
| 3. Implemented but not verified | 6 | Uncommitted 2026-11-25 fixes (`MediaMigration`, `LibraryCirculation`, `Synaxarium` cleanup), Attendance past-program error code, iOS build, Live production server state |
| 4. Not implemented | 3 | Course outcomes/pass marks workflow, Online retakes UI, Printable certificates (awaiting D7) |
| 5. Planned for future development | 3 | Stage 2 Education UX launch, Cron `mz:jobs` automation, CI pipeline & off-server backup automation |
| 6. Outdated or no longer applicable | 3 | Department-based criteria (50/30/10/10 withdrawn), Legacy `edu_attendance` (frozen HTTP 410), Pre-Stage-1 Education-first roadmap |

---

## Detailed Status — Stage 1 Core Modules

### A. Accounts, Security & Governance
- **Implemented and verified:**
  - Registration with 4/6-digit PIN, member group, encrypted profile (`routes/api/auth.php`, `AuthService::register`).
  - Sign-in by phone/email + PIN; 5 failures → 15-minute lock (`AuthService::login`).
  - Single trusted device for members; multi-device for admins; session list & remote revocation (`Sessions.php`, `/settings/sessions`).
  - Access JWT + non-expiring rotating refresh tokens (`Tokens.php`, decision 2026-10-13).
  - PIN reset by 6-digit code via Telegram or email (`AuthService::forgotPassword/resetPassword`).
  - Biometric lock & Android `FLAG_SECURE` (`local_auth`, `widgets/secure_screen.dart`).
  - 78 granular permissions (`Catalog::DEFINITIONS`), role tiers, direct grants/revocations, `isSuperAdmin` (`roleLevel >= 90` / `high_admin` / `system_authority`).
  - Audit logs, activity logs, and 16 audited export kinds in PDF/XLSX/CSV (`ReportExport.php`).
  - Autonomous Imunify360 WebShield solver (`imunify_solver.dart`).

### B. Members, Profiles & Departments
- **Implemented and verified:**
  - Membership profile with column-level encryption (`MemberProfile.php`, `EncryptedColumns.php`).
  - Member ID numbers with configurable group prefix + digital QR ID card (`MemberIds.php`, `Members.php`).
  - Member groups management (`MemberGroups.php`) and professions catalog (`Professions.php`).
  - Profile change requests with approval & history (`ProfileChanges.php`).
  - 7 departments, department admins, monthly participation score (`Departments.php`, `DepartmentAdmins.php`).
  - Bulk import of users, Mezmurs, and categories (`Import.php`).

### C. Mezmur, Categories, Lyrics, Audio & Offline Downloads
- **Implemented and verified:**
  - Hierarchical categories, search, recent/popular, Category of the Day (`Mezmurs.php`, `Categories.php`).
  - Lyrics with font scaling, time-synced LRC, and admin LRC maker (`lrc.dart`, `lrc_maker.dart`).
  - Background audio player (`just_audio`, `just_audio_background`), lock-screen controls, queue, shuffle, repeat, speed, sleep timer (`audio_player_service.dart`).
  - Favorites and offline downloads (lyrics always, audio/cover optional) (`favorites_service.dart`, `download_service.dart`, `LocalDb` `offline_mezmurs`).
  - YouTube link playback (`youtube_view.dart`) and public share links (`/m/{id}`).
  - Admin content management: drafts, publishing, audio/cover upload (`content_admin.dart`).
- **Implemented but not verified:**
  - `MediaMigration` batch audio conversion idempotency updates (uncommitted 2026-11-25; `testMediaMigrationAudioLimitCeiling` currently errors with `TypeError` on `resolveSafe(null)`).

### D. Offline Access & Synchronization
- **Implemented and verified:**
  - SQLite v6 offline store (`local_db.dart`) with `offline_mezmurs`, `sync_queue`, `reminders`, `favorites`, `book_favorites`, `cache`, and `directory`.
  - Background `OfflinePackService` (`offline_pack.dart`) caching member QR card, directory, assigned programs, and featured Mezmurs every 30 minutes.
  - AES-256-GCM sealed sync queue (`QueueSeal` in `sync_service.dart`) preserving offline queue on sign-out.
- **Partially implemented:**
  - Platform-wide offline support for all administrative screens (member attendance & borrowing offline are complete; broader admin offline remains partial).

### E. Sunday-School & Program Attendance
- **Implemented and verified:**
  - Flexible program scheduling (once, weekly, monthly, twice-monthly, Ethiopian calendar feast days, occurrence overrides, overlap check) (`Programs.php`, `Schedule.php`).
  - Full-screen Android program alarms & local notifications (`AlarmScheduler.kt`, `AlarmService.kt`, `alarm_screen.dart`).
  - HR-assigned single attendance taker per occurrence; opens 15 min before Start (`AttendanceSessions.php`).
  - QR scan & manual roster marking with mandatory digital signature (group exemptions supported); binary Present/Absent with elapsed seconds (`Attendance.php`).
  - Absence excuse requests, monthly/quarterly limits, admin cancel, post-closure corrections, offline capture + HR conflict review batches (`Permissions.php`, `Sync.php`, `attendance_management_screen.dart`).
- **Implemented but not verified:**
  - Past-program attendance error code alignment (`MasterFixesAttendanceBooksMediaSchedulingTest::testPastProgramAttendanceIsBlocked` currently fails: expected `PAST_PROGRAM_ATTENDANCE_BLOCKED`, got `MEMBER_NOT_EXPECTED`).

### F. Stage 1 Administrative Communication & Platform
- **Implemented and verified:**
  - In-app notification center (8 topics), FCM push (`Fcm.php`, `push_service.dart`), SMTP email (`Mailer.php`), Telegram linking (`Telegram.php`).
  - Admin broadcasts (`Broadcasts.php`, `Targeting.php`), notification delivery health (`/admin/notification-health`), banners & internal pages (`Promotions.php`).
  - In-app guidance system (`GuidanceService.php`, `guidance_catalog.dart`, `tour_engine.dart`).
  - Ethiopian calendar (13 months, JDN-based), 2,715 bilingual Amharic/English keys, light/dark themes, APK release management (`Releases.php`).
- **Implemented but not verified:**
  - iOS app (`ios/` configured, no build or App Store release verified).
  - Live production server state (`https://app.hersolan.pro` not probed during this read-only audit).

---

## Education Module Status (Hidden in Stage 1 — Planned for Stage 2)

> [!NOTE]
> Education is **excluded from the Stage 1 user experience**. The items below document what exists in source so it is not lost or re-invented during Stage 2.

- **Stage 1 Hiding Gaps (Partially implemented):**
  - `Settings::MODULES_POLICY_DEFAULT` still defaults `education_enabled => true`.
  - `AppNavigationDrawer` (`shell.dart:351`) shows the Education navigation tile unconditionally.
  - `AdminHomeScreen` (`admin_home.dart:132`) shows Education Management cards to permission holders/Super Admins without checking `moduleAccess.education`.
  - `ModuleGate::allows()` exempts `education.manage`, `education.register`, and `education.content` holders.
- **Implemented in Source (Stage 2):**
  - Academic years, terms, Grades 1–12 canonical structure, exclusive enrollment (`EduAcademicYears.php`, `248` `/edu` API routes).
  - Categories → subjects → units → lessons → direct course materials (`EduLearning.php`).
  - Assignments & submissions (`EduAssignments.php`), announcements (`EduAnnouncements.php`), quizzes with attempt limits & delayed results (`EduQuizzes.php`), marks workflow & scores hub (`EduMarks.php`, `EduScores.php`), student requests & complaints (`EduRequests.php`, `EduComplaints.php`), Seleda magazine (`EduMagazines.php`).
- **Not Implemented / Planned (Stage 2):**
  - Course outcomes & pass marks workflow, online retake exam UI, printable PDF certificates (awaiting signatory/wording decision D7).

---

## Other Extended Modules (In Source, Beyond Core Stage 1)

- **Library & Property (`Library.php`, `LibraryCirculation.php`, `Items.php`, `Borrowings.php`, `Fines.php`):** Digital encrypted book vault (`book_vault.dart`) and physical copy circulation (`LIB-xxx`). *Note: 2 unit tests in `EducationLibraryAndCatalogTest` currently fail against uncommitted 2026-11-25 changes.*
- **Projects & Department Chat (`app/Mz/Projects/*`, `Chat.php`):** Department projects, tasks, budgets, expenses, recognitions, and group/private chat.
- **Holiday Selection & Wedding Mezmur Services (`Selections.php`, `Weddings.php`, `Choir.php`):** 5-component configurable selection, reviews, overrides, daily choir eligibility. (Old 50/30/10/10 department criteria withdrawn 2026-10-15.)
- **Sinksar / Synaxarium (`Sinksar.php`, `Synaxarium.php`, Android AppWidgets):** Daily EOTC commemorations, narration player, and native Kotlin home-screen widgets.

---

## Automated Verification Snapshot (2026-11-26)

- **Flutter (`flutter test --no-pub`):** **320 passed, 12 skipped, 0 failed** (02:45).
- **Laravel Unit (`php vendor/bin/phpunit --testsuite Unit --no-coverage`):**
  - Default PHP `memory_limit` (128 MB): **Fatal OOM** in `masterminds/html5/src/HTML5/Parser/Scanner.php:351`.
  - With `-d memory_limit=512M`: **231 tests, 1,834 assertions → 227 passed, 3 failures, 1 error** (peak 150 MB).
- **Laravel Integration (`--testsuite Integration`):** Not executed (requires MySQL `mh_app_test`; skipped to preserve read-only audit rules).
