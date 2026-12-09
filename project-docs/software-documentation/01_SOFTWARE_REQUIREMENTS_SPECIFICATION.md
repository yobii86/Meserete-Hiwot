# 01 — Software Requirements Specification (SRS)

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38` (`mobile/mobile/pubspec.yaml`)  
**Document Purpose:** Specify the functional requirements, non-functional requirements, user roles, business rules, system constraints, and assumptions of the Mezmur Zemseretee Hiwot Sunday School Super-App based on the actual current implementation.

---

## 1. Application Overview and Business Objectives

**Mezmur Zemseretee Hiwot** (package `com.mezmur.zelideta`, API identifier `mezmur-zelideta-api`) is the unified digital platform for **Meserete Hiwot Sunday School, Debre Enqu St. Lideta Lemaryam Church (Ethiopian Orthodox Tewahedo Church)**.

### Business Objectives
1. **Hymnology & Liturgical Access:** Deliver searchable Amharic/Geez Mezmur lyrics (including time-synced LRC), background audio streaming/offline downloads, daily Sinksar (Synaxarium) commemorations, and Seleda monthly digital magazine issues.
2. **Member Identity & Organizational Governance:** Maintain encrypted demographic profiles, configurable Member IDs with QR codes, 7 departments, member groups, and granular 78-permission RBAC.
3. **Accountable Programs & Attendance:** Schedule Gregorian and Ethiopian-calendar events with native Android full-screen alarms, HR-assigned single attendance takers, mandatory digital signatures, and offline QR attendance capture with conflict review.
4. **Full-Cycle Sunday School Education:** Manage academic years, terms, Grades 1–12 canonical curriculum, classes, teacher assignments, units/lessons/direct materials, Google Classroom-style assignments, announcements, quizzes, marks workflows, report cards, student requests, and complaints.
5. **Library, Property, Finance & Collaboration:** Separate digital/physical book circulation (`books`, `library_copies`, `library_loans`) from general church property (`items`, `borrowings`, `property_requests`), track monthly Ethiopian-calendar contributions and receipts, run department projects/budgets/tasks, and provide department chat.

---

## 2. Scope and Boundaries

- **In Scope (Implemented in `1.5.3+38`):** All 33+ modules across Auth/Security, Members/Profiles/IDs, RBAC/Departments, Mezmur/Audio/Offline, Programs/Alarms/Attendance, Education (Academics, LMS, Assignments, Quizzes, Marks, Seleda Magazine), Digital/Physical Library, General Property/Fines, Contributions/Receipts, Projects/Chat, Choir/Holiday Selections/Weddings, Sinksar/Synaxarium, Notifications/Guidance, Reports/Exports, and System Administration.
- **Module Visibility Policy:** Both `mezmur_enabled` and `education_enabled` default to `true` in `Settings::MODULES_POLICY_DEFAULT` (`laravel/app/Mz/Services/Settings.php`). Every existing module—including Education—is active by default and documented without restriction.
- **Out of Scope in Current Implementation:** Online payment gateway processing (contributions are recorded manually and verified via uploaded bank receipts) and verified iOS App Store distribution (`ios/` is configured, unbuilt).

---

## 3. User Types and Roles

| Role / User Type | Identification in Source | Core Capabilities |
|---|---|---|
| **Ordinary Member** | `account_type = 'user'`, `permissions = {}` | Mezmur browsing/playback/downloads, favorites, programs/reminders, own QR card, attendance calendar, contributions/receipts, library borrowing, department chat, Education (when enrolled/enabled) |
| **Teacher / Instructor** | Assigned in `edu_course_teachers` | Author assigned course units/lessons/materials, publish announcements, create/grade assignments and quizzes, submit draft marks |
| **Attendance Taker** | Assigned in `program_attendance_takers` or `attendance_sessions` | Start/end assigned attendance session, scan member QR or mark manual roster, capture signatures (online or offline) |
| **Member Staff / Dept Lead** | `account_type = 'user'` with `permissions.isNotEmpty` | Retain all member features plus scoped admin tools (department participation, projects, chat moderation, property requests) |
| **Administrator** | `account_type = 'admin'` | Access permission-filtered Admin Panel (10 groups); multi-device login allowed |
| **High / Super Administrator** | `roleLevel >= 90` or `high_admin` / `super_admin` | Bypass granular UI `can()` checks (`AppUser::isSuperAdmin`), configure `modules.policy`, manage admins and roles |
| **System Authority** | `isSystem = true` (`system_authority`) | IP-allowlisted (`mz:system_auth`), TOTP-protected system console (`routes/api/system.php`), manage role permission catalogs |

---

## 4. Functional Requirements

| ID | Module | Requirement Summary | Source Reference |
|---|---|---|---|
| **FR-001** | **Authentication** | Users shall register with phone, full name, member group (excluding `children`), and a 4–6 digit PIN; login via phone/email + PIN with 5-attempt / 15-min lockout. | `AuthService.php`, `routes/api/auth.php` |
| **FR-002** | **Session & Device Governance** | Ordinary members (`account_type = user`) shall be bound to one trusted `device_id`; admins support multi-device sessions with remote revocation. | `Middleware.php`, `Sessions.php` |
| **FR-003** | **PIN Recovery** | Users shall reset forgotten PINs via a 6-digit OTP sent through linked Telegram or SMTP email. | `AuthService::forgotPassword/resetPassword` |
| **FR-004** | **Member Profiles & IDs** | System shall encrypt sensitive profile fields (`EncryptedColumns`), generate formatted Member IDs (`መ/ሕ/ወ/...`) with QR codes, and process profile change requests. | `MemberProfile.php`, `MemberIds.php`, `ProfileChanges.php` |
| **FR-005** | **RBAC & Departments** | System shall enforce **78** granular permissions across roles, direct user grants, and explicit revocations, alongside 7 departments and monthly participation scores. | `Catalog.php`, `Admins.php`, `Departments.php` |
| **FR-006** | **Mezmur Catalog & Playback** | Members shall browse hierarchical categories, search lyrics/titles, play background audio (`just_audio`), view LRC synced lyrics, watch YouTube links, and share `/m/{id}` links. | `Mezmurs.php`, `Categories.php`, `audio_player_service.dart` |
| **FR-007** | **Favorites & Offline Vault** | Members shall favorite Mezmurs and download lyrics + optional audio/covers to SQLite (`offline_mezmurs`) for offline playback. | `favorites_service.dart`, `download_service.dart` |
| **FR-008** | **Offline Pack & Sync** | App shall refresh offline directory/programs/QR card every 30 min (`OfflinePackService`) and replay AES-256-GCM sealed mutations (`SyncService`) via `POST /api/v1/sync`. | `offline_pack.dart`, `sync_service.dart`, `Sync.php` |
| **FR-009** | **Programs & Alarms** | Admins shall schedule once/weekly/monthly/twice-monthly/Ethiopian feast programs with overlap warnings; members receive reminders and Android full-screen alarms. | `Programs.php`, `Schedule.php`, `AlarmScheduler.kt` |
| **FR-010** | **Sunday-School Attendance** | One HR-assigned taker per occurrence shall open/close sessions (15 min prior), record binary Present/Absent + elapsed seconds with digital signatures, and sync offline batches. | `Attendance.php`, `AttendanceSessions.php`, `Permissions.php` |
| **FR-011** | **Education Academics** | Admins shall manage academic years, terms, Grades 1–12 (`edu_levels`), exclusive class enrollments, schedules, and teacher assignments. | `EduAcademicYears.php`, `Edu.php`, `EduRegistration.php` |
| **FR-012** | **Curriculum & Learning** | Teachers/content admins shall author categories, subjects, units, lessons, and direct course/grade materials; students access via 5-tier `EduLearning::canOpen`. | `EduLearning.php`, `EduDashboard.php` |
| **FR-013** | **Assignments & Announcements** | Teachers shall publish class-scoped announcements and assignments with file attachments, deadlines, submissions, versioning, and graded feedback. | `EduAssignments.php`, `EduAnnouncements.php` |
| **FR-014** | **Quizzes, Marks & Reports** | Teachers shall create direct/bank quizzes with attempt limits and delayed results, grade short answers, and submit marks through approval to published report cards. | `EduQuizzes.php`, `EduMarks.php`, `EduScores.php`, `EduReportCard.php` |
| **FR-015** | **Digital & Physical Library** | System shall maintain `books`, encrypted offline `BookVault`, physical copy barcodes (`LIB-xxx`), checkout/return/renewal circulation, and member borrow requests. | `Library.php`, `LibraryCirculation.php`, `book_vault.dart` |
| **FR-016** | **Seleda Magazine & Sinksar** | System shall publish monthly Seleda PDF issues + quizzes, and daily EOTC Sinksar saints/fasting entries with narration audio and Android AppWidgets. | `EduMagazines.php`, `Sinksar.php`, `Synaxarium.php` |
| **FR-017** | **Property, Contributions, Projects, Choir & Comms** | System shall manage church property & fines, monthly contribution receipts, department projects/budgets/chat, holiday choir selections/weddings, 8-topic notifications, broadcasts, guidance, and 16 audited exports. | `Items.php`, `Payments.php`, `Projects/*`, `Selections.php`, `Notifications.php`, `ReportExport.php` |

---

## 5. Non-Functional Requirements

| ID | Category | Requirement | Implementation Evidence |
|---|---|---|---|
| **NFR-001** | **Security (At Rest)** | Sensitive PII columns shall be encrypted with AES-256-GCM (`MZ-Seal`) and searched via HMAC-SHA256 blind indexes (`phone_bidx`). | `Seal.php`, `DataEncryptor.php`, `EncryptedColumns.php` |
| **NFR-002** | **Security (Transport & Auth)** | Passwords/PINs hashed with Bcrypt (12 rounds); access JWTs expire in 15m (`JWT_ACCESS_TTL`); refresh tokens never time out (`JWT_REFRESH_TTL_DAYS=0`); HSTS/CSP headers enforced. | `Passwords.php`, `Tokens.php`, `SecurityHeaders.php` |
| **NFR-003** | **Rate Limiting** | API shall enforce IP rate limits: global `300/min`, `auth` `30/15m`, `reset` `10/h`, `system` `10/15m`. | `Throttle.php` |
| **NFR-004** | **Localization** | UI shall support Amharic and English with full key parity (**2,715** keys in `app_am.arb` and `app_en.arb`), Ethiopic typography, and 13-month Ethiopian calendar. | `app_en.arb`, `app_am.arb`, `Ethiopian.php` |
| **NFR-005** | **Availability & Hosting** | Background tasks shall run without requiring external queue daemons via terminating HTTP ticks (`Jobs::tick()`) and MySQL named locks (`Locks::named`). | `Jobs.php`, `Locks.php` |
| **NFR-006** | **WAF Resilience** | Mobile/Web clients shall solve Imunify360 WebShield challenges automatically without failing user requests. | `imunify_solver.dart` |

---

## 6. Business Rules, Constraints, Dependencies & Assumptions

- **Single Attendance Taker Rule:** Exactly one HR-assigned user may take attendance per program occurrence; takers cannot mark themselves.
- **Binary Attendance Rule:** Subjective "late" marking is removed (`LATE_REMOVED`); system records Present/Absent and exact elapsed seconds since session start.
- **No Destructive Schema Changes:** Historical tables (`edu_question_banks`, `edu_quiz_draws`, `edu_attendance`) must be preserved across migrations.
- **Known Constraints & Limitations:** Shared cPanel hosting limits synchronous media conversion batches (`limit <= 2` for audio in `MediaMigration`); default PHP 128 MB memory limit is insufficient for Dompdf HTML parsing in unit tests (requires `>= 512M` or memory optimization).
- **Dependencies:** PHP `^8.2` (`8.3.29`), Laravel `^12.0`, `dompdf/dompdf: ^3.1`, Flutter `3.44.1` / Dart `3.12.1`, Firebase (`firebase_core`, `firebase_messaging`), `just_audio`, `sqflite`, `pdfrx`, and optional `ffmpeg` on server.
