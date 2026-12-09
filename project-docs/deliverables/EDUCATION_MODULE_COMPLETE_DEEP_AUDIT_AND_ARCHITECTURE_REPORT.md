# MESERETE HIWOT — COMPLETE EDUCATION MODULE: DEEP ARCHITECTURE, DUPLICATION, INTEGRATION & FUNCTIONALITY AUDIT

**Audit Date:** 2026-12-04  
**Scope:** Entire Education Module & Cross-Module Dependencies (Flutter Mobile/Web, Laravel Backend, Database Schema & Migrations, Mezmur Service Selection, Attendance, Library, Guidance, Reports, Notifications, Offline Sync, and Automated Tests)  
**Mode:** Strict Inspection Only (No source code, migration, configuration, or database modifications performed)

---

## 1. Executive Summary

The Meserete Hiwot Education Module has evolved rapidly across multiple development waves (`2026-10-05` baseline through `2026-12-03`), resulting in a feature-rich but architecturally fragmented system. While core learning delivery (canonical 7-category / 12-grade curriculum, lessons, quizzes, magazines, and unified program-based attendance) is actively used and largely functional, the module suffers from **dual/competing subsystems**, **broken frontend-backend contracts**, **critical authorization bypasses (IDORs)**, **inconsistent grading and attendance formulas**, and **unwired backend features**.

### Key Headline Findings
1. **Critical Security & Authorization Gaps:**
   - Three certificate endpoints (`GET /edu/certificates`, `GET /edu/certificates/{id}/pdf`, `GET /edu/courses/{id}/certificates/eligible`) have **zero authorization checks**, allowing any student to enumerate and download any other student's certificates and scores.
   - `EduQuizzes::allAdminQuizzes` (`GET /edu/admin/quizzes`) checks `ModuleGate::allows($auth, 'education')` as a moderator proxy, exposing all draft/unpublished quizzes to every student.
   - `EduScores`, `EduReportCard`, `EduCertificates`, and `EduMagazines` treat `$auth->isAdmin` as full education authorization, granting unrelated department staff (e.g., Library or Inventory admins) access to all student scores, report cards, and certificates.
   - Only **7 of 17** `education.*` permissions in `App\Mz\Auth\Catalog` are ever checked; 10 granular permissions (`education.marks`, `education.quizzes`, `education.exams`, `education.assessments`, `education.classes`, `education.curriculum`, `education.lessons`, `education.materials`, `education.materials_approve`, `education.settings`) are completely dead.
2. **Severe Duplication & Competing Sources of Truth:**
   - **Assignments & Submissions:** Two parallel assignment workflows (`Edu` + `edu_submissions`/`edu_submission_versions` vs `EduAssignments` + `edu_assignment_submissions`) coexist with conflicting UI editors and broken legacy grading routes (`PUT /edu/submissions/{id}/grade` → 404).
   - **Grades & Assessments:** Five different services (`EduOutcomes`, `EduReportCard`, `EduScores`, `Edu::myResults`, `Selections`) compute academic averages using different filters and rounding rules.
   - **Attendance:** Four different attendance rate formulas exist across `Edu::myAttendance`, `EduAttendance::dashboard`, `Attendance::statsOf`, and `Choir::educationCalendar`/`Selections::courseParts`.
   - **Subjects vs Categories vs Grades:** Grade level is encoded in four places (`edu_levels`, `edu_subjects.grade`, `edu_subjects.sort_order`, `edu_subjects.code`).
   - **Library Books vs Items:** `books` was split from `items` (`2026_11_23_000001`), but `library_requests` dropped its FK (`lr_item_fk`) without adding one to `books`, and `items` retains duplicated book columns.
3. **Runtime Fatal Bugs & Broken UI-Backend Contracts:**
   - `EduAssignments::teacherList` (`EduAssignments.php:576`), `EduAnnouncements::teacherList` (`EduAnnouncements.php:249`), and `EduQuizzes::allAdminQuizzes` (`EduQuizzes.php:363`) call non-existent methods on `EduTeachers` (`myActiveCourses`, `myCourseIds`), causing fatal PHP `Error`s for non-moderator teachers.
   - `SelectionDetailScreen._openReviewsSheet` (`selections_admin.dart:274`) sends `'department'` instead of `'department_name'`/`'department_id'`, failing strict backend validation (`422`).
   - `EduCourseScreen._SubmissionsScreen` (`edu_screens.dart:2075, 2128`) expects `{assignment, submissions}` from an endpoint returning a JSON array and calls a non-existent `PUT /edu/submissions/{id}/grade` (`404`).
   - `EduClassEditorScreen._editCourse` (`edu_manage.dart:724`) sends `member_groups` as `List<String>` while `EduSchemas::course()` validates `Z::string()`.
   - `EduMaterialsAdminScreen` (`materials_admin.dart:372`) passes `subjectId` into the `categoryId` route parameter.
4. **Mezmur Selection Integration Gaps (vs Part 6 Requirements):**
   - `Selections.php` currently reads `EduMarks::FINAL` (`['approved', 'published']`), which leaks **unpublished** (`approved`) marks into selection.
   - `Selections::BONUS_MAX` defaults to `30` (configurable), whereas proposed rules require optional bonus max `5` capped at `30` total Mezmur attendance. Independence from other attendance categories is already enforced.
   - No manual selection-specific exam score entry exists for Education Admin / Super Admin when official Education results are unpublished or unavailable.
5. **Database Integrity & Test Verification:**
   - Post-baseline migrations largely omit foreign key constraints and wrap several critical `UNIQUE` / `PRIMARY KEY` alterations in `try/catch`, creating orphan-record and duplicate-row risks.
   - Live isolated PHPUnit execution (123 tests) revealed **14 SQLite schema-drift errors** (unit tests defining outdated inline schemas missing `edu_quizzes.counts_toward_result` and `items.tracking_mode`) and **3 real behavioral failures** (`EducationCleanupAndNotificationTest:272`, `EducationLibraryAndCatalogTest:371, 540`). Integration tests were skipped locally due to absent MariaDB `mh_app_test`.

---

## 2. Complete Feature Inventory

| # | Feature | Frontend Screens (`mobile/mobile/lib/`) | Backend Services (`laravel/app/Mz/Services/`) | Primary DB Tables | Status |
|---|---|---|---|---|---|
| 1 | **Student Management & Profiles** | `edu_registration.dart`, `edu_assign.dart`, `members/member_editor.dart`, `settings/my_data_screen.dart` | `EduRegistration`, `Members`, `Users`, `MemberProfile` | `users`, `member_profiles`, `edu_enrollments`, `edu_course_enrollments` | Active (split across 3 UIs) |
| 2 | **Class Management** | `edu_manage.dart` (`EduManageScreen`, `EduClassEditorScreen`, `_ClassStudentsScreen`) | `Edu`, `EduRegistration` | `edu_classes`, `edu_class_staff`, `edu_schedule`, `program_edu_classes` | Active |
| 3 | **Academic Year & Term Mgmt** | `edu_academic_calendar.dart` (**Orphan**), `edu_manage.dart` (inline dropdowns) | `EduAcademicYears` | `edu_academic_years`, `edu_terms`, `edu_levels` | Backend Active; Dedicated UI Redirected |
| 4 | **Curriculum Management** | `edu_manage.dart` (preview/sync), `edu_home.dart` (`_AdminCurriculumExplorerCard`), `admin_grades_screen.dart` | `Edu`, `EduAcademicYears`, `EduCurriculumImport` | `edu_categories`, `edu_subjects`, `edu_levels`, `edu_courses` | Active (12-grade/7-category hybrid) |
| 5 | **Subject Management** | `content_admin.dart` (`EduContentScreen`, `EduSubjectEditorScreen`), `learn_screens.dart` | `EduLearning` | `edu_categories`, `edu_subjects` | Active |
| 6 | **Teacher Assignment** | `edu_academics.dart` (`EduCourseTeachersSheet`), `edu_manage.dart`, `edu_registration.dart` (`EduCoursesScreen`) | `EduTeachers`, `Edu` | `edu_course_teachers`, `edu_courses.teacher_user_id` | Active (dual-source) |
| 7 | **Lesson Management** | `content_admin.dart` (`EduUnitEditorScreen`, `EduLessonEditorScreen`), `units_lessons_admin.dart` (**Orphan**) | `EduLearning` | `edu_units`, `edu_lessons`, `edu_lesson_progress` | Active |
| 8 | **Learning Material & File Mgmt** | `content_admin.dart`, `materials_admin.dart` (`EduMaterialsAdminScreen`) | `EduLearning` | `edu_lesson_materials` | Active (category/subject param bug in UI) |
| 9 | **Lesson Access Locking** | `learn_screens.dart` (`EduLessonScreen`), `progression_settings.dart` | `EduLearning` (`lockedIds`, `setLessonLock`) | `edu_lessons.is_locked`, `is_mandatory`, `requires_quiz`, `edu_subjects.sequential` | Backend Active; Lock toggle missing in UI |
| 10 | **Quiz Management & Taking** | `quiz_screens.dart`, `quizzes_admin.dart` | `EduQuizzes` | `edu_quizzes`, `edu_quiz_questions`, `edu_question_banks`, `edu_quiz_draws`, `edu_quiz_attempts`, `edu_quiz_answers` | Active (IDOR in `allAdminQuizzes`, fatal bug for teachers) |
| 11 | **Assignment Management** | `assignments_screens.dart`, `edu_screens.dart` (`_MyAssignmentsTab`, `_AssignmentsTab`, `_SubmissionsScreen`) | `EduAssignments`, `Edu` | `edu_assignments`, `edu_assignment_submissions`, `edu_submissions`, `edu_submission_versions` | **Duplicated & Partially Broken** |
| 12 | **Examination Management** | `quiz_screens.dart` (`kind='exam'`), `edu_screens.dart` (`_AssessmentsTab`) | `EduQuizzes`, `Edu` | `edu_quizzes`, `edu_assessments` | Active (inline `ensure-final` route bypasses service) |
| 13 | **Assessment Component Config** | `edu_screens.dart` (`_AssessmentsTab`) | `Edu` (`createAssessment`, `publishAssessmentConfig`) | `edu_assessments` | Active |
| 14 | **Mark Entry & Grading** | `edu_screens.dart` (`_ScoreSheetScreen`), `edu_academics.dart` (`EduReviewScreen`, `EduMarksReviewScreen`) | `Edu::saveScores`, `EduMarks` | `edu_scores`, `edu_score_history` | Active (no manual selection exam entry) |
| 15 | **Academic Results & Outcomes** | `edu_screens.dart` (`_MyResultsTab`, `_CourseOutcomesTab`) | `EduOutcomes`, `EduRetakes`, `Edu::myResults` | `edu_course_outcomes`, `edu_retakes` | Active (retake approval UI missing) |
| 16 | **Student Progress & Scores** | `progress_more.dart` (`EduProgressScreen`), `edu_scores_screen.dart`, `edu_academics.dart` (`EduStudentJourneyScreen`) | `EduDashboard`, `EduScores`, `EduJourney` | `edu_lesson_progress`, `edu_quiz_attempts`, `edu_course_outcomes`, `edu_journey` | Overlapping UIs; score leakage bugs |
| 17 | **Attendance (Edu & Unified)** | `edu_attendance_dashboard_screen.dart`, `edu_screens.dart` (`EduAttendanceScreen` retired), `attendance_management_screen.dart`, `attendance_calendar.dart` | `EduAttendance`, `Attendance`, `AttendanceSessions`, `Edu` | `attendance`, `attendance_sessions`, `attendance_signatures`, `attendance_sync_conflicts`, `attendance_edu_classes`, `program_edu_classes`, `edu_attendance` | Cutover complete; 4 inconsistent rate formulas |
| 18 | **Education Dashboards** | `edu_home.dart` (`EduHomeScreen`), `edu_admin_panel.dart`, `admin_home.dart` | `EduDashboard`, `Edu::overview` | Cached + `edu_*` | Active (dark-mode & hardcoded ID issues) |
| 19 | **Student Reports & Report Cards** | `edu_scores_screen.dart`, `report_export.dart` | `EduReportCard`, `EduScores`, `ReportExport` | `edu_course_outcomes`, `edu_scores` | **Report Card UI completely missing** |
| 20 | **Teacher Reports** | `edu_screens.dart` (`EduCourseScreen`), `edu_scores_screen.dart` | `EduScores::activityReport`, `EduOutcomes::forCourse` | `activity_logs`, `edu_course_outcomes` | Active |
| 21 | **Administrative Reports** | `supervision_admin.dart`, `report_export.dart`, `edu_attendance_dashboard_screen.dart` | `Reports`, `ReportExport` | `attendance`, `edu_scores`, `audit_logs`, `activity_logs` | Active (`KINDS` list omits 2 valid kinds) |
| 22 | **Certificates** | **None** (`/edu/certificates` redirects to `/edu`) | `EduCertificates` | `edu_certificates` | **Backend Active (with 3 IDORs); UI Missing** |
| 23 | **Notifications** | `notifications` center, deep links | `Notifications`, `DeepLinks`, `ScheduledNotifications` | `notifications`, `scheduled_notifications` | Active (topic `'education'` mandatory) |
| 24 | **Guidance & Onboarding Tours** | `guidance_center_screen.dart`, `admin_guidance_screen.dart`, `tour_engine.dart`, `target_ui_keys.dart` | `GuidanceService` | `guidance_articles`, `user_guidance_progress` | Active (some mismatched `screenRoute`s) |
| 25 | **Education Config & Settings** | `progression_settings.dart`, `settings_screen.dart` | `Settings`, `EduLearning`, `config/edu.php` | `settings`, `edu_subjects` | Active (`EDU_STRICT_CURRICULUM_GATE` dead) |
| 26 | **Mezmur Service Selection** | `selections_admin.dart`, `eligibility_screen.dart` | `Selections`, `SelectionReports`, `Choir` | `holiday_selections`, `selection_results`, `selection_reviews`, `selection_feedback`, `choir_*` | Active (review form 422 bug; missing manual exam entry) |
| 27 | **Education Library & Magazines** | `edu_book_catalog_screen.dart`, `magazine_screens.dart`, `magazine_admin.dart` | `Library`, `LibraryCirculation`, `EduMagazines`, `MediaProcessing` | `books`, `library_*`, `edu_magazines`, `pdf_document_pages` | Active (`lr_item_fk` dropped; web upload gaps) |
| 28 | **Student Requests & Complaints** | `edu_academics.dart` (`EduSelfServiceScreen`, `EduComplaintScreen`, `EduReviewScreen`) | `EduRequests`, `EduComplaints` | `edu_requests`, `edu_complaints`, `edu_complaint_messages` | Active |

---

## 3. Existing System Architecture

The system uses a **decoupled client-server architecture**:
- **Frontend:** A single Flutter codebase (`mobile/mobile/`) targeting Android, iOS, and Web (`CanvasKit` + `sqflite_common_ffi_web`). State management uses Riverpod (`flutter_riverpod`) + `GoRouter` (`lib/app/router.dart`). Offline caching uses local SQLite (`sqflite`) and an operation queue (`SyncOp`).
- **Backend:** Laravel 11+ (`laravel/`) configured without traditional Eloquent models or resource controllers for Education.
  - `laravel/bootstrap/app.php` mounts `routes/api.php` at `/api/v1` with global throttling.
  - `laravel/routes/api/*.php` defines closure routes that parse/validate input via `App\Mz\Support\Z` and `App\Mz\Support\EduSchemas`, extract `AuthContext` via `App\Mz\Http\Ctx`, and invoke static methods on `App\Mz\Services\*`.
  - Data access is performed directly via `Illuminate\Support\Facades\DB` query builder against MariaDB/MySQL (production) or SQLite `:memory:` (unit tests).
  - Cross-cutting access is gated by `App\Mz\Http\ModuleGate` (`mz.module:education`) and `App\Mz\Http\Middleware` (`mz`, `mz:all,...`, `mz:any,...`).

---

## 4. Frontend Architecture

- **Entry & Shell:** `lib/app/app.dart` (`MezmurApp`) → `lib/app/router.dart` (`routerProvider`) → `lib/app/shell.dart` (`AppShell` with `NavLayout.eduTabs`: `/edu`, `/edu/classes`, `/edu/library`, `/edu/progress`, `/settings?from=edu`).
- **Module Access Guard (`router.dart`):** Redirects `/edu*` when `!access.education` and `/home*` when `!access.mezmur`. Auto-routes to `/edu`, `/home`, or `/hub`.
- **Repositories (`lib/repositories/`):**
  - `superapp_repositories.dart`: `EduRepository` (~130 methods covering learning, classes, courses, assignments, assessments, quizzes, magazines, outcomes, retakes, certificates, requests, complaints, scores, attendance dashboard) and `ChoirRepository`.
  - `stage_repository.dart`: `StageRepository` (Mezmur Selection CRUD/compute/review/override/publish, Attendance signature policy/conflicts/corrections).
  - `admin_repository.dart`: `AdminRepository` (Unified attendance taking, admin attendance summaries/exports, supervision reports).
  - `library_repository.dart`: `LibraryRepository` (Library catalog/circulation **plus** `/edu/registrations/*` endpoints).
  - `guidance_repository.dart`: `GuidanceRepository`.
- **Web Compatibility Gaps:** 11 file upload methods in `EduRepository` and `LibraryRepository` accept only `String filePath` (`dart:io` path) instead of `Uint8List? fileBytes` + `String? filename` (unlike `uploadMagazinePdf`/`uploadMagazineCover`), breaking file uploads on Flutter Web.

---

## 5. Backend Architecture

- **Route Files (`laravel/routes/api/`):**
  - `edu.php`: Core classes, courses, enrollments, legacy attendance/assignments, assessments, outcomes, retakes, certificates, report cards, registrations, attendance dashboard, academic years/terms/levels/grades, schedules, staff.
  - `edu_academics.php`: Student journey, requests, complaints, `EduTeachers::teaching`, `EduMarks::submit/review/publish/amend/history`, admin subject/enrollment overrides.
  - `edu_assignments.php`: Classroom v2 assignments & submissions (`EduAssignments`).
  - `edu_announcements.php`: Teacher/student announcements (`EduAnnouncements`).
  - `edu_learning.php`: Dashboard, progress, scores, categories, subjects, units, lessons, materials, quizzes, question banks, draws, magazines, and an inline `POST courses/{id}/assessments/ensure-final` closure.
  - Cross-cutting: `selections.php`, `programs.php`, `personal.php`, `supervision.php`, `guidance.php`, `library.php`, `media_migration.php`, `app.php` (`sync`, `offline/pack`).
- **Configuration (`laravel/config/edu.php`):**
  - `cache_dashboard` (`true`): Used by `EduDashboard`.
  - `strict_curriculum_gate` (`true`): **Dead config** — never read anywhere; `EduLearning` hardcodes strict gating.
  - `unified_quiz_builder` (`true`): Feature flag for unified quiz builder.

---

## 6. Complete Database Inventory

### 6.1 Education Core & Academic Structure
| Table | Origin / Key Migrations | PK | Foreign Keys | Key Unique / Indexes | Ownership / Notes |
|---|---|---|---|---|---|
| `edu_academic_years` | `2026_10_20_000001` | `id` | None | `UNIQUE(eth_year)`, `idx(status)`, `idx(is_current)` | Edu Admin |
| `edu_terms` | `2026_10_20_000001` | `id` | None (`academic_year_id` unlinked) | `UNIQUE(academic_year_id, name)` | Edu Admin |
| `edu_levels` | `2026_10_20_000001` | `id` | None | `UNIQUE(code)` (`G1`–`G12` + extra) | System / Edu Admin |
| `edu_categories` | `2026_10_18_000001`, `10_26_120000` | `id` | None | `idx(status, sort_order)` | 7 canonical Orthodox subjects |
| `edu_subjects` | `2026_10_18_000001`, `10_26_120000`, `11_03_000002` | `id` | `category_id -> edu_categories(id) SET NULL` | `idx(category_id, status, sort_order)`, `idx(grade, status, sort_order)` | 84 grade-subject rows (`TH-G01`..`G12`); missing `UNIQUE(category_id, grade)` |
| `edu_classes` | Baseline, `10_20_000001`, `11_03_000002` | `id` | `created_by -> users(id) SET NULL` | `idx(academic_year_id, level_id)` | Missing FKs on `academic_year_id`, `term_id`, `level_id`, `department_id` |
| `edu_class_staff` | Baseline | `(class_id, user_id, role)` | `class_id CASCADE`, `user_id CASCADE` | `idx(user_id)` | Attendance takers |
| `edu_courses` | Baseline, `10_18_000001`, `10_20_000001`, `11_03_000002` | `id` | `class_id CASCADE`, `teacher_user_id SET NULL` | `idx(class_id, subject_id)` | Missing FKs on `subject_id`, `term_id` |
| `edu_course_teachers` | `2026_10_16_000004` | `id` | None | `idx(course_id, status)`, `idx(user_id, status)` | Multi-teacher history; overlaps `edu_courses.teacher_user_id` |
| `edu_enrollments` | Baseline, `10_16_000004`, `10_20_000001` | `id` | `class_id CASCADE`, `user_id CASCADE` | `UNIQUE(class_id, user_id)`, `UNIQUE(exclusive_key)` | Generated `exclusive_key` enforces 1 active class/year |
| `edu_course_enrollments` | `2026_10_16_000004`, `10_20_000003` | `id` | None | `UNIQUE(user_id, course_id)` | Per-course `added`/`dropped`/`retake`/`distance` |
| `edu_schedule` | Baseline, `10_11_000001` | `id` | `class_id CASCADE`, `course_id CASCADE` | `idx(weekday)` | Timetable |
| `edu_units` | `2026_10_18_000001`, `10_25_000001` | `id` | `subject_id CASCADE` | `idx(subject_id, sort_order)` | Curriculum units |
| `edu_lessons` | `2026_10_18_000001`, `10_20_000003`, `11_30_000001` | `id` | `subject_id CASCADE`, `unit_id SET NULL` | `idx(subject_id, status, sort_order)` | `is_locked`, `is_mandatory`, `requires_quiz` |
| `edu_lesson_materials` | `2026_10_18_000001`, `10_30_000001` | `id` | `lesson_id CASCADE` (nullable) | `idx(category_id, grade, status)`, `idx(subject_id, grade, status)` | Serves both lesson materials & direct materials |
| `edu_lesson_progress` | `2026_10_18_000001` | `(user_id, lesson_id)` | `lesson_id CASCADE`, `user_id CASCADE` | `idx(user_id, last_opened_at)` | Student read/completion/bookmark |
| `edu_featured` | `2026_10_18_000001`, `10_28_000001` | `id` | None | `idx(is_active, sort_order)` | Polymorphic `target_id` |
| `edu_announcements` | `2026_10_30_000001` | `id` | None | `idx(course_id, status)`, `idx(class_id, status)` | Classroom announcements |
| `edu_magazines` | `2026_10_25_000002` | `id` | None | `idx(status, published_at)` | Soft deletes (`deleted_at`) |

### 6.2 Assessments, Assignments, Quizzes, Outcomes & Student Services
| Table | Origin / Key Migrations | PK | Foreign Keys | Key Unique / Indexes | Ownership / Notes |
|---|---|---|---|---|---|
| `edu_assessments` | Baseline, `11_30_000001` | `id` | `course_id CASCADE` | `idx(course_id)`, `idx(assessment_type)`, `idx(status)` | Gradebook columns; `11_30_000001` added type/year/term/subject |
| `edu_scores` | Baseline, `10_16_000004`, `10_20_000003` | `(assessment_id, user_id, attempt)` | `assessment_id CASCADE`, `user_id CASCADE`, `recorded_by SET NULL` | `idx(status)` | PK alter wrapped in `try/catch` |
| `edu_score_history` | `2026_10_16_000004` | `id` | None | `idx(assessment_id, user_id)` | Immutable score audit log |
| `edu_assignments` | Baseline, `10_20_000003`, `10_30_000001`, `12_01_000001` | `id` | `course_id CASCADE`, `created_by SET NULL` | `idx(course_id)`, `idx(class_id)`, `idx(subject_id, grade)` | Schema drift patched in `12_01_000001` |
| `edu_groups` / `edu_group_members` | Baseline | `id` / `(group_id, user_id)` | `course_id CASCADE` / `group_id, user_id CASCADE` | — | Group assignments |
| `edu_submissions` | Baseline, `10_20_000003` | `id` | `assignment_id, user_id CASCADE`, `graded_by, group_id SET NULL` | `UNIQUE(assignment_id, user_id)` | Legacy submission store |
| `edu_submission_versions` | `2026_10_20_000003` | `id` | None | `idx(submission_id, submitted_at)` | Immutable resubmission files |
| `edu_assignment_submissions` | `2026_10_30_000001` | `id` | None | `UNIQUE(assignment_id, user_id)` | Classroom v2 submission store (competes with `edu_submissions`) |
| `edu_quizzes` | `2026_10_18_000001`..`11_30_000001` | `id` | `course_id CASCADE`, `lesson_id, assessment_id SET NULL` | `idx(course_id, status)`, `idx(assessment_id)` | `counts_toward_result` added `11_30_000001` |
| `edu_question_banks` | `2026_10_20_000003`, `10_28_000001` | `id` | None | `idx(subject_id)` | Reusable question pools |
| `edu_quiz_questions` | `2026_10_18_000001`, `10_20_000003` | `id` | `quiz_id CASCADE` (nullable) | `idx(quiz_id, sort_order)`, `idx(bank_id)` | Quiz or bank questions |
| `edu_quiz_draws` | `2026_10_20_000003` | `id` | None | `idx(quiz_id)`, `idx(bank_id)` | Random bank draw rules |
| `edu_quiz_attempts` | `2026_10_18_000001`..`10_26_000002` | `id` | `quiz_id CASCADE`, `user_id CASCADE` | `UNIQUE(quiz_id, user_id, attempt_no)` | `pending_grading` status |
| `edu_quiz_answers` | `2026_10_18_000001`, `10_25_000002` | `(attempt_id, question_id)` | `attempt_id CASCADE`, `question_id CASCADE` | — | Per-question grading |
| `edu_course_outcomes` | `2026_10_20_000003` | `id` | None | `idx(course_id, user_id, attempt_type)` | `provisional` / `finalized` / `superseded` |
| `edu_retakes` | `2026_10_20_000003` | `id` | None | `idx(course_id, user_id, status)` | Retake requests |
| `edu_certificates` | `2026_10_21_000001` | `id` | `user_id, course_id, outcome_id, issued_by CASCADE` | `UNIQUE(number)`, `UNIQUE(verify_code)` | Verifiable PDFs |
| `edu_requests` / `edu_complaints` / `edu_complaint_messages` / `edu_journey` | `2026_10_16_000004` | `id` | None | `UNIQUE(ref)` on requests/complaints | Student services & audit log |

### 6.3 Attendance, Selection, Library, Guidance & Media Tables
- **Attendance & Programs:** `programs`, `program_categories` (`is_education`), `program_occurrence_overrides`, `program_participants`, `program_reminder_choices`, `program_attendance_takers` (`pat_one_taker`), `program_edu_courses` (no FK), `program_edu_classes` (no FK), `attendance`, `attendance_sessions`, `attendance_signatures` (no FK), `attendance_closures`, `attendance_corrections`, `attendance_sync_conflicts` (no FK), `attendance_edu_classes` (no FK), `edu_attendance` (legacy pre-cutover).
- **Mezmur Selection:** `holiday_selections`, `selection_results`, `selection_reviews` (no FK), `selection_feedback` (no FK), `selection_config_versions` (unused), `selection_evaluators` (unused), `selection_scores` (unused), `choir_eligibility`, `choir_selections`.
- **Library & Media:** `books` (split from `items`), `library_categories`, `library_copies`, `library_loans`, `library_requests` (`lr_item_fk` dropped!), `library_favorites`, `library_progress`, `library_sync_conflicts`, `pdf_document_pages`, `media_conversions`.
- **Guidance:** `guidance_articles`, `user_guidance_progress`.

---

## 7. Database Relationship Diagrams

```mermaid
erDiagram
    edu_academic_years ||--o{ edu_terms : "has terms (no FK)"
    edu_academic_years ||--o{ edu_classes : "has classes (no FK)"
    edu_levels ||--o{ edu_classes : "level_id (no FK)"
    edu_categories ||--o{ edu_subjects : "category_id"
    edu_subjects ||--o{ edu_units : "subject_id"
    edu_subjects ||--o{ edu_lessons : "subject_id"
    edu_units ||--o{ edu_lessons : "unit_id"
    edu_lessons ||--o{ edu_lesson_materials : "lesson_id"
    edu_lessons ||--o{ edu_lesson_progress : "lesson_id"

    edu_classes ||--o{ edu_courses : "class_id"
    edu_subjects ||--o{ edu_courses : "subject_id (no FK)"
    edu_classes ||--o{ edu_enrollments : "class_id"
    edu_courses ||--o{ edu_course_teachers : "course_id (no FK)"
    edu_courses ||--o{ edu_course_enrollments : "course_id (no FK)"

    edu_courses ||--o{ edu_assessments : "course_id"
    edu_assessments ||--o{ edu_scores : "assessment_id"
    edu_assessments ||--o{ edu_quizzes : "assessment_id"
    edu_quizzes ||--o{ edu_quiz_questions : "quiz_id"
    edu_quizzes ||--o{ edu_quiz_attempts : "quiz_id"
    edu_quiz_attempts ||--o{ edu_quiz_answers : "attempt_id"

    edu_courses ||--o{ edu_assignments : "course_id"
    edu_assignments ||--o{ edu_submissions : "assignment_id (legacy)"
    edu_submissions ||--o{ edu_submission_versions : "submission_id (no FK)"
    edu_assignments ||--o{ edu_assignment_submissions : "assignment_id (v2, no FK)"

    edu_courses ||--o{ edu_course_outcomes : "course_id (no FK)"
    edu_course_outcomes ||--o{ edu_certificates : "outcome_id"

    programs ||--o{ program_edu_classes : "program_id (no FK)"
    edu_classes ||--o{ program_edu_classes : "class_id (no FK)"
    programs ||--o{ attendance : "program_id"
    attendance ||--o{ attendance_edu_classes : "attendance_id (no FK)"
    edu_classes ||--o{ attendance_edu_classes : "class_id (no FK)"

    holiday_selections ||--o{ selection_results : "selection_id"
```

---

## 8. Feature Connectivity Matrix

| Source Feature / Data | Target Feature / Consumer | Classification | Evidence & Notes |
|---|---|---|---|
| Student Registration (`EduRegistration`) | Class Enrollment (`edu_enrollments`) | **Fully integrated** | Atomic enrollment + `exclusive_key` + `EduJourney` + notification |
| Class Enrollment (`edu_enrollments`) | Curriculum / Subject Access (`EduLearning::canOpen`) | **Fully integrated** | Enforces `studentAssignedGrades` & `isEnrolledInSubject` |
| Teacher Assignment (`edu_course_teachers`) | Teaching Courses (`EduTeachers::teaching`, `Edu::assertTeaches`) | **Partially integrated** | `EduAssignments::teacherList`, `EduAnnouncements::teacherList`, `EduQuizzes::allAdminQuizzes` crash calling non-existent `EduTeachers::myActiveCourses` / `myCourseIds` |
| Lesson Progress (`edu_lesson_progress`) | Lesson Locking & Completion (`EduLearning`, `EduCertificates`) | **Fully integrated** | Sequential locking & online certificate eligibility read completion |
| Lesson Reading (`edu_lesson_progress`) | Academic Marks (`edu_scores`) | **Not integrated (Intentional)** | Lesson reading never generates academic marks |
| Quizzes (`edu_quizzes` / `edu_quiz_attempts`) | Assessment Gradebook (`edu_scores`) | **Partially integrated** | Requires manual `EduQuizzes::transfer`; `EduDashboard::progress` leaks ungraded/unreleased scores |
| Assignments (`edu_assignment_submissions`) | Academic Marks (`edu_scores`) | **Disconnected** | Assignment scores never flow into `edu_scores` or `edu_course_outcomes`; only feed `engagement_score` |
| Assessment Marks (`edu_scores`) | Course Outcomes (`edu_course_outcomes`) | **Partially integrated** | `EduOutcomes::compute` aggregates `published` scores, but retake highest-mark rule is not automatic |
| Course Outcomes (`edu_course_outcomes`) | Student Report Cards (`EduReportCard`) | **Disconnected in UI** | Backend `EduReportCard` works; Flutter has zero UI/repository methods |
| Course Outcomes (`edu_course_outcomes`) | Certificates (`EduCertificates`) | **Partially integrated** | Backend works (with 3 IDORs); Flutter UI missing (`/edu/certificates` redirects) |
| Education Exam Marks (`edu_scores`) | Mezmur Selection (`Selections::courseParts`) | **Partially integrated** | Reads `EduMarks::FINAL` (`approved` + `published`, not strictly `published`); no manual selection-only exam entry |
| Unified Program Attendance (`attendance`) | Education Attendance (`attendance_edu_classes`, `EduAttendance`) | **Partially integrated** | Writes sync to `attendance_edu_classes`; `EduAttendance::dashboard` ignores pre-cutover `edu_attendance` and unrecorded closed sessions |
| Mezmur Attendance (`attendance`) | Mezmur Selection (`Selections::attendancePart`) | **Fully integrated** | Independent records, bonus capping enforced |
| Education Events | Notifications (`Notifications`) | **Fully integrated** | Mandatory `'education'` topic across submissions, marks, retakes, complaints, classes |
| Education (`timhirt` domain) | Library (`Library`, `LibraryCirculation`) | **Partially integrated** | `ModuleGate` & `domain=timhirt` work; `books`/`items` split left `lr_item_fk` dropped |
| Guidance & Tours (`GuidanceService`) | Education Screens (`TourKeys`, `ContextualHelpButton`) | **Partially integrated** | Several Edu screens pass wrong `screenRoute` (`/edu`, `/edu/review`, `/edu/admin`) |

---

## 9. Duplicate Functionality Register

| ID | Module / Feature | Duplicate Implementations | Canonical Source of Truth | Overlap Analysis & Recommendation | Severity |
|---|---|---|---|---|---|
| **EDU-DUP-001** | **Assignments & Submissions** | 1) `Edu.php` (`myAssignments`, `grade`, `submissionVersions`) + `edu_submissions` + `edu_screens.dart` (`_MyAssignmentsTab`, `_SubmissionsScreen`)<br>2) `EduAssignments.php` + `edu_assignment_submissions` + `assignments_screens.dart` (`EduAssignmentsScreen`) | `EduAssignments.php` + `edu_assignment_submissions` (migrating `edu_submission_versions` & `group_id` support into it) | Both write to `edu_assignments`; `EduAssignments` dual-writes to `edu_submissions`. `_SubmissionsScreen` calls dead `PUT /edu/submissions/{id}/grade` (404). Consolidate onto `EduAssignments` and retire `Edu` assignment methods + `edu_submissions`. | **Critical** |
| **EDU-DUP-002** | **Grading & Average Calculations** | 1) `EduOutcomes::calculateStudentOutcome`<br>2) `EduReportCard::generateData`<br>3) `EduScores::forPeriod` / `forStudent`<br>4) `Edu::myResults`<br>5) `Selections::courseParts` | `EduOutcomes` (for course grades) + `EduMarks` (`published` only) | Each uses different filters (`finalized` vs all `edu_course_outcomes` vs `approved+published` `edu_scores`) and rounding (`round(...,2)` vs `Num::round1`). Extract a single `AcademicGradingEngine`. | **High** |
| **EDU-DUP-003** | **Attendance Rate Calculations** | 1) `Edu::attendanceSummary`<br>2) `EduAttendance::dashboard`<br>3) `Attendance::statsOf`<br>4) `Choir::educationCalendar` / `Selections::courseParts` | `Attendance::statsOf` (for general policy) + a unified `EduAttendance` query merging pre-cutover `edu_attendance` | `Edu::attendanceSummary` forgets to merge `attendance.late` into `present`; `EduAttendance::dashboard` ignores pre-cutover `edu_attendance` and unrecorded closed sessions; `Choir`/`Selections` exclude `excused` from denominator. | **High** |
| **EDU-DUP-004** | **Education Admin Hubs (UI)** | 1) `EduAdminPanelScreen` (`/edu/admin`)<br>2) `AdminHomeScreen` (`/admin` Education group)<br>3) `EduManageScreen` (`/edu/manage`) | `EduAdminPanelScreen` + `AdminHomeScreen` deep links | `AdminHomeScreen` omits 6 Edu admin tools and uses different library routes; `EduManageScreen` duplicates metric cards/hub tiles above the class list. | **Medium** |
| **EDU-DUP-005** | **Student Scores & Progress Views (UI)** | 1) `EduProgressScreen` (`/edu/progress`)<br>2) `EduStudentScoresView` (`/edu/my-scores`)<br>3) `EduClassScreen._MyResultsTab` | `EduProgressScreen` (student) + `EduScoresScreen` (admin) | `/edu/my-scores` is unreachable from navigation and duplicates `EduProgressScreen`. | **Medium** |
| **EDU-DUP-006** | **Class Registration & Assignment (UI)** | 1) `EduRegistrationScreen` (`/edu/registrations`, via `LibraryRepository`)<br>2) `EduAssignStudentsScreen` (`/edu/manage/class/:id/assign`, via `EduRepository`) | `EduRegistration.php` + `EduRegistrationScreen` | Both call `EduRegistration` endpoints but split across two Flutter repositories (`LibraryRepository` vs `EduRepository`). | **Medium** |
| **EDU-DUP-007** | **Course Editing (UI)** | 1) `EduCoursesScreen` (`edu_registration.dart`)<br>2) `EduClassEditorScreen._editCourse` (`edu_manage.dart`) | `EduClassEditorScreen._editCourse` | `EduCoursesScreen` lacks `term_id`, `member_groups`, `progress`, and curriculum preview. | **Low** |
| **EDU-DUP-008** | **Books vs Items Schema** | `books` table (`2026_11_23_000001`) vs book columns retained on `items` table | `books` | `items` still has `kind`, `file_path`, `library_category_id`, etc. Clean up `items` book columns after verifying no readers remain. | **Medium** |
| **EDU-DUP-009** | **Teacher Ownership** | `edu_courses.teacher_user_id` vs `edu_course_teachers` | `edu_course_teachers` (with `teacher_user_id` as synced cache) | Must ensure `EduTeachers::syncMain` is always invoked; `Edu` still queries both. | **Low** |

---

## 10. Disconnected Functionality Register

| ID | Feature | Current Behavior | Expected Behavior | Source Evidence | Severity |
|---|---|---|---|---|---|
| **EDU-DISC-001** | **Student Report Card UI** | Backend `GET /edu/me/report-card[/pdf]` and `/edu/students/{id}/report-card[/pdf]` exist; Flutter has zero repo methods or UI. | Students/admins can view and download Amharic PDF report cards. | `routes/api/edu.php:40-55`, `EduReportCard.php` vs `superapp_repositories.dart` | **High** |
| **EDU-DISC-002** | **Certificates UI** | Backend `EduCertificates` routes exist; `/edu/certificates` and `/admin/edu/certificates` redirect to `/edu` and `/edu/manage`. | Students view/download certificates; admins issue/revoke/reissue. | `router.dart:804-810`, `EduCertificates.php` | **High** |
| **EDU-DISC-003** | **Retake Approval Queue UI** | Students can request retakes (`_MyResultsTab`); `EduRetakes::list`/`decide` have repo methods, but no UI calls them. | Admins/teachers can view pending retake requests and approve/reject. | `superapp_repositories.dart:270-273`, `EduRetakes.php` | **High** |
| **EDU-DISC-004** | **Lesson Lock/Unlock UI** | `POST /edu/lessons/{id}/lock` (`EduLearning::setLessonLock`) exists; no repo method or UI toggle in `EduLessonEditorScreen`. | Editors/teachers can lock/unlock lessons from the UI. | `routes/api/edu_learning.php:97-101`, `content_admin.dart` | **Medium** |
| **EDU-DISC-005** | **Course Completion & Enrollment Promotion UI** | `GET /edu/courses/{id}/completion` and `POST /edu/admin/enrollments/{id}/promote` have repo methods never called in UI. | Course completion % and student promotion workflow exposed in UI. | `superapp_repositories.dart:108, 256` | **Medium** |
| **EDU-DISC-006** | **Admin Direct Subject Add/Drop** | `POST /edu/admin/students/{userId}/subjects` and `PATCH /edu/admin/classes/{id}/students/{userId}` exist in backend; missing in Flutter. | Admins can add/drop per-student subjects from UI. | `routes/api/edu_academics.php:148-158` | **Low** |
| **EDU-DISC-007** | **Teacher List / Admin Quizzes Fatal Disconnect** | `EduAssignments::teacherList`, `EduAnnouncements::teacherList`, `EduQuizzes::allAdminQuizzes` call non-existent `EduTeachers::myActiveCourses` / `myCourseIds`. | Should call `Edu::myTeachingCourseIds($auth->id)` or implement on `EduTeachers`. | `EduAssignments.php:576`, `EduAnnouncements.php:249`, `EduQuizzes.php:363` | **Critical** |
| **EDU-DISC-008** | **`EDU_STRICT_CURRICULUM_GATE` Config** | Defined in `config/edu.php:5`, never read anywhere in `app/Mz/`. | Either remove dead config or wire intentionally. | `laravel/config/edu.php:5`, `EduLearning.php:105` | **Low** |

---

## 11. Legacy and Partially Deleted Functionality Register

| ID | Item | Type | Current State & References | Safe Action |
|---|---|---|---|---|
| **EDU-LEG-001** | `EduAcademicCalendarScreen` (`edu_academic_calendar.dart`) | Orphan UI Screen | Defined (609 lines), never imported; `/edu/calendar` redirects to `/edu` (`router.dart:650`). | Retire file or re-wire to `/edu/admin/calendar` (backend `EduAcademicYears` is active). |
| **EDU-LEG-002** | `EduUnitsLessonsAdminScreen` (`units_lessons_admin.dart`) | Orphan UI Screen | Defined (699 lines), never imported; `/edu/content/units-lessons` redirects to `/edu/content` (`router.dart:403`). | Delete after confirming `EduContentScreen` covers all unit/lesson editing. |
| **EDU-LEG-003** | `MyAttendanceScreen` (`account_screens.dart`) | Orphan UI Screen | Unused; `/settings/attendance` uses `AttendanceCalendarScreen`. | Remove unused class. |
| **EDU-LEG-004** | `EduAttendanceScreen` (`edu_screens.dart:1444-1579`) | Retired UI Screen | Shows redirect banner to `/admin/attendance` while still calling `GET /edu/classes/{id}/attendance`; `EduRepository.mark`/`scan` unused. | Keep read-only historical view or redirect `/edu/attendance/:id` to `/edu/admin/attendance`. |
| **EDU-LEG-005** | `edu_attendance` table & `Edu::mark`/`markByQr` | Legacy Backend | Returns `410 EDU_ATTENDANCE_MOVED` for `date >= 2026-10-20`; still read for pre-cutover history by `Edu::attendanceSummary` & `Selections::courseParts`. | **Keep read-only** for historical records; do not delete table. |
| **EDU-LEG-006** | `selection_config_versions`, `selection_evaluators`, `selection_scores` | Unused DB Tables | Leftover from withdrawn `2026_10_16_000005_selection_department_criteria.php`. | Safe to archive/drop after confirming empty in production. |
| **EDU-LEG-007** | `edu_submissions` & `Edu::grade` / `Edu::submissions` | Partially Retired | `PUT /edu/submissions/{id}/grade` removed from routes, but `Edu::grade` method and `edu_submissions` dual-writes remain. | Migrate history to `edu_assignment_submissions` + `edu_submission_versions` and retire `edu_submissions`. |

---

## 12. Assessment and Examination Architecture

### 12.1 Current Component & Grading Architecture
- **Assessment Components (`edu_assessments`):** Course-level gradebook columns (`max_score`, `weight` summing to `100%` per course, `assessment_type`, `status`: `draft`/`published`/`archived`).
- **Digital Quizzes & Exams (`edu_quizzes`):**
  - `kind = 'quiz'`: Optional `counts_toward_result` (defaults `0`), `assessment_id = null`. **Verified:** A quiz can exist and be taken/graded without contributing to academic results (`EduQuizzes.php:436-450, 723-726`).
  - `kind = 'exam'`: Requires `counts_toward_result = 1` and `assessment_id`.
  - **Quiz → Gradebook Transfer:** Manual via `POST /edu/quizzes/{id}/transfer` (`EduQuizzes::transfer:718-753`), scaling `(total / attempt.max_score) * assessment.max_score` into `edu_scores` as `draft`.
  - **Pending Manual Grading:** `short_text` questions set `needs_grading = 1` (`status = 'pending_grading'`). `EduQuizzes::scoreVisible` and `EduScores::forStudent` mask scores until graded and `results_release_at <= now`. **Defect:** `EduDashboard::progress` (`EduDashboard.php:391-412`) bypasses this mask and exposes raw `auto_score + manual_score`.
- **Lesson Reading (`EduLearning::setProgress`):** **Verified:** Lesson reading only updates `edu_lesson_progress` (`last_opened_at`, `completed_at`, `bookmarked`) and never creates or modifies `edu_scores` or `edu_course_outcomes`.
- **Assignments (`edu_assignments`):** Assignment grades (`edu_assignment_submissions.score`) do **not** flow into `edu_scores` or `edu_course_outcomes`; they only affect `engagement_score` (30% weight) in `EduScores::forPeriod`.
- **Ethiopian Calendar:** `edu_academic_years` uses `eth_year`; `edu_assessments.held_on` and `edu_assignments.due_at` use Gregorian/UTC dates in DB with Ethiopian calendar UI pickers (`showEthiopianDatePicker`) in `edu_screens.dart` (though `magazine_admin.dart:667, 1449` uses Gregorian `showDatePicker`).
- **Publication & Historical Preservation:** `EduMarks` enforces `draft -> submitted -> approved/rejected -> published` with `SELF_APPROVAL_FORBIDDEN`, immutable `edu_score_history`, and `edu_journey`. Post-finalization `EduOutcomes::compute` marks prior finalized rows `superseded` rather than overwriting.

### 12.2 Authoritative Engine & Inconsistencies
1. **No automatic retake highest-mark rule in `EduOutcomes`:** Both `original` (attempt 1) and `retake` (attempt 2) default to `counts_for_progression = 1`, requiring manual `EduOutcomes::setCounting`.
2. **Inline `ensure-final` route (`routes/api/edu_learning.php:235-281`):** Directly inserts into `edu_assessments`, bypassing `Edu::createAssessment` (`assertWeightWithin100` & `Audit::log`).
3. **Five divergent average formulas:** `EduOutcomes` (incomplete if any assessment missing), `Edu::myResults` (omits missing from denominator), `EduReportCard` (finalized outcomes or fallback `edu_scores` with `Num::round1`), `EduScores::forPeriod` (unfiltered `edu_course_outcomes` including provisional/superseded), `Selections::courseParts` (`approved`+`published` `edu_scores` with configurable missing policy).

---

## 13. Attendance Architecture

- **Pre-Cutover (`< 2026-10-20`):** `edu_attendance` (class-based).
- **Post-Cutover (`>= 2026-10-20`):** Unified Program Attendance (`programs` + `attendance` + `attendance_sessions` + `attendance_signatures` + `attendance_sync_conflicts`), linked to Education via `program_edu_classes`, `programs.schedule_id`, and `attendance_edu_classes`. `Edu::mark` / `Edu::markByQr` return `410 EDU_ATTENDANCE_MOVED`.
- **Inconsistency Finding (`EDU-ATT-001`):**
  - `Edu::attendanceSummary` (`Edu.php:1441-1494`) merges `late -> present` for legacy `edu_attendance` but **not** for `attendance` (`attendance_edu_classes`), and includes `excused` in denominator with weight 0.
  - `EduAttendance::dashboard` (`EduAttendance.php:21-372`) merges `late -> present` but ignores pre-cutover `edu_attendance` and ignores unrecorded closed `attendance_sessions`.
  - `Attendance::statsOf` (`Attendance.php:966-986`) applies `Settings::permissionPolicy()['weight']` to `excused` in numerator.
  - `Choir::educationCalendar` & `Selections::courseParts` exclude `excused` from denominator.

---

## 14. Mezmur Service Selection Integration Analysis

### 14.1 Current Implementation (`Services/Selections.php`, `SelectionReports.php`, `Choir.php`)
- **5 Weighted Components (Default 100 pts, Pass 43):** `course_attendance` (25), `exam` (25), `mezmur_attendance` (30), `contribution` (10), `participation` (10). Missing components are excluded from denominator (scaled).
- **Class Attendance (`course_attendance`):** Reads `edu_attendance` + `attendance` (`attendance_edu_classes`); active teachers get `+25%` `teacher_credit` capped at `100%`.
- **Education Exam Results (`exam`):** Reads `edu_assessments` + `edu_scores` where `status IN EduMarks::FINAL` (`['approved', 'published']`).
- **Mezmur Attendance (`mezmur_attendance`):** Reads `attendance` filtered by `program_weights` / intervals. Bonus (`BONUS_MAX = 30`, `DEFAULT_CONFIG['bonus']['max'] = 30`) is added only to `mezmur_attendance` and capped at `mezmur_max_limit` (defaults to `mezWeight = 30`). Never mutates `attendance` or increases other categories.
- **Manual Overrides:** `Selections::override` (`PUT /selections/{id}/results/{userId}/override`) only overrides final `qualified`/`not_qualified` decision.

### 14.2 Gap Analysis vs Part 6 Proposed Requirements
| Requirement | Current State | Gap / Required Change |
|---|---|---|
| **Mezmur attendance:** Max 30 pts, optional bonus 5 pts, final <= 30, independent, cannot increase other categories | Independence & cap at 30 are **already enforced**. `DEFAULT_CONFIG['bonus']['max']` is `30` (not `5`). | Enforce `bonus.max <= 5` in `Selections` schema/config validation while retaining `min(30, base + bonus)`. |
| **Exam results:** Retrieve **published** Education results | Reads `EduMarks::FINAL` (`['approved', 'published']`), pulling unpublished `approved` marks. | Filter `Selections::courseParts` strictly to `s.status = 'published'`. |
| **Exam results:** Manual selection-specific exam entry by Education Admin / Super Admin when unpublished/unavailable | **Not implemented.** Only final decision override exists; `selection.exams` only toggles `exams_required`. | Add `selection_exam_scores` (or columns on `selection_results`) gated by `education.manage` / `isSystem`, with `source` (`official` vs `manual`), `entered_by`, `reason`, and audit logging, never mutating `edu_scores`. |

---

## 15. Permissions and Security Analysis

| ID | Finding | Location | Severity | Details & Recommendation |
|---|---|---|---|---|
| **EDU-SEC-001** | **IDOR on `GET /edu/certificates/{id}/pdf`** | `routes/api/edu.php:201-207`, `EduCertificates.php:300` | **Critical** | No auth check; any user with Edu module access can download any student's certificate PDF. Enforce `$cert->user_id === $auth->id` or `checkManage($auth)`. |
| **EDU-SEC-002** | **IDOR on `GET /edu/certificates`** | `routes/api/edu.php:185-190`, `EduCertificates.php:286-298` | **Critical** | Accepts `$auth` but never checks it; any student can list all certificates & `verify_code`s. Gate with `checkManage($auth)`. |
| **EDU-SEC-003** | **IDOR on `GET /edu/courses/{id}/certificates/eligible`** | `routes/api/edu.php:179`, `EduCertificates.php:33-94` | **Critical** | Accepts `$auth` but never checks it; leaks all students' `score_percent` and `member_id`. Gate with `checkManage($auth)` or `Edu::assertTeachesCourse`. |
| **EDU-SEC-004** | **Broken Access Control in `EduQuizzes::allAdminQuizzes`** | `EduQuizzes.php:355` | **Critical** | Uses `ModuleGate::allows($auth, 'education')` as moderator check, which is `true` for all students! Replace with `Edu::isModerator($auth)` + `Edu::myTeachingCourseIds($auth->id)`. |
| **EDU-SEC-005** | **Missing Auth Check on `GET /edu/quizzes/{id}/prerequisites`** | `routes/api/edu_learning.php:234`, `EduQuizzes.php:299-351` | **High** | Any user can probe any quiz ID's prerequisites. Check `canTakeQuiz` or `canManageQuiz`. |
| **EDU-SEC-006** | **Over-broad `$auth->isAdmin` Bypasses** | `EduScores.php:17, 357`, `EduReportCard.php:22`, `EduCertificates.php:22`, `EduMagazines.php:28` | **High** | `AuthContext::$isAdmin` is `true` for *any* member-staff (e.g., Library/Inventory admin), granting them full access to student scores, report cards, and certificates. Check specific `education.*` permissions instead. |
| **EDU-SEC-007** | **10 Dead `education.*` Permissions** | `Auth/Catalog.php:55-71` | **Medium** | `education.classes`, `curriculum`, `lessons`, `materials`, `materials_approve`, `quizzes`, `exams`, `assessments`, `marks`, `settings` are never checked anywhere. Wire them or consolidate. |
| **EDU-SEC-008** | **Cross-Course Teacher Escalation** | `EduLearning.php:74-77`, `Edu.php:78-79` | **Medium** | `canEditSubject` grants edit rights across *all* courses sharing `subject_id`; `Edu::isModerator` grants `education.content` holders class/enrollment/mark management. |
| **EDU-SEC-009** | **Teacher Cross-Course Student Data Leakage** | `EduScores.php:357-386`, `EduReportCard.php:22-43` | **Medium** | Teaching 1 course in a class lets a teacher view the student's scores/report card for *all* courses; `EduScores::forStudent` also leaks non-finalized `edu_course_outcomes`. |
| **EDU-SEC-010** | **`EduLearning::search` Leaks Unenrolled Courses/Quizzes/Assignments** | `EduLearning.php:1093-1208` | **Medium** | Filters subjects/lessons/materials but returns `courses`, `classes`, `assignments`, `quizzes` without enrollment checks. |

---

## 16. UI and Navigation Audit

| ID | Finding | Location | Severity | Details |
|---|---|---|---|---|
| **EDU-UI-001** | **Selection Review 422 Validation Failure** | `selections_admin.dart:274-278` | **Critical** | Sends `'department'` instead of `'department_name'`/`'department_id'` to strict `POST /selections/{id}/reviews`. |
| **EDU-UI-002** | **Legacy Course Submissions 404 & Format Crash** | `edu_screens.dart:2075, 2128, 2153-2154`, `superapp_repositories.dart:46-48` | **Critical** | Calls `GET /edu/assignments/{id}/submissions` expecting `{assignment, submissions}` (backend returns `List`) and calls non-existent `PUT /edu/submissions/{id}/grade` (404). |
| **EDU-UI-003** | **`member_groups` Type Mismatch** | `edu_manage.dart:724` vs `EduSchemas.php:71` | **High** | Sends `List<String>` while backend validates `Z::string()`. |
| **EDU-UI-004** | **Direct Material Upload Passes `subjectId` as `categoryId`** | `materials_admin.dart:372, 381` | **High** | Passes `selectedSubId` into `/edu/categories/$categoryId/grades/$grade/materials`. |
| **EDU-UI-005** | **Web File Upload Failures (11 Methods)** | `superapp_repositories.dart:22-24, 45, 121-123, 175, 186, 191, 196, 376, 391-393`, `library_repository.dart:220-226` | **High** | Accept only `String filePath` (`dart:io`), failing on Flutter Web. |
| **EDU-UI-006** | **Hardcoded `subjectId = 1` in Grade Explorer** | `edu_home.dart:394` | **Medium** | Tapping Grade 1–12 pills always pushes `/edu/subject/1/grade/$g`. |
| **EDU-UI-007** | **Hardcoded `_year = 2019` & Light-Mode Colors** | `edu_attendance_dashboard_screen.dart:50, 253, 281`, `edu_home.dart:247`, `progress_more.dart:376` | **Medium** | Hardcoded Ethiopian year `2019` and `Colors.white` / `_warmCream` break dark mode. |
| **EDU-UI-008** | **Swallowed Errors & Wrong Contextual Help Routes** | `materials_admin.dart:61`, `quizzes_admin.dart:63`, `edu_scores_screen.dart:76`, `edu_attendance_dashboard_screen.dart:186` | **Low** | `catch (_)` shows empty state instead of retry; `ContextualHelpButton` passes wrong `screenRoute`. |

---

## 17. API and Backend Audit

1. **Fatal Undefined Method Calls:**
   - `EduAssignments::teacherList` (`EduAssignments.php:576`) → `EduTeachers::myActiveCourses($auth->id)` (does not exist).
   - `EduAnnouncements::teacherList` (`EduAnnouncements.php:249`) → `EduTeachers::myActiveCourses($auth->id)` (does not exist).
   - `EduQuizzes::allAdminQuizzes` (`EduQuizzes.php:363`) → `EduTeachers::myCourseIds($auth->id)` (does not exist).
   - `EduAssignments::submit` (`EduAssignments.php:560`) → `$auth->user?->full_name` (`AuthContext` has `$auth->fullName`, no `$user` property).
2. **Inline Route Logic Bypassing Services:** `routes/api/edu_learning.php:235-281` (`POST courses/{id}/assessments/ensure-final`) performs raw DB inserts without `Edu::assertWeightWithin100` or `Audit::log`.
3. **Report Export Whitelist Drift:** `ReportExport::KINDS` (`ReportExport.php:28`) omits `'education-scores'` and `'education-activity'` even though `permissionsFor()` and `build()` implement both.
4. **Dashboard Score Leak:** `EduDashboard::progress` (`EduDashboard.php:391-412`) exposes `edu_quiz_attempts` `auto_score + manual_score` ignoring `needs_grading`, `results_release_at`, and `edu_scores.status`.

---

## 18. Test Coverage and Verification Results

### 18.1 Isolated Live PHPUnit Execution (SQLite `:memory:`, 2026-12-04)
Command: `php vendor/bin/phpunit` across 21 Education & Selection unit test files (`tests/Unit/Edu*.php`, `tests/Unit/Education*.php`, `tests/Unit/SelectionsTest.php`):
- **Result:** **123 tests, 725 assertions — 106 Passed, 14 Errors, 3 Failures** (Exit code 1).
- **14 Errors (Test Schema Drift):** `EducationClosingExamAndLibraryTest` and `EduResultsPipelineTest` construct minimal inline SQLite schemas in `setUpSchema()` that were not updated for `2026_11_29_000001` (`items.tracking_mode`) and `2026_11_30_000001` (`edu_quizzes.counts_toward_result`).
- **3 Failures (Real Code/Test Divergence):**
  1. `EducationCleanupAndNotificationTest::test_editor_restricted_in_normal_view_but_can_manage_in_admin_panel` (line 272): `EduLearning::subjectGradeContent` did not throw `GRADE_ACCESS_DENIED` for `education.content` holder because `isEditor()` bypasses grade restrictions.
  2. `EducationLibraryAndCatalogTest::test_physical_book_copies_management` (line 371): Expected 1 copy after `deleteCopy`, got 2.
  3. `EducationLibraryAndCatalogTest::test_cannot_delete_physical_copy_on_active_loan` (line 540): Expected 0, got 1.
- **Integration Suite (`tests/Integration/`):** All skipped locally because `IntegrationTestCase` requires MariaDB `mh_app_test` (unavailable in local environment).

### 18.2 Isolated Live Flutter Test Execution (2026-12-04)
Command: `flutter test --no-pub test/edu_learning_test.dart test/quiz_navigation_router_test.dart test/stage1_education_hiding_test.dart`:
- **Result:** **13 tests Passed, 2 Load/Compile Errors**.
- `edu_learning_test.dart` (6/6 passed) and `quiz_navigation_router_test.dart` (7/7 passed) passed cleanly; `stage1_education_hiding_test.dart` failed to compile (`Undefined name 'main'`).

---

## 19. Data Integrity Findings

1. **Missing Foreign Keys Across Post-Baseline Tables:** `edu_classes` (`academic_year_id`, `term_id`, `level_id`), `edu_courses` (`subject_id`, `term_id`), `edu_course_teachers`, `edu_course_enrollments`, `edu_course_outcomes`, `edu_retakes`, `edu_assignment_submissions`, `edu_submission_versions`, `program_edu_classes`, `attendance_edu_classes`, `selection_reviews`, `selection_feedback`, and `books`/`library_*` lack DB-level FKs.
2. **Dropped Library FK (`2026_11_25_000001`):** `lr_item_fk` on `library_requests.item_id` was dropped without adding an FK to `books.id`.
3. **Swallowed Constraint Failures:** `2026_10_20_000003` (`edu_scores` PK), `2026_10_26_100000` (`library_requests` unique), and `2026_10_30_000001` (material indexes) wrap DDL in `try/catch`, risking silent missing constraints.
4. **Missing Unique Constraint on `edu_subjects(category_id, grade)`:** Allows accidental duplicate grade-subject rows.
5. **`edu_assignments` Schema Drift:** Baseline DBs vs fresh `2026_10_30_000001` DBs differ in legacy columns (`is_group`, `late_policy`, `late_until`, `publish_at`).

---

## 20. Existing Defects and Inconsistencies (Master Register)

All critical/high defects are cross-referenced above:
- **Security:** `EDU-SEC-001` through `EDU-SEC-010`.
- **Backend Runtime/Logic:** `EduAssignments::teacherList` / `EduAnnouncements::teacherList` / `EduQuizzes::allAdminQuizzes` fatal `EduTeachers` calls; `EduAssignments::submit` `$auth->user` null-safe bug; `EduDashboard::progress` unreleased quiz score leak; `EDU-ATT-001` (4 attendance formulas); `EDU-DUP-002` (5 grading formulas); `ReportExport::KINDS` omission; `ensure-final` inline route bypass.
- **Frontend/Wiring:** `EDU-UI-001` through `EDU-UI-008`; `EDU-DISC-001` through `EDU-DISC-008`.

---

## 21. Single-Source-of-Truth Recommendations

| Domain | Canonical Source of Truth | Retire / Consolidate |
|---|---|---|
| **Assignments & Submissions** | `EduAssignments.php` + `edu_assignment_submissions` + `edu_submission_versions` + `EduAssignmentsScreen` | Merge `group_id`/`is_group`/versions into `EduAssignments`; retire `edu_submissions` & `EduCourseScreen._SubmissionsScreen` legacy endpoints. |
| **Assessments & Grading** | `edu_assessments` + `edu_scores` (`EduMarks`) + `EduOutcomes` (`AcademicGradingEngine`) | Unify `EduReportCard`, `EduScores::forPeriod`, `Edu::myResults`, `Selections` onto one grading engine; add automatic highest-retake-mark rule. |
| **Education Attendance** | `programs` + `attendance` + `attendance_edu_classes` (`Attendance.php` + `EduAttendance.php`) | Keep `edu_attendance` read-only for `< 2026-10-20`; unify rate formula across `Edu::attendanceSummary` & `EduAttendance::dashboard`. |
| **Curriculum Structure** | `edu_levels` (`G1`–`G12`) + `edu_categories` (7 subjects) + `edu_subjects(category_id, grade)` | Add `UNIQUE(category_id, grade)`; remove dead `EDU_STRICT_CURRICULUM_GATE` flag or enforce consistently. |
| **Teacher Assignments** | `edu_course_teachers` (synced to `edu_courses.teacher_user_id` cache) | Add missing `myActiveCourses`/`myCourseIds` on `EduTeachers` (or call `Edu::myTeachingCourseIds`). |
| **Library Books** | `books` table + `Library.php` / `LibraryCirculation.php` | Remove duplicated book columns from `items`; rename `item_id` or enforce `books` integrity. |
| **Mezmur Selection Exam Source** | `edu_scores` (`status = 'published'`) + dedicated `selection_exam_scores` (manual override) | Stop reading `approved` (unpublished) marks; keep manual selection scores isolated & audited. |

---

## 22. Proposed Consolidated Target Architecture

```mermaid
flowchart TB
    subgraph Client["Flutter Mobile & Web (Unified App)"]
        UI_Learn["Learning & Quizzes UI"]
        UI_Class["Unified Classroom UI (Assignments, Announcements, Assessments)"]
        UI_Results["Progress, Report Cards & Certificates UI"]
        UI_Admin["Consolidated Edu Admin Hub"]
        UI_Sel["Mezmur Selection UI (with Manual Exam Entry)"]
    end

    subgraph API["Laravel API v1 (Thin Routes + Centralized Policy)"]
        Gate["ModuleGate + Granular RBAC (17 permissions enforced)"]
    end

    subgraph Services["Canonical Domain Services"]
        S_Learn["EduLearning & EduQuizzes"]
        S_Assign["EduAssignments (Unified + Versions + Groups)"]
        S_Grade["AcademicGradingEngine (EduMarks + EduOutcomes + EduReportCard)"]
        S_Att["Unified AttendanceEngine (Programs + EduAttendance)"]
        S_Sel["Selections (Published Exams + Audited Manual Entry + 5pt Bonus Cap <=30)"]
    end

    subgraph DB["MariaDB Canonical Schema (Enforced FKs)"]
        DB_Curr["edu_levels / edu_categories / edu_subjects / edu_lessons"]
        DB_Grade["edu_assessments / edu_scores / edu_course_outcomes / edu_certificates"]
        DB_Att["programs / attendance / attendance_edu_classes (+ read-only edu_attendance)"]
        DB_Sel["holiday_selections / selection_results / selection_exam_scores"]
    end

    Client --> Gate --> Services --> DB
```

---

## 23. Prioritized Correction and Implementation Recommendations

### P0 — Critical Security & Runtime Crash Fixes (Immediate)
1. **Fix Certificate & Quiz IDORs (`EDU-SEC-001..005`):** Add `checkManage($auth)` / `$cert->user_id === $auth->id` checks to `EduCertificates::list`, `eligible`, `renderPdf`; replace `ModuleGate::allows` in `EduQuizzes::allAdminQuizzes` with `Edu::isModerator`; gate `EduQuizzes::checkPrerequisites`.
2. **Fix Fatal `EduTeachers` & `AuthContext` Calls (`EDU-DISC-007`):** Implement `EduTeachers::myActiveCourses` / `myCourseIds` (or call `Edu::myTeachingCourseIds`) and fix `$auth->user?->full_name` → `$auth->fullName` in `EduAssignments::submit`.
3. **Fix Selection Review 422 (`EDU-UI-001`):** Update `selections_admin.dart:274` to send `'department_name'` / `'department_id'`.
4. **Fix Legacy Submissions Crash (`EDU-UI-002`):** Point `EduCourseScreen._SubmissionsScreen` to `EduAssignments` endpoints (`GET /edu/teacher/assignments/{id}/submissions` & `POST /edu/teacher/submissions/{id}/grade`) or replace with `EduAssignmentsScreen`.
5. **Fix `EduDashboard::progress` Score Leak:** Apply `EduQuizzes::scoreVisible` rules to `recent_activities`.

### P1 — High-Priority Architecture, Integration & Mezmur Selection
6. **Tighten `$auth->isAdmin` Bypasses (`EDU-SEC-006`):** Replace `$auth->isAdmin` in `EduScores`, `EduReportCard`, `EduCertificates`, `EduMagazines` with explicit `education.*` permissions.
7. **Mezmur Selection Enhancements (Part 6):** Restrict `Selections::courseParts` to `s.status = 'published'`, cap `bonus.max` at `5` (total `<= 30`), and add audited `selection_exam_scores` for Education Admin / Super Admin manual entry.
8. **Consolidate Assignments & Grading (`EDU-DUP-001`, `EDU-DUP-002`):** Retire `edu_submissions` after migrating versions/groups to `EduAssignments`; unify grading formulas and add automatic highest-retake-mark rule in `EduOutcomes`.
9. **Unify Attendance Formulas (`EDU-ATT-001`):** Merge `attendance.late -> present` in `Edu::attendanceSummary` and include pre-cutover `edu_attendance` + unrecorded closed sessions consistently in `EduAttendance::dashboard`.
10. **Fix Remaining UI-Backend Contracts (`EDU-UI-003..005`):** Fix `member_groups` string serialization, `materials_admin.dart` `subjectId`/`categoryId` mismatch, and add `Uint8List` Web upload support to the 11 upload methods.

### P2 — Medium-Priority Parity, Cleanup & Database Hardening
11. **Build Missing Flutter UIs (`EDU-DISC-001..005`):** Add Report Card viewer/PDF download, Certificates screen, Retake approval queue, Lesson lock toggle, and fix hardcoded `subjectId = 1` / `_year = 2019` / dark-mode colors.
12. **Wire or Consolidate Dead Permissions (`EDU-SEC-007`)** and fix `EduLearning::search` enrollment filtering (`EDU-SEC-010`).
13. **Retire Orphan Screens & Tables:** Remove `edu_academic_calendar.dart`, `units_lessons_admin.dart`, `MyAttendanceScreen`, and archive unused `selection_config_versions`/`evaluators`/`scores`.
14. **Schema Hardening & Test Alignment:** Add missing FKs, `UNIQUE(category_id, grade)` on `edu_subjects`, update inline SQLite schemas in `EduResultsPipelineTest` / `EducationClosingExamAndLibraryTest`, and fix `stage1_education_hiding_test.dart` `main()`.

---

## 24. Dependencies and Implementation Risks

- **Data Migration Risk:** Consolidating `edu_submissions` into `edu_assignment_submissions` and adding FKs to post-baseline tables requires pre-flight orphan-record checks on production MariaDB before applying `ALTER TABLE` constraints.
- **API Compatibility Risk:** Retiring legacy `Edu` assignment/attendance endpoints must preserve backward compatibility for older mobile APKs via versioned deprecation or server-side aliases until forced app update.
- **Permission Regression Risk:** Replacing `$auth->isAdmin` with explicit `education.*` checks requires auditing production role assignments so legitimate Education staff are not locked out.

---

## 25. Final Readiness Assessment

- **Overall Education Module Readiness:** **Conditionally Functional — Not Production-Clean (Action Required).**
- **Safe for Current Use:** Core curriculum browsing, lesson reading, quiz taking, and unified program attendance work for standard student flows.
- **Blocking Issues Requiring Remediation Before Full Sign-Off:**
  1. **Critical IDORs** on certificates and admin quizzes (`EDU-SEC-001..004`).
  2. **Fatal PHP errors** for non-moderator teachers in assignments, announcements, and quizzes (`EDU-DISC-007`).
  3. **Broken UI flows** in Mezmur Selection reviews (`EDU-UI-001`), course submissions (`EDU-UI-002`), course `member_groups` (`EDU-UI-003`), and direct materials (`EDU-UI-004`).
  4. **Mezmur Selection Part 6 gaps** (unpublished `approved` marks currently included; no manual selection-only exam entry; bonus max defaults to 30 instead of 5).


---

# PART 12 — REAL APPLICATION FUNCTIONAL TESTING (CHROME WEB + PHYSICAL ANDROID MOBILE DEVICE)

**Test Date:** 2026-12-05  
**Test Mode:** Non-destructive, read-only functional QA against live deployment (`https://app.hersolan.pro`). No church member records, student profiles, examination marks, attendance records, or device bindings were modified.

---

## 26. Test Environment & Application Versions

### 26.1 Google Chrome (Flutter Web)
- **Application URL:** `https://app.hersolan.pro/` (unauthenticated redirects to `/#/login`).
- **App Version / Build:** `version.json` reports `{"app_name":"mezmur_zelideta","version":"1.5.3","build_number":"39","package_name":"mezmur_zelideta"}`; bootstrap script loads `flutter_bootstrap.js?v=1.5.3_34`; Settings → About displays `Version 1.5.3`.
- **Service Worker & Cache:** `https://app.hersolan.pro/assets/packages/flutter_local_notifications_web/web/` is `activated`; `caches.keys()` is `[]` (no `flutter_service_worker.js` app-shell cache). `GET https://app.hersolan.pro/sqflite_sw.js` remained `[pending]` during initial load.
- **Browser Console / Platform Warnings (Non-fatal):**
  - `Firebase not configured — push disabled (Null check operator used on a null value)`
  - `schedule program alarm failed: Unsupported operation: Int64List not supported on the web.` (48 occurrences post-login)
  - `schedule daily sinksar notification failed: Unsupported operation: zonedSchedule() is not supported on the web`
  - Chrome DevTools form accessibility notice: `A form field element should have an id or name attribute` (2 fields on login).

### 26.2 Physical Android Mobile Device (USB Debugging / ADB)
- **Device:** Samsung Galaxy S22 (`SM_S901U`, `product:r0qsqw`, ADB serial `R5CT11C8HYL`).
- **Package ID:** `com.mezmur.zelideta`
- **Installed Build:** `versionName=1.5.3`, `versionCode=39`, `minSdk=24`, `targetSdk=35`, `lastUpdateTime=2026-12-04 23:41:52` (matches `mobile/mobile/pubspec.yaml` `1.5.3+39` and deployed web `build_number: 39`).
- **Backend Target:** Live production API (`https://app.hersolan.pro/api/v1`).

### 26.3 Authorized Test Accounts Used
1. **Admin Account (`0949762436`):** `ዮናስ ታረቀኝ` (`id: 1`, `member_id: መ/ሕ/ወ/001`, `account_type: admin`, `role: high_admin` / `ከፍተኛ አስተዳዳሪ`, `module_access: {mezmur: true, education: true}`).
2. **User / Teacher-Student Account (`0911223344`):** `Ayele Mamo` (`member_id: መ/ሕ/ወ/033`, `account_type: user`, `Youth & Adult`, active teacher for `ትምህርተ ሃይማኖት (6ኛ ክፍል)` with `0` enrolled students, not enrolled in any class, no admin panel access).

---

## 27. Chrome Testing Results (`https://app.hersolan.pro`)

Tested in an isolated Chrome context (`isolatedContext=qa-admin`):
- **Admin Account (`0949762436`):**
  - **PASS:** Login (`POST /api/v1/auth/login [200]`), Hub (`/hub` — Stage 1 Education hiding is **not** active for this account), Education Home (`/#/edu`, `GET /edu/me/dashboard [200]`), Classes (`/#/edu/classes`, `GET /edu/overview [200]`), Learn/Subjects (`/#/edu/learn`), Progress (`/#/edu/progress`), Assignments (`/#/edu/assignments` — both `My Work` and `Teacher Desk` load `[200]`), Announcements (`/#/edu/announcements`), Self-Service (`/#/edu/services`), My Scores (`/#/edu/my-scores`), Library (`/#/edu/library`).
  - **PASS:** All Education Admin screens (`/#/edu/admin`, `/#/edu/manage`, `/#/edu/registrations`, `/#/edu/courses`, `/#/edu/content`, `/#/edu/content/materials`, `/#/edu/admin/quizzes`, `/#/edu/admin/scores`, `/#/edu/admin/attendance`, `/#/edu/admin/grades`, `/#/edu/admin/magazines`, `/#/edu/admin/catalog`, `/#/edu/admin/progression-settings`, `/#/edu/review`) loaded `200 OK` without JS crashes.
  - **PASS:** Connected Admin & Member screens (`/#/admin`, `/#/admin/attendance`, `/#/admin/selections` list + `ሙከራ` detail, `/#/admin/reports`, `/#/admin/users`, `/#/admin/guidance`, `/#/settings`, `/#/settings/me`, `/#/settings/attendance`).
  - **PASS:** Redirects (`/#/edu/certificates` → `/#/edu`, `/#/edu/retakes` → `/#/edu/services`, `/#/edu/calendar` → `/#/edu`), browser Back/Forward history, `F5` page refresh on `/#/edu/learn` (0 console errors), and Logout (`POST /api/v1/auth/logout [200]`).
- **User Account (`0911223344`):**
  - **BLOCKED:** `POST /api/v1/auth/login` returned **`409 Conflict`** (*"Account is on another device — This account is registered on another device. Ask an administrator to reset your device to sign in here"*), because `0911223344` is device-bound to the physical Android phone (`SM_S901U`). Consequently, student-role Chrome flows and Chrome RBAC boundary tests could not be executed without mutating device bindings.

---

## 28. Physical Android Device Testing Results (`SM_S901U`)

- **Admin Account (`0949762436`):**
  - **PASS:** Hub screen (`android_01_launch.png`), Education Home (`android_03_edu_home.png`), Classes (`android_05_classes.png`), Progress (`android_06_progress.png`), Settings (`android_08_settings.png`), Admin Panel (`android_12_admin_panel.png`), Holiday Service Selection list & `ሙከራ` detail (`android_16_holiday_selections.png`, `android_17_selection_detail.png`), Quizzes & Assessments Admin (`android_21_quizzes_admin.png`), Sign out flow (`android_23_login.png`, `android_24_login_screen.png`).
  - **FAIL (Reproduced `EDU-UI-006`):** Tapping `Grade 2` pill in `Curriculum Explorer & Management` on `EduHomeScreen` opens `Grade 2 Content` showing **`"Subject not found"`** (`android_04_grade2.png`) because `subjectId = 1` is hardcoded (`/edu/subject/1/grade/2`).
  - **FAIL (Visual / Contrast Defect):** On `EduAssignmentsScreen` (`android_09_assignments.png`, `android_10_teacher_desk.png`), the unselected tab label (`Teacher Desk` or `My Work`) renders in near-invisible white/light text on the light background.
  - **FAIL (Metric Consistency):** `Overall Progress` on `EduHomeScreen` displays `0 / 13` alongside `2%` (`android_03_edu_home.png`).
- **User / Teacher Account (`0911223344` — `Ayele Mamo`):**
  - **PASS:** Login (`android_25_student_home.png` — Amharic onboarding Guidance modal displayed), Education Library (`android_29_student_library.png`), Teacher Course screen `ትምህርተ ሃይማኖት (6ኛ ክፍል)` (`android_33_teacher_course.png` with Students, Assignments, Score Entry, Quizzes, Outcomes tabs), Settings & Role-based Drawer hiding (`Admin panel` and `Manage Guidance` properly hidden in `android_30_student_drawer.png` and `android_35_student_mydata.png`).
  - **FAIL (Live Data/Access Mismatch):** On `EduHomeScreen` (`android_26_student_edu_home.png`), `Ayele` is shown `My Class Subjects` for **Grade 7** (`መሠረተ ሃይማኖት Grade 7`, etc.), even though `Class` screen (`android_31_student_class_loaded.png`) shows `Not enrolled in any class yet` (`እስካሁን በየትኛውም ክፍል አልተመዘገቡም`). Tapping any of those Grade 7 subjects (`android_34_subject_detail.png`) fails with **`403 GRADE_ACCESS_DENIED: "You are not assigned to Grade 7"`**.
  - **FAIL (Teacher Assignment Desk Hidden):** Although `Ayele` is an active teacher on `ትምህርተ ሃይማኖት (6ኛ ክፍል)` (`android_31_student_class_loaded.png`), opening `Assignments` (`android_32_teacher_assignments_0911.png`) shows only student filter chips and **hides the `Teacher Desk` tab** (preventing non-moderator teachers from using `EduAssignmentsScreen` to create/grade assignments).

---

## 29. Role-Based Testing Results

| Role | Platform Tested | Permitted Operations Verified | Forbidden / Boundary Operations Verified | Status |
|---|---|---|---|---|
| **Super Admin / High Admin (`0949762436`)** | Chrome + Android | Full Hub, Edu Home, Edu Admin, Quizzes Admin, Attendance Dashboard, Mezmur Selection, Reports, Users, Guidance | N/A (full admin) | **PASS** (read-only) |
| **Education Admin** | Chrome + Android (via `high_admin`) | Covered via `0949762436`; dedicated isolated `education.manage`-only account not available | Dedicated non-super-admin `education.*` test account unavailable | **PARTIAL** |
| **Teacher (Non-Moderator, `0911223344`)** | Android | Can open `EduCourseScreen` (`ትምህርተ ሃይማኖት 6ኛ ክፍል`) and its tabs | `Teacher Desk` tab hidden in `EduAssignmentsScreen`; `EduAssignments::teacherList` & `EduQuizzes::allAdminQuizzes` bugs noted in backend | **PARTIAL / FAIL** |
| **Regular Student (`0911223344`)** | Android (Chrome **BLOCKED** by `409` device lock) | Library, Progress, Settings, Drawer hides `Admin panel` | `EduHome` shows Grade 7 subjects that return `403 You are not assigned to Grade 7` | **PARTIAL / FAIL** |
| **Restricted Student (Edu disabled)** | Neither | Not available in production test accounts | Untested | **BLOCKED** |

---

## 30. Education Admin, Teacher & Student Workflow Results (12.3, 12.6, 12.7)

> **Production Safety Note:** Write/mutation operations (creating test students, classes, lessons, quizzes, assignments, entering/publishing exam marks, or marking attendance) were **not** executed against `https://app.hersolan.pro` to preserve real church records. They are classified as **BLOCKED (Production Safety)** and cross-referenced with our isolated PHPUnit verification in Section 18.

| Workflow Area | Chrome (`0949762436`) | Android (`0949762436` / `0911223344`) | Status | Notes |
|---|---|---|---|---|
| **Student & Class Management** | Read/List **PASS**; Create/Edit **BLOCKED** | Read/List **PASS**; Create/Edit **BLOCKED** | **PARTIAL** | Lists, registration classes, and course rosters load cleanly; mutations blocked for prod safety. |
| **Academic Year & Term** | **PARTIAL** (`/edu/calendar` redirects) | **PARTIAL** | **PARTIAL** | Backend active; standalone calendar screen redirected away. |
| **Curriculum & Subjects** | **PASS** (`/edu/learn`, `/edu/content`, `/edu/admin/grades`) | **FAIL** (`Grade 2` pill → `Subject not found`; `0911223344` Grade 7 `403`) | **FAIL** | Hardcoded `subjectId = 1` and `EduDashboard` vs `EduLearning` enrollment mismatch. |
| **Lesson Management & Locking** | Read **PASS**; Lock/Create **BLOCKED** | Read **PASS**; Lock toggle **NOT IMPLEMENTED** in UI | **PARTIAL** | Lesson lock toggle missing from Flutter UI (`EDU-DISC-004`). |
| **Quiz Management & Taking** | Admin list **PASS**; Take/Create **BLOCKED** | Admin list **PASS** (`7 Total`); Take/Create **BLOCKED** | **PARTIAL** | Isolated PHPUnit verified scoring; live prod writes blocked. |
| **Assignment Management** | `My Work` & `Teacher Desk` **PASS** (`0949762436`) | `Teacher Desk` tab invisible text (`0949762436`), hidden for non-mod teacher (`0911223344`) | **FAIL** | Contrast defect + non-moderator teacher gating defect. |
| **Examination & Assessments** | Read **PASS** | `EduCourseScreen` tabs **PASS**; Mark entry/publish **BLOCKED** | **PARTIAL** | Mutations blocked for prod safety. |
| **Attendance (Edu & Unified)** | Dashboard **PASS** (`2019 ዓ.ም`) | Settings `My attendance` **PASS**; Mark/Edit **BLOCKED** | **PARTIAL** | Legacy `EduAttendanceScreen` retired. |
| **Academic Results & Report Cards** | Scores **PASS**; Report Card UI **NOT IMPLEMENTED** | Progress **PASS** (`0/13 = 2%`); Report Card UI **NOT IMPLEMENTED** | **PARTIAL** | `EduReportCard` & `EduCertificates` have no Flutter UI. |

---

## 31. Indirect Integration & Mezmur Service Selection Results (12.4 & 12.5)

- **Indirect Integrations Tested (Read-Only):**
  - **Member Profiles / User Data (`/settings/me`):** **PASS** on Chrome & Android (shows member ID, QR card, classes, departments).
  - **Guidance & Onboarding:** **PASS** on Android (`0911223344` Amharic onboarding sheet rendered cleanly on Hub) and Chrome (`/admin/guidance`).
  - **Library (`timhirt` domain):** **PASS** on Chrome & Android (`android_29_student_library.png`).
  - **Reports & Users (`/admin/reports`, `/admin/users`):** **PASS** on Chrome (`0949762436`).
- **Mezmur Service Selection (`/#/admin/selections` & Android `Holiday service selection`):**
  - **Existing Functionality Verified:** Selection list (`3` items) and `ሙከራ` detail screen load cleanly on both Chrome and Android (`android_16_holiday_selections.png`, `android_17_selection_detail.png`), displaying component weights (`Course attendance 20`, `Exam 0`, `Mezmur attendance 60`, `Contribution 10`, `Participation 10`), `bonus (<= 30)` formula, and candidate qualification statuses (`Qualified: 2`, `Not qualified: 23`, `Missing data: 25`).
  - **Proposed Requirements (Part 6) Status:**
    - *Mezmur attendance 5-pt bonus cap & independence:* Independence & `<= 30` total cap exist in backend; 5-pt bonus max enforcement **NOT IMPLEMENTED** (defaults to 30).
    - *Manual selection-specific exam result entry (Education Admin / Super Admin):* **NOT IMPLEMENTED** in backend or UI (`SelectionDetailScreen` has no exam entry controls).
    - *Selection Review Submission (`POST /selections/{id}/reviews`):* Known `422` payload key mismatch (`'department'` vs `'department_name'`) in `selections_admin.dart:274` (mutation not executed on prod).

---

## 32. Cross-Platform Consistency Matrix (12.10)

| Function | Chrome (`https://app.hersolan.pro`) | Android (`SM_S901U`, `1.5.3+39`) | Backend | Result |
|---|---|---|---|---|
| **Student management** | **PASS** (List/View for Admin); **BLOCKED** (Student `409` device lock) | **PASS** (List/View + Role Drawer hiding) | **PASS** (API `200`) | **PARTIAL** |
| **Class management** | **PASS** (`/edu/classes`, `/edu/manage`) | **PASS** (`Class` tab, `EduCourseScreen`) | **PASS** | **PASS** (Read) |
| **Subject management** | **PASS** (`/edu/learn`, `/edu/content`) | **FAIL** (`Grade 2` pill → `Subject not found`; `0911223344` Grade 7 → `403`) | **PASS** (`403` enforced) | **FAIL** |
| **Lesson locking** | **BLOCKED** (No lock toggle in UI; prod write blocked) | **BLOCKED** (No lock toggle in UI) | **PASS** (Unit-tested) | **PARTIAL** |
| **Quiz grading** | **PASS** (Admin list); **BLOCKED** (Submit/Grade prod) | **PASS** (Admin list); **BLOCKED** (Submit/Grade prod) | **PARTIAL** (`allAdminQuizzes` IDOR) | **PARTIAL** |
| **Assignment submission** | **PASS** (UI loads for Admin) | **FAIL** (`Teacher Desk` contrast bug; hidden for non-mod teacher `0911223344`) | **FAIL** (`teacherList` fatal bug; legacy `404`) | **FAIL** |
| **Examination results** | **PASS** (`/edu/my-scores`, `/edu/admin/scores`); Report Card **NOT IMPLEMENTED** | **PARTIAL** (Progress `0/13 = 2%`); Report Card **NOT IMPLEMENTED** | **PARTIAL** (5 divergent formulas) | **PARTIAL** |
| **Attendance** | **PASS** (`/edu/admin/attendance`, `/admin/attendance`, `/settings/attendance`) | **PASS** (`Settings → My attendance`) | **PARTIAL** (4 divergent rate formulas) | **PARTIAL** |
| **Academic reports** | **PASS** (`/admin/reports`, `/edu/admin/scores`); PDF Report Card **NOT IMPLEMENTED** | **NOT IMPLEMENTED** (PDF Report Card missing) | **PASS** (`EduReportCard` exists) | **PARTIAL** |
| **Mezmur selection** | **PASS** (List & Detail read) | **PASS** (List & Detail read) | **PARTIAL** (Review `422` in UI; no manual exam entry) | **PARTIAL** |

---

## 33. Platform-Specific & Reproducible Defect Register

### 33.1 Mobile-Specific & Web-Specific Defects
- **Web-Specific:**
  1. `sqflite_sw.js` stays `[pending]` on initial load; `Int64List` alarm scheduling (48 console errors) and `zonedSchedule()` fail on Web; Firebase push logs null-check warning.
  2. Flutter Web login `PIN` field drops leading character under automated `fill_form` (requires keystroke typing).
  3. 11 file upload methods in `EduRepository`/`LibraryRepository` only accept `String filePath` (`dart:io`) and are incompatible with Flutter Web (`EDU-UI-005`).
- **Mobile-Specific / Observed on Android (`SM_S901U`):**
  1. **Phone Login Validation UX:** Typing `0911223344` displayed *"Enter a valid Ethiopian phone number (e.g. 0911223344)"* before focus/field submission settled (`android_25_student_home.png`).
  2. **Tab Contrast Defect:** `EduAssignmentsScreen` unselected tab label (`Teacher Desk` / `My Work`) renders white-on-light-background (`android_09_assignments.png`, `android_10_teacher_desk.png`).

### 33.2 Reproducible Live Defects (Part 12)
| ID | Role / Platform | Screen / Endpoint | Reproduction & Actual Behavior | Severity |
|---|---|---|---|---|
| **QA-DEF-001** | Admin / Android | `EduHomeScreen` → `Grade 2` pill (`/edu/subject/1/grade/2`) | Displays **`"Subject not found"`** (`android_04_grade2.png`) due to hardcoded `subjectId = 1` (`EDU-UI-006`). | **High** |
| **QA-DEF-002** | User/Teacher (`0911223344`) / Android | `EduHomeScreen` → `My Class Subjects` (`Grade 7`) | Home lists Grade 7 subjects (`android_26_student_edu_home.png`) despite no active class enrollment (`android_31_student_class_loaded.png`); tapping any opens **`403 "You are not assigned to Grade 7"`** (`android_34_subject_detail.png`). | **High** |
| **QA-DEF-003** | Non-Mod Teacher (`0911223344`) / Android | `EduAssignmentsScreen` | User teaches `ትምህርተ ሃይማኖት (6ኛ ክፍል)`, yet `Teacher Desk` tab is hidden (`android_32_teacher_assignments_0911.png`). | **High** |
| **QA-DEF-004** | Admin (`0949762436`) / Android | `EduAssignmentsScreen` | Unselected tab label (`Teacher Desk` / `My Work`) is white-on-light-background (`android_09_assignments.png`, `android_10_teacher_desk.png`). | **Medium** |
| **QA-DEF-005** | Both (`0949762436` & `0911223344`) / Android | `EduHomeScreen` (`Overall Progress`) | Displays `0 / 13` alongside **`2%`** (`android_03_edu_home.png`, `android_26_student_edu_home.png`). | **Low** |
| **QA-DEF-006** | User (`0911223344`) / Chrome | Login (`POST /api/v1/auth/login`) | Returns **`409 Conflict`** because account is bound to physical Android device; blocks multi-device student testing. | **Blocked (Env)** |

---

## 34. Evidence & Artifact References
- **Android ADB Screenshots (`C:\Users\HP\.gemini\antigravity\brain\b782f227-3275-4883-8039-e0a7452852f3\scratch\`):**
  - `android_01_launch.png` (Hub), `android_03_edu_home.png` (Admin EduHome `0/13 = 2%`), `android_04_grade2.png` (`Subject not found`), `android_05_classes.png`, `android_06_progress.png`, `android_08_settings.png`, `android_09_assignments.png` & `android_10_teacher_desk.png` (white tab text), `android_12_admin_panel.png`, `android_16_holiday_selections.png`, `android_17_selection_detail.png` (`ሙከራ`), `android_21_quizzes_admin.png`, `android_25_student_home.png`, `android_26_student_edu_home.png`, `android_29_student_library.png`, `android_30_student_drawer.png`, `android_31_student_class_loaded.png`, `android_32_teacher_assignments_0911.png`, `android_33_teacher_course.png`, `android_34_subject_detail.png` (`403 You are not assigned to Grade 7`), `android_35_student_mydata.png`.
- **Chrome Browser Recordings:**
  - `C:\Users\HP\.gemini\antigravity\brain\794290ab-eb17-450c-ad83-c192efe0ef61\recording.mp4`
  - `C:\Users\HP\.gemini\antigravity\brain\794290ab-eb17-450c-ad83-c192efe0ef61\recording_2.mp4`

---

## 35. Overall Functional Coverage & Final Readiness Assessment

- **Overall Functional Test Coverage:**
  - **Admin Read/Navigation Coverage:** ~95% verified live across both Chrome (`https://app.hersolan.pro`) and physical Android (`SM_S901U`, `1.5.3+39`).
  - **Student & Non-Moderator Teacher Read/Navigation Coverage:** ~80% verified live on Android (`0911223344`); **BLOCKED** on Chrome due to `409` device lock.
  - **Write/Mutation Workflows (Create/Submit/Grade/Publish/Mark Attendance):** **BLOCKED** on live production to protect real church records; partially verified via isolated SQLite PHPUnit (`106/123` passed) and Flutter tests (`13` passed).
- **Final Launch Readiness Verdict:** **NOT READY FOR UNRESTRICTED EDUCATION / MEZMUR SELECTION LAUNCH.** While core read/browsing flows render cleanly on both Chrome and Android, launch must wait until:
  1. Critical IDORs (`EDU-SEC-001`–`004`) and fatal teacher crashes (`EDU-DISC-007`) are patched.
  2. Live reproduced defects (`QA-DEF-001` Grade pill `Subject not found`, `QA-DEF-002` `EduHome` Grade 7 `403` mismatch, `QA-DEF-003` Teacher Desk visibility, `EDU-UI-001` Selection Review `422`, `EDU-UI-002` Legacy Submissions `404`) are resolved.
  3. Mezmur Selection Part 6 requirements (`published`-only exams, `5`-pt bonus cap, audited manual exam entry) are implemented and verified in a staging environment with disposable test data.
