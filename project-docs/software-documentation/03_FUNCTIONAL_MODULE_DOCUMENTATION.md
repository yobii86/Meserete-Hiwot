# 03 — Complete Functional Module Documentation

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Document Purpose:** Comprehensive module-by-module reference covering all **33+ functional areas** in the actual codebase—including purpose, capabilities, roles/permissions, screens, user & admin workflows, validation, backend services, database tables, APIs, notifications, offline support, dependencies, status, and known limitations.

---

## Module 1: Authentication, Sessions & Security
1. **Purpose & Overview:** Authenticate members, staff, and administrators; enforce device binding; govern active sessions and PIN recovery.
2. **Features & Capabilities:** Phone/email + 4/6-digit PIN login; registration with profile; 5-failure/15-min lockout; 15m JWT access + non-expiring rotating refresh tokens; 1 trusted device per member, multi-device for admins; 6-digit Telegram/email PIN reset; biometric app lock; Android `FLAG_SECURE`.
3. **User Types & Permissions:** Public (`/auth/*`); authenticated (`mz`); admin device/session management (`users.reset_device`, `admins.manage`).
4. **Screens & Navigation:** `LoginScreen` (`/login`), `RegisterScreen` (`/register`), `ForgotPasswordScreen` (`/forgot`), `ChangePasswordScreen` (`/change-password`, `/settings/password`), `SessionsScreen` (`/settings/sessions`), `SystemLoginScreen` (`/system-login`).
5. **User Workflows:** Register → enter PIN → Login → forced PIN change if flagged → Hub (`/hub`) or direct module home if only one module enabled.
6. **Administrative Workflows:** Admins reset user devices (`POST /users/{id}/reset-device`), force logout (`POST /users/{id}/force-logout`), or reset passwords (`POST /users/{id}/reset-password`).
7. **Business Rules & Validation:** `V::pin()` enforces 4 or 6 numeric digits; `children` member group is blocked from self-registration login (`INVALID_MEMBER_GROUP`).
8. **Backend Implementation:** `AuthService.php`, `Sessions.php`, `Tokens.php`, `Passwords.php`, `Totp.php`, `Middleware.php`.
9. **Database Entities:** `users`, `refresh_tokens`, `revoked_access_tokens`, `password_resets`, `device_history`.
10. **API Integration:** 8 `/api/v1/auth/*` routes, `/me/sessions/*` (4 routes), `/system/auth/*` (2 routes).
11. **Notifications & Background Tasks:** OTP dispatch via `Telegram.php` / `Mailer.php`; audit logging on failures/revocations.
12. **Offline Behavior:** JWT/refresh tokens persisted in `FlutterSecureStorage`; offline sessions stay valid; `sync_queue` kept on sign-out unless explicitly discarded.
13. **Dependencies:** Core dependency for all authenticated modules.
14. **Current Status:** **IMPLEMENTED AND TESTED**.
15. **Known Limitations:** Biometric lock relies on OS-enrolled biometrics (`local_auth`).

---

## Module 2: Member Registration, Profiles & Digital Identification
1. **Purpose & Overview:** Maintain encrypted Sunday-school member demographics, formatted Member IDs, QR identity cards, member groups, and professions.
2. **Features & Capabilities:** Encrypted 36-column `member_profiles`; configurable Member ID prefixes (`መ/ሕ/ወ/...`); digital QR ID card; `member_groups` (`children`, `youth_adult`, `married`, custom); profile change requests with approval history; professions catalog; bulk XLSX/CSV import.
3. **User Types & Permissions:** Members (`/me/*`); Admins (`users.view`, `users.create`, `users.update`, `users.disable`, `member_id.configure`, `member_groups.manage`).
4. **Screens & Navigation:** `MyDataScreen` (`/settings/me`), `ProfileScreen` (`/settings/profile`), `UsersAdminScreen` (`/admin/users`), `UserDetailAdminScreen` (`/admin/users/:id`), `ChangeRequestsScreen` (`/admin/change-requests`), `MemberIdFormatScreen` (`/admin/member-ids`), `MemberGroupsScreen` (`/admin/member-groups`), `ImportScreen` (`/admin/import`).
5. **User Workflows:** Member opens `/settings/me` to display QR ID card or `/settings/profile` to update profile / submit name-phone change request.
6. **Administrative Workflows:** Create/edit/disable members, approve/reject change requests, configure ID prefixes, run dry-run/live bulk XLSX/CSV imports.
7. **Business Rules & Validation:** `EncryptedColumns.php` seals sensitive columns (`MZ-Seal`); `phone_bidx` enables encrypted phone lookups.
8. **Backend Implementation:** `Users.php`, `UserAdmin.php`, `Members.php`, `MemberProfile.php`, `MemberIds.php`, `MemberGroups.php`, `ProfileChanges.php`, `Professions.php`, `Import.php`.
9. **Database Entities:** `users`, `member_profiles`, `profile_change_requests`, `profile_change_history`, `member_groups`, `professions`, `id_sequences`.
10. **API Integration:** `/users/*` (16), `/me/card`, `/me/profile`, `/me/change-request*`, `/member-groups/*` (4), `/member-ids/format` (2), `/members/{uuid}`, `/professions/*` (2), `/admin/professions/*` (4), `/import/*` (2).
11. **Notifications & Background Tasks:** Notifications on change-request approval/rejection.
12. **Offline Behavior:** `pack:my_card` cached in `LocalDb`; staff `directory` table caches member QR UUIDs, names, and avatars.
13. **Dependencies:** Auth, Attendance, Library, Choir, Education.
14. **Current Status:** **IMPLEMENTED AND TESTED**.
15. **Known Limitations:** None major identified.

---

## Module 3: Roles, Departments & Permissions (RBAC)
1. **Purpose & Overview:** Govern least-privilege access across all modules and 7 church departments.
2. **Features & Capabilities:** **78** granular permissions (`Catalog::DEFINITIONS`); role hierarchy levels; direct grants (`user_permissions`) and explicit revocations (`user_permission_revocations`); 7 departments with leads and monthly participation scores; hidden `system_authority` console.
3. **User Types & Permissions:** `admins.view`, `admins.manage`, `departments.manage`, `hr.manage`, `mz:system_auth`.
4. **Screens & Navigation:** `AdminsScreen` (`/admin/admins`), `AdminEditorScreen` (`/admin/admins/:id`), `RolesScreen` (`/admin/roles`), `DepartmentsScreen` (`/admin/departments`), `SystemConsole`.
5. **User Workflows:** Members view their department memberships and participation.
6. **Administrative Workflows:** Promote members to admin, assign roles/per-user overrides, assign department admins, record monthly department participation scores (`Departments::saveParticipation`).
7. **Business Rules & Validation:** `isSuperAdmin` activates at `roleLevel >= 90` or `high_admin`/`super_admin`/`system_authority`. Denied checks log `AUTHZ_DENIED` in `audit_logs`.
8. **Backend Implementation:** `Catalog.php`, `Admins.php`, `Holders.php`, `AuthContext.php`, `Departments.php`, `DepartmentAdmins.php`.
9. **Database Entities:** `roles`, `permissions`, `role_permissions`, `user_permissions`, `user_permission_revocations`, `departments`, `user_departments`, `department_admins`, `department_participation`, `department_participation_history`.
10. **API Integration:** `/admins/*` (12), `/departments/*` (15), `/system/*` (6).
11. **Notifications & Background Tasks:** Security events recorded in `audit_logs`.
12. **Offline Behavior:** Permissions serialized on session user; offline cache records `perm_hash` and `required_perm`.
13. **Dependencies:** All admin and department-scoped modules.
14. **Current Status:** **IMPLEMENTED AND TESTED**.
15. **Known Limitations:** Permission keys must be manually kept in sync between `Catalog.php` and `Perm` in `admin.dart`.

---

## Module 4: Mezmur, Categories, Lyrics, Audio, Favorites & Downloads
1. **Purpose & Overview:** Deliver Ethiopian Orthodox hymn lyrics, time-synced LRC, background audio playback, favorites, and offline downloads.
2. **Features & Capabilities:** Hierarchical categories + Category of the Day; real-time search; resizable lyrics + LRC auto-scroll + admin LRC maker; `just_audio` background playback with lock-screen controls, queue, shuffle, repeat, speed (0.5x–2.0x), sleep timer; YouTube playback; `/m/{id}` web share links; drafts/publishing; media WebP/audio migration.

```mermaid
flowchart LR
    Browse["Browse /home or /home/categories"] --> Open["Open MezmurScreen (/home/mezmur/:id)"]
    Open --> CheckOffline{"Downloaded in\noffline_mezmurs?"}
    CheckOffline -- Yes --> LocalPlay["Play local audio_path +\nlocal lyrics/LRC"]
    CheckOffline -- No --> Stream["Stream /mezmurs/{id}/stream.mp3\nvia just_audio"]
    Open --> Fav["Toggle Favorite -> sync_queue"]
    Open --> DL["DownloadManager -> Save JSON + Audio/Cover"]
```

3. **User Types & Permissions:** Members (read/stream/favorite/download); Content Admins (`mezmurs.view`, `mezmurs.create`, `mezmurs.update`, `mezmurs.delete`, `categories.manage`).
4. **Screens & Navigation:** `HomeScreen` (`/home`), `MezmurCategoriesScreen` (`/home/categories`), `CategoryScreen` (`/home/category/:id`), `MezmurScreen` (`/home/mezmur/:id`), `SearchScreen` (`/home/search`), `NowPlayingScreen` (`/player`), `LibraryScreen` (`/library`), `MezmursAdminScreen` (`/admin/mezmurs`), `MezmurEditorScreen`, `LrcMakerScreen`, `CategoriesAdminScreen` (`/admin/categories`), `MediaMigrationAdminScreen` (`/admin/media-migration`).
5. **User Workflows:** Browse → Select hymn → Play in `MiniPlayer`/`NowPlayingScreen` or download to `LibraryScreen` (`/library?tab=downloads`).
6. **Administrative Workflows:** Create/publish Mezmurs, upload audio/covers, stamp LRC lyrics, bulk-assign categories, run media migration batches.
7. **Business Rules & Validation:** Max audio 40 MB, max image 5 MB (`config/mz.php`); YouTube links validated to `youtube.com`/`youtu.be`.
8. **Backend Implementation:** `Mezmurs.php`, `Categories.php`, `MediaProcessing.php`, `MediaMigration.php`.
9. **Database Entities:** `mezmurs`, `categories`, `tags`, `mezmur_tags`, `favorites`, `downloads`, `user_preferred_categories`, `media_conversions`.
10. **API Integration:** `/mezmurs/*` (17), `/categories/*` (10), `/favorites/*` (3), `/downloads/*` (3), `/home` (1), `/admin/media-migration/*` (5).
11. **Notifications & Background Tasks:** `OfflinePackService` auto-downloads featured Mezmurs.
12. **Offline Behavior:** Lyrics always saved on download; audio/cover saved per user preferences; favorites/downloads queue in `sync_queue`.
13. **Dependencies:** OfflinePack, SyncService, Choir/Selections.
14. **Current Status:** Mezmur/Audio/LRC/Downloads: **IMPLEMENTED AND TESTED**; MediaMigration: **IMPLEMENTED, NOT FULLY VERIFIED** (1 Unit `TypeError` in `MediaMigration::resolveSafe(null)`).
15. **Known Limitations:** Synchronous audio conversion capped at `limit <= 2` to prevent HTTP timeouts; uncommitted 2026-11-25 `MediaMigration.php` change fails `testMediaMigrationAudioLimitCeiling`.

---

## Module 5: Offline Access & Synchronization
1. **Purpose & Overview:** Ensure uninterrupted offline access to hymns, QR cards, reminders, attendance taking, and library circulation.
2. **Features & Capabilities:** SQLite v6 (`LocalDb`), 30-min `OfflinePackService`, AES-256-GCM `QueueSeal`, idempotent `POST /api/v1/sync`, conflict review queues.
3. **User Types & Permissions:** All authenticated users; staff receive directory & program/item packs.
4. **Screens & Navigation:** `OfflineBanner`, `SyncStatusSheet`, `AttendanceConflictsScreen` (`/admin/attendance/conflicts`).
5. **User & Admin Workflows:** Actions taken offline queue locally and replay on reconnect; HR resolves conflicting attendance batches in `/admin/attendance/conflicts`.
6. **Business Rules & Validation:** Every queued op uses UUID `op_id` deduplicated via `sync_receipts`; server copy wins on conflict and routes held attendance to HR review.
7. **Backend Implementation:** `OfflinePack.php`, `Sync.php`, `AttendanceSessions.php`, `LibraryCirculation.php`.
8. **Database Entities:** Server: `sync_receipts`, `attendance_sync_conflicts`, `library_sync_conflicts`. Client SQLite: `offline_mezmurs`, `sync_queue`, `reminders`, `favorites`, `book_favorites`, `cache`, `directory`.
9. **API Integration:** `GET /offline/pack`, `POST /sync`, `GET/POST /attendance/sync-conflicts/*`, `GET/POST /library/circulation/conflicts/*`.
10. **Notifications & Background Tasks:** 30-min periodic pack refresh.
11. **Offline Behavior:** Core offline engine.
12. **Dependencies:** Mezmur, Attendance, Library, Reminders, Projects.
13. **Current Status:** **IMPLEMENTED AND TESTED** (General admin CRUD offline: **PARTIALLY IMPLEMENTED**).
14. **Known Limitations:** Broad offline editing for general admin panels outside attendance/borrowing is partial.

---

## Module 6: Programs, Events, Scheduling, Alarms & Reminders
1. **Purpose & Overview:** Manage church programs and class schedules across Gregorian and Ethiopian calendars with reminders and Android lock-screen alarms.
2. **Features & Capabilities:** Once, weekly, monthly, twice-monthly, and Ethiopian feast schedules; overlap warning (`check-overlap`); occurrence overrides (cancel/reschedule); member-group targeting; mandatory reminders; native Android `AlarmManager` alarms.
3. **User Types & Permissions:** Members (view/register/reminders); Admins (`programs.manage`, `program_categories.manage`, `programs.reminders_enforce`).
4. **Screens & Navigation:** `ProgramsScreen` (`/programs`), `UnifiedCalendarScreen` (`/programs/calendar`, `/admin/programs/calendar`), `ProgramDetailScreen` (`/programs/:id`), `AlarmScreen` (`/alarm/:id`), `RemindersManagementScreen` (`/settings/reminders`), `ProgramsAdminScreen` (`/admin/programs`), `ProgramEditorScreen`, `ProgramCategoriesAdminScreen`.
5. **User & Admin Workflows:** Members browse calendar, open program details, set reminders/excuses; Admins create recurring series, check overlaps, assign participants/takers.
6. **Business Rules & Validation:** Overlap detection is non-blocking; mandatory reminders prevent user opt-out.
7. **Backend Implementation:** `Programs.php`, `Schedule.php`, `ProgramSchemas.php`, `Reminders.php`, `Ethiopian.php`, `EthiopianCalendar.php`.
8. **Database Entities:** `programs`, `program_categories`, `program_participants`, `program_occurrence_overrides`, `program_reminder_choices`, `reminders`, `program_edu_courses`, `program_edu_classes`.
9. **API Integration:** `/programs/*` (48 routes), `/reminders/*` (4 routes).
10. **Notifications & Background Tasks:** `programs:reminders` job (300s); Android `AlarmScheduler.kt` / `AlarmService.kt`.
11. **Offline Behavior:** Assigned programs cached in `OfflinePackService`; reminders local-first.
12. **Dependencies:** Attendance, Education, Choir, Notifications.
13. **Current Status:** **IMPLEMENTED AND TESTED**.
14. **Known Limitations:** Full-screen wake alarms are Android-native only.

---

## Module 7: Sunday-School & Program Attendance
1. **Purpose & Overview:** Provide accountable attendance tracking with single-taker enforcement, digital signatures, excuse limits, and offline sync.
2. **Features & Capabilities:** Single HR-assigned taker per occurrence; opens 15m prior; QR scan + manual roster; binary Present/Absent + elapsed seconds (no `late`); mandatory digital signature (group exemptions); excuse requests + admin cancel; post-closure corrections; 4-view `AttendanceManagementScreen`; HR conflict batch resolution.

```mermaid
flowchart TB
    Assign["HR assigns 1 taker\n(attendance.assign)"] --> Open["Taker starts session\n(<=15m before start)"]
    Open --> Mode{"Online or Offline?"}
    Mode -- Online --> Mark["QR Scan / Manual + Signature\nPUT /programs/{id}/attendance/{uid}"]
    Mode -- Offline --> SealQ["AES-256-GCM Queue\n(attendance.record)"]
    SealQ --> Sync["POST /sync on reconnect"]
    Sync -- Conflict --> Batch["HR Review Queue\n(/admin/attendance/conflicts)"]
    Open --> Close["Session End / Auto-Close (60s job)"]
```

3. **User Types & Permissions:** `attendance.manage`, `attendance.view`, `attendance.assign`, `attendance.configure`, `attendance.close`, `attendance.override`, `attendance.reports`, `attendance.correction.request`, `attendance.correction.approve`.
4. **Screens & Navigation:** `AttendanceManagementScreen` (`/admin/attendance`), `AttendanceRosterScreen` (`/admin/programs/:id/attendance`), `AttendanceTake`, `AttendanceCorrectionsScreen` (`/admin/attendance/corrections`), `AttendanceSignaturePolicyScreen` (`/admin/attendance/rules`), `AttendanceConflictsScreen` (`/admin/attendance/conflicts`), `PermissionRequestsScreen` (`/admin/permissions`), `AttendanceCalendarScreen` (`/settings/attendance`).
5. **User & Admin Workflows:** Taker starts session → scans QR / marks roster + captures signature → ends session. Members check `/settings/attendance` or submit excuses on `/programs/:id`.
6. **Business Rules & Validation:** Only assigned taker can record; taker cannot mark self; corrections require secondary review. Legacy `edu_attendance` frozen (`HTTP 410`).
7. **Backend Implementation:** `Attendance.php`, `AttendanceSessions.php`, `Permissions.php`, `EduAttendance.php`.
8. **Database Entities:** `attendance`, `attendance_sessions`, `attendance_signatures`, `attendance_closures`, `attendance_corrections`, `attendance_sync_conflicts`, `program_attendance_takers`, `permission_requests`, `attendance_edu_classes`.
9. **API Integration:** `/attendance/*` (16), `/permissions/*` (6), `/programs/{id}/attendance*`.
10. **Notifications & Background Tasks:** `attendance:auto-close` job (60s).
11. **Offline Behavior:** Full offline capture + encrypted signatures + HR conflict queue.
12. **Dependencies:** Programs, Members, OfflinePack, Choir.
13. **Current Status:** **IMPLEMENTED, NOT FULLY VERIFIED** (1 Laravel Unit failure: `testPastProgramAttendanceIsBlocked` returns `MEMBER_NOT_EXPECTED` instead of `PAST_PROGRAM_ATTENDANCE_BLOCKED`).
14. **Known Limitations:** Past-program error code mismatch in Unit test.

---

## Module 8: Education Management (Academics, Curriculum, Assignments, Quizzes & Marks)
1. **Purpose & Overview:** Full-cycle Christian education platform covering Grades 1–12 across regular and distance streams.
2. **Features & Capabilities:**
   - **Academic Years, Terms, Grades 1–12 & Classes:** Singleton active year, non-overlapping terms, 12 canonical `edu_levels`, exclusive enrollment, course offerings, class schedules, teacher assignments (`edu_course_teachers`).
   - **Curriculum & Learning Materials:** Categories → subjects → units → lessons → materials + direct course/grade materials (nullable `lesson_id`), featured banner, 5-tier strict curriculum access gate (`EduLearning::canOpen`), user-versioned dashboard cache (`EduDashboard::forUser` + `Cache::lock`).
   - **Assignments & Announcements:** Class/course announcements; assignments with deadlines, file attachments, student submissions + versioning, grading & feedback.
   - **Quizzes, Exams, Marks & Student Services:** Direct quizzes + legacy question banks, 4 question types, timer, attempt limits, delayed result release, manual short-answer grading, marks approval (`draft` → `submitted` → `approved`/`rejected` → `published` + amendments), student scores hub, report cards (JSON/PDF), requests & complaints (`EC-YYYY-NNNNNN`).

```mermaid
flowchart LR
    Admin["Edu Admin\n(Year, Grades 1-12, Classes, Teachers)"] --> Enroll["Exclusive Class Enrollment"]
    Enroll --> Learn["5-Tier Gate: EduLearning::canOpen\n(Units, Lessons, Direct Materials)"]
    Learn --> Work["Assignments, Announcements & Quizzes"]
    Work --> Grade["Teacher Grading & Draft Marks"]
    Grade --> Review["Edu Admin Review -> Publish"]
    Review --> Report["Student Scores Hub & Report Card PDF"]
```

3. **User Types & Permissions:** 17 `education.*` permissions (`education.manage`, `education.view`, `education.register`, `education.content`, `education.classes`, `education.curriculum`, `education.lessons`, `education.materials`, `education.materials_approve`, `education.quizzes`, `education.exams`, `education.assessments`, `education.marks`, `education.attendance_view`, `education.settings`, `education.reports`, `education.certify`).
4. **Screens & Navigation:** `EduHomeScreen` (`/edu`), `EduLearnScreen` (`/edu/learn`), `EduClassesScreen` (`/edu/classes`), `EduProgressScreen` (`/edu/progress`), `EduMoreScreen` (`/edu/more`), `EduStudentScoresView` (`/edu/my-scores`), `EduAssignmentsScreen`, `EduAnnouncementsScreen`, `EduQuizScreen`, `EduSelfServiceScreen`, plus admin screens (`/edu/manage`, `/edu/courses`, `/edu/registrations`, `/edu/content`, `/edu/admin/grades`, `/edu/admin/quizzes`, `/edu/admin/scores`, `/edu/admin/attendance`, `/edu/review`).
5. **Business Rules & Validation:** `ModuleGate` gates all `/edu/*` endpoints (`mz.module:education`, enabled by default); `EduLearning::canOpen()` enforces 5-tier access unless `EDU_STRICT_CURRICULUM_GATE=false`.
6. **Backend Implementation:** 19 `Edu*` service classes (`Edu.php`, `EduAcademicYears.php`, `EduLearning.php`, `EduTeachers.php`, `EduRegistration.php`, `EduDashboard.php`, `EduAssignments.php`, `EduAnnouncements.php`, `EduQuizzes.php`, `EduMarks.php`, `EduScores.php`, `EduReportCard.php`, `EduRequests.php`, `EduComplaints.php`, `EduJourney.php`, `EduOutcomes.php`, `EduRetakes.php`, `EduCertificates.php`, `EduCurriculumImport.php`).
7. **Database Entities:** 42 `edu_*` tables (plus `program_edu_courses`, `program_edu_classes`, `attendance_edu_classes`).
8. **API Integration:** **248** `/api/v1/edu/*` routes + `/api/v1/certificates/verify/{code}`.
9. **Notifications & Background Tasks:** Push/in-app notifications on assignments, announcements, quiz results, marks publication.
10. **Offline Behavior:** `edu.lesson.complete` queued via `SyncService`.
11. **Dependencies:** Auth, Programs/Attendance (unified class attendance), Library, Notifications.
12. **Current Status:** Core LMS/Academics/Assignments/Announcements/Quizzes/Marks: **IMPLEMENTED AND TESTED**; Outcomes/Retakes UI & Printable Certificates: **PARTIALLY IMPLEMENTED**.
13. **Known Limitations:** Course outcomes/retake UI and printable certificate templates await leadership rules (D7/D8); legacy `edu_question_banks` & `edu_quiz_draws` preserved for historical attempts.

---

## Module 9: Digital & Physical Library, Book Borrowing, Circulation & Fines
1. **Purpose & Overview:** Manage digital spiritual books (PDF/EPUB + audio narration) and physical book circulation separately from general property.
2. **Features & Capabilities:** Dedicated `books` catalog & `library_categories`; encrypted offline `BookVault`; reading progress & favorites; physical copy barcode tracking (`LIB-xxx` in `library_copies`); checkout/return/overdue tracking (`library_loans`); member borrow requests (`library_requests`).
3. **User Types & Permissions:** Members (browse/download/request); Librarians (`library.circulate`, `borrowing.manage`, `items.manage`, `education.manage`, `fines.manage`).
4. **Screens & Navigation:** `LibraryBooksScreen` (`/edu/library`), `BookDetailScreen`, `MyBorrowedBooksScreen` (`/edu/my-books`), `LibraryCirculationScreen` (`/admin/library/circulation`, `/edu/circulation`), `LibraryRequestsAdminScreen` (`/admin/library-requests`, `/edu/library-requests`), `EduBookCatalogScreen` (`/edu/admin/catalog`).

```mermaid
flowchart LR
    Member["Member views /edu/library"] --> Type{"Digital or Physical?"}
    Type -- Digital --> Vault["Download PDF -> BookVault\nEncrypted Offline Reader"]
    Type -- Physical --> Req["POST /library/books/{id}/request"]
    Req --> LibApprove["Librarian Approves / Issues Copy (LIB-xxx)\n+ Digital Signature"]
    LibApprove --> Return["Return Copy -> Condition & Fines Check"]
```

5. **Backend Implementation:** `Library.php`, `LibraryCirculation.php`, `Fines.php`.
6. **Database Entities:** `books`, `library_categories`, `library_copies`, `library_loans`, `library_requests`, `library_favorites`, `library_progress`, `library_sync_conflicts`, `pdf_document_pages`.
7. **API Integration:** **45** `/api/v1/library/*` routes + `/api/v1/pdf/*` (3).
8. **Notifications & Background Tasks:** `borrowings:reminders` (1800s), `fines:recalculate` (`00:30`).
9. **Offline Behavior:** `book_favorites` in `LocalDb`, `BookVault` encrypted local PDFs, `library.*` ops in `sync_queue`.
10. **Current Status:** **IMPLEMENTED, NOT FULLY VERIFIED** (2 Laravel Unit failures in `EducationLibraryAndCatalogTest` against uncommitted 2026-11-25 changes).
11. **Known Limitations:** Active physical-copy deletion and copy count tests currently fail in Unit suite.

---

## Module 10: ሰሌዳ (Seleda) Magazine
1. **Purpose & Overview:** Publish monthly church magazines with PDF reading and issue comprehension quizzes.
2. **Screens & Navigation:** `EduMagazinesListScreen` (`/edu/magazines`), `EduMagazineDetailScreen` (`/edu/magazine/:id`), `EduMagazinesAdminScreen` (`/edu/admin/magazines`).
3. **Backend, DB & APIs:** `EduMagazines.php`, `edu_magazines`, `edu_quizzes`, 13 `/edu/magazines*` routes.
4. **Current Status:** **IMPLEMENTED AND TESTED**.

---

## Module 11: Sinksar (Synaxarium)
1. **Purpose & Overview:** Daily EOTC saint commemorations, fasting rules, narration player, and native Android home-screen AppWidgets.
2. **Screens & Navigation:** `HolyDayBanner`, `SinksarScreen` (`/sinksar`, `/sinksar/:date`), `SinksarCompactWidgetProvider.kt`, `SinksarExpandedWidgetProvider.kt`.
3. **Backend, DB & APIs:** `Sinksar.php`, `Synaxarium.php`, `ImportSynaxarium.php`, `RefreshSinksar.php`; `sinksar_daily`, `sinksar_narratives`, `synaxarium_*` (5 tables); `/sinksar/*` (5), `/synaxarium/*` (6). Daily refresh job at `00:05`.
4. **Current Status:** **IMPLEMENTED, NOT FULLY VERIFIED** (uncommitted 2026-11-25 Synaxarium cleanup migration).

---

## Module 12: General Property, Contributions, Projects, Chat, Choir, Comms & Reports
- **General Property & Fines (`Items.php`, `Borrowings.php`, `PropertyRequests.php`, `Fines.php`):** Inventory (`items`, `item_categories`), direct/bulk borrowing (`borrowings`, `borrowing_batches`, `borrowing_signatures`), department requests (`property_requests`). **42** routes (`/items/*`, `/borrowings/*`, `/fines/*`, `/property-requests/*`). Status: **IMPLEMENTED AND TESTED**.
- **Monthly Contributions (`Payments.php`, `ContributionReceipts.php`):** Ethiopian-month payments, student/worker rates (`payment_rates`), member bank-slip uploads (`contribution_receipts`), admin receipt review (`/admin/receipt-review`, `/admin/payments`). **24** routes (`/payments/*`, `/org/contribution-receipts/*`, `/me/payments*`). Status: **IMPLEMENTED AND TESTED**.
- **Projects & Department Chat (`app/Mz/Projects/*`, `Chat.php`):** Projects, milestones, tasks, timesheets, budgets/expenses/adjustments, issues, suggestions, recognitions, group & private chat + Task Bot. **61** routes (`/projects/*`, `/chat/*`). Status: **IMPLEMENTED AND TESTED**.
- **Choir & Holiday Selections (`Selections.php`, `Choir.php`, `Weddings.php`):** 5-component weighted selections, reviews, overrides, daily `choir:eligibility` job (`02:15`), wedding services. **29** routes (`/selections/*`, `/weddings/*`, `/choir/*`). *(Old 50/30/10/10 department criteria withdrawn 2026-10-15.)* Status: **IMPLEMENTED AND TESTED**.
- **Notifications, Banners, Pages & Guidance (`Notifications.php`, `Broadcasts.php`, `Promotions.php`, `GuidanceService.php`):** 8-topic notification center, FCM push, SMTP email, Telegram bot, broadcasts, notification health, Hub banners, internal pages, interactive tour engine (`TourCatalog`). **39** routes. Status: **IMPLEMENTED AND TESTED**.

```mermaid
flowchart LR
    Admin["Broadcast / Event"] --> NotifSvc["Notifications.php"]
    NotifSvc --> Prefs{"Check User Topic\nPreferences"}
    Prefs --> InApp["In-App Notification Table"]
    Prefs --> FCM["Fcm.php -> Mobile Push"]
    Prefs --> Email["Mailer.php -> SMTP"]
    Prefs --> TG["Telegram.php -> Bot DM"]
```

- **Reports, Exports, Releases, Diagnostics & Settings (`Reports.php`, `ReportExport.php`, `Releases.php`, `Diagnostics.php`, `Settings.php`):** Dashboard KPIs, audit/activity logs, **16** audited export kinds (`PDF`/`XLSX`/`CSV`), APK release portal & force-update check, diagnostic error reports, validated system settings. Status: **IMPLEMENTED AND TESTED**.
