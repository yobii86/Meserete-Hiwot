# 04 — Database Documentation

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Document Purpose:** Provide an exact, verified specification of the MySQL/MariaDB server database schema, baseline/migration table count reconciliation, relationships, indexes, encryption, migrations, and the client SQLite v6 offline database.

---

## 1. Database Technology & Architecture

- **Server Engine:** MySQL 8.0 / MariaDB (`utf8mb4` / `utf8mb4_unicode_ci` for full Amharic/Geez script and Ethiopic numeral support).
- **Access Layer:** Domain services in `laravel/app/Mz/` query via Laravel Query Builder (`DB::table`), custom `MzBuilder` / `MzConnection`, and `Locks::named()` (MySQL `GET_LOCK` / `RELEASE_LOCK`).
- **Encryption at Rest:** Sensitive PII fields in `member_profiles` and encrypted payloads are sealed using AES-256-GCM (`MZ-Seal` via `App\Mz\Crypto\Seal` and `EncryptedColumns`), with HMAC-SHA256 blind indexes (`phone_bidx`) for exact matching.

---

## 2. Exact Table Count Reconciliation (Recalculated from Source)

Earlier reports cited `76` baseline tables, `90` migration-added tables, and `165` unique tables. Direct extraction from `laravel/database/baseline/schema.sql` and all **51** files in `laravel/database/migrations/` confirms the exact arithmetic:

| Metric | Verified Count | Explanation |
|---|---:|---|
| **Baseline Tables (`schema.sql`)** | **76** | Defined via `CREATE TABLE` in `laravel/database/baseline/schema.sql` (loaded by `2026_10_05_000000_baseline_schema.php`), containing **155** baseline foreign keys. |
| **Migration `CREATE` Statements** | **92** | Total `Schema::create` / `CREATE TABLE` calls across the 50 subsequent migration files. |
| **Unique Table Names in Migrations** | **90** | Two tables appear in two guarded migrations (`edu_magazines` inside MySQL/SQLite conditional branches in `2026_10_25_000002`, and `contribution_receipts` in `2026_10_27_000001` & `2026_10_28_000001` with `!Schema::hasTable` guards). |
| **Overlap with Baseline (`schema.sql`)** | **1** | `edu_assignments` exists in `schema.sql` and has a guarded `if (!Schema::hasTable('edu_assignments'))` block in `2026_10_30_000001`. |
| **Total Unique Application Tables** | **165** | Exact formula: `76 + 90 - 1 = 165` unique application tables (plus Laravel's `migrations` table = 166 in a migrated database). |

---

## 3. Entity-Relationship Diagrams

### 3.1 Core Identity, RBAC, Mezmur & Attendance

```mermaid
erDiagram
    users ||--o| member_profiles : "1:1 profile"
    users ||--o{ refresh_tokens : "sessions"
    users ||--o{ user_permissions : "direct grants"
    users ||--o{ user_permission_revocations : "revocations"
    roles ||--o{ role_permissions : "maps"
    permissions ||--o{ role_permissions : "granted to"
    departments ||--o{ user_departments : "members"
    departments ||--o{ department_admins : "admins"

    categories ||--o{ categories : "parent_id"
    categories ||--o{ mezmurs : "categorizes"
    mezmurs ||--o{ mezmur_tags : "tagged"
    tags ||--o{ mezmur_tags : "tags"
    users ||--o{ favorites : "favorites"
    mezmurs ||--o{ favorites : "favorited"
    users ||--o{ downloads : "downloads"
    mezmurs ||--o{ downloads : "downloaded"

    program_categories ||--o{ programs : "categorizes"
    programs ||--o{ program_participants : "targets"
    programs ||--o{ program_occurrence_overrides : "overrides"
    programs ||--o{ attendance_sessions : "opens"
    attendance_sessions ||--o{ attendance : "records"
    attendance ||--o| attendance_signatures : "signed"
    programs ||--o{ permission_requests : "excuses"
```

### 3.2 Education, Library, Property & Projects

```mermaid
erDiagram
    edu_academic_years ||--o{ edu_terms : "terms"
    edu_levels ||--o{ edu_classes : "grade level"
    edu_classes ||--o{ edu_enrollments : "students"
    edu_classes ||--o{ edu_courses : "courses"
    edu_courses ||--o{ edu_course_teachers : "teachers"
    edu_courses ||--o{ edu_assessments : "assessments"
    edu_assessments ||--o{ edu_scores : "scores"
    edu_courses ||--o{ edu_assignments : "assignments"
    edu_assignments ||--o{ edu_assignment_submissions : "submissions"
    edu_categories ||--o{ edu_subjects : "subjects"
    edu_subjects ||--o{ edu_units : "units"
    edu_units ||--o{ edu_lessons : "lessons"
    edu_quizzes ||--o{ edu_quiz_questions : "questions"
    edu_quizzes ||--o{ edu_quiz_attempts : "attempts"

    library_categories ||--o{ books : "categorizes"
    books ||--o{ library_copies : "physical copies"
    library_copies ||--o{ library_loans : "loans"
    books ||--o{ library_requests : "borrow requests"

    items ||--o{ borrowings : "borrowed"
    borrowings ||--o| borrowing_signatures : "signed"
    departments ||--o{ property_requests : "requests"

    departments ||--o{ projects : "owns"
    projects ||--o{ project_tasks : "tasks"
    projects ||--o{ project_budget_lines : "budgets"
    projects ||--o{ project_expenses : "expenses"
```

---

## 4. Complete Table Inventory by Domain (165 Unique Application Tables)

### 4.1 Authentication, Sessions & RBAC (13 Tables)
| Table | PK | Key Columns & Foreign Keys | Purpose |
|---|---|---|---|
| `users` | `id` | 35 cols: `full_name`, `phone`, `email`, `password_hash`, `account_type`, `status`, `role_id`→`roles.id`, `created_by`→`users.id` | Core user/admin accounts |
| `refresh_tokens` | `id` | 12 cols: `user_id`→`users.id`, `token_hash`, `family_id`, `device_id`, `revoked_at` | Rotating refresh token families |
| `revoked_access_tokens` | `jti`/`id` | `jti`, `user_id`, `expires_at` | Immediate JWT revocation list |
| `password_resets` | `id` | `user_id`→`users.id`, `code_hash`, `attempts`, `expires_at`, `used_at` | 6-digit OTP PIN reset tracking |
| `device_history` | `id` | `user_id`→`users.id`, `actor_id`→`users.id`, `device_id`, `device_name`, `event` | Device binding audit log |
| `roles` | `id` | `slug`, `name`, `level`, `is_hidden`, `is_system`, `department_id`→`departments.id` | RBAC roles |
| `permissions` | `id` | `key`, `group_key`, `description` | 78 permission definitions |
| `role_permissions` | `role_id, permission_id` | FKs → `roles.id`, `permissions.id` | Role-to-permission grants |
| `user_permissions` | `user_id, permission_id` | FKs → `users.id`, `permissions.id`, `granted_by` | Direct user grants |
| `user_permission_revocations` | composite | `user_id`, `permission_id` | Explicit per-user permission revocations |
| `fcm_tokens` | `id` | `user_id`→`users.id`, `token`, `device_id`, `platform` | Firebase push tokens |
| `telegram_link_tokens` | `id` | `user_id`→`users.id`, `token_hash`, `expires_at` | Telegram linking one-time tokens |
| `telegram_state` | `key` | `key`, `value` | Telegram update polling offset |

### 4.2 Members, Profiles & Departments (12 Tables)
`member_profiles` (PK `user_id`→`users.id`, 36 cols), `profile_change_requests`, `profile_change_history`, `member_groups`, `professions`, `id_sequences` (PK `name`), `departments` (9 cols), `user_departments`, `department_admins`, `department_participation`, `department_participation_history`, `user_preferences` (PK `user_id`).

### 4.3 Mezmurs & Content (7 Tables)
`categories` (14 cols, self-FK `parent_id`), `mezmurs` (24 cols, FK `category_id`→`categories.id`), `tags`, `mezmur_tags` (PK `mezmur_id, tag_id`), `favorites` (PK `user_id, mezmur_id`), `downloads` (PK `user_id, mezmur_id`), `user_preferred_categories` (PK `user_id, category_id`).

### 4.4 Programs, Reminders & Attendance (17 Tables)
`program_categories`, `programs` (29 cols, FK `category_id`), `program_participants` (PK `program_id, user_id`), `program_occurrence_overrides`, `program_reminder_choices`, `program_attendance_takers`, `program_edu_courses`, `program_edu_classes`, `reminders`, `attendance` (12 cols, FKs `program_id`, `user_id`), `attendance_sessions`, `attendance_signatures`, `attendance_closures`, `attendance_corrections`, `attendance_sync_conflicts`, `attendance_edu_classes`, `permission_requests`.

### 4.5 Education — Academics, LMS, Assessments & Magazine (42 Tables)
`edu_academic_years`, `edu_terms`, `edu_levels`, `edu_classes` (13 cols), `edu_courses`, `edu_course_teachers`, `edu_enrollments`, `edu_course_enrollments`, `edu_groups`, `edu_group_members`, `edu_class_staff`, `edu_schedule`, `edu_attendance` *(legacy, frozen)*, `edu_categories`, `edu_subjects`, `edu_units`, `edu_lessons`, `edu_lesson_materials`, `edu_lesson_progress`, `edu_featured`, `edu_assignments`, `edu_assignment_submissions`, `edu_submission_versions`, `edu_submissions`, `edu_announcements`, `edu_quizzes`, `edu_quiz_questions`, `edu_quiz_attempts`, `edu_quiz_answers`, `edu_question_banks`, `edu_quiz_draws`, `edu_assessments`, `edu_scores`, `edu_score_history`, `edu_course_outcomes`, `edu_retakes`, `edu_certificates`, `edu_requests`, `edu_complaints`, `edu_complaint_messages`, `edu_journey`, `edu_magazines`.

### 4.6 Digital & Physical Library (9 Tables)
`books`, `library_categories`, `library_copies`, `library_loans`, `library_requests`, `library_favorites`, `library_progress`, `library_sync_conflicts`, `pdf_document_pages`.

### 4.7 General Property & Borrowing (8 Tables)
`items` (23 cols), `item_categories`, `borrowings` (28 cols), `borrowing_batches`, `borrowing_signatures`, `return_conditions`, `property_requests`, `property_request_events`.

### 4.8 Finance, Projects, Chat, Choir, Sinksar & System (57 Tables)
- **Contributions (3):** `payment_rates`, `payments` (19 cols), `contribution_receipts`.
- **Projects & Chat (19):** `projects`, `project_members`, `project_milestones`, `project_tasks`, `project_task_assignees`, `project_timesheets`, `project_issues`, `project_suggestions`, `project_comments`, `project_files`, `project_budget_categories`, `project_budget_lines`, `project_expenses`, `project_budget_adjustments`, `project_progress_reports`, `project_recognitions`, `project_decisions`, `chat_messages`, `chat_reads`.
- **Choir & Selections (11):** `choir_eligibility`, `choir_selections`, `holiday_selections`, `selection_results`, `selection_reviews`, `selection_feedback`, `selection_config_versions`, `selection_evaluators`, `selection_scores`, `wedding_services`, `wedding_service_members`.
- **Sinksar & Synaxarium (7):** `sinksar_daily`, `sinksar_narratives`, `synaxarium_months`, `synaxarium_sources`, `synaxarium_entries`, `synaxarium_daily_saints`, `synaxarium_saints`.
- **Notifications, Content, Sync & System (17):** `notifications`, `notification_broadcasts`, `scheduled_notifications`, `advertisements`, `ad_attachments`, `pages`, `page_images`, `guidance_articles`, `user_guidance_progress`, `sync_receipts`, `settings`, `job_runs`, `audit_logs`, `activity_logs`, `app_releases`, `diagnostic_reports`, `media_conversions`.

*(Total: `13 + 12 + 7 + 17 + 42 + 9 + 8 + 3 + 19 + 11 + 7 + 17 = 165` unique application tables.)*

---

## 5. Migrations Overview (51 Files)

- `2026_10_05_000000_baseline_schema.php` — Loads `schema.sql` & `reference_data.sql`.
- `2026_10_06_000001` through `2026_11_23_000001` — 47 committed incremental migrations adding projects, library requests, encrypted columns, profile history, member groups, guidance, attendance sessions, academic structure, library circulation, Seleda magazines, contribution receipts, Sinksar, diagnostics, assignments/announcements, media conversions, Synaxarium, and `books`.
- **3 Uncommitted Migrations (`2026-11-25`):**
  1. `2026_11_25_000001_library_requests_books_fk_and_copy_id.php` (alters `library_requests`)
  2. `2026_11_25_000002_media_conversions_idempotency_columns.php` (alters `media_conversions`)
  3. `2026_11_25_000003_clean_synaxarium_stray_d.php` (Synaxarium data cleanup)

---

## 6. Client Offline SQLite Schema (`mobile/mobile/lib/core/storage/local_db.dart`)

SQLite file `mezmur_zelideta.db` (IndexedDB via `sqflite_common_ffi_web` on Web), **version 6**, 7 tables:
`offline_mezmurs`, `sync_queue` (indexed by `user_id`), `reminders`, `favorites`, `book_favorites` (composite PK `book_id, user_id`), `cache` (stores `is_sealed`, `perm_hash`, `required_perm`), and `directory` (staff member lookup).

---

## 7. Data Integrity, Backups & Recovery

- **Additive Migrations:** Historical tables (`edu_question_banks`, `edu_quiz_draws`, `edu_attendance`) are preserved; `QueryException` codes `1062` (duplicate) and `1451`/`1217` (foreign key in use) return HTTP `409`.
- **Backup & Key Safety:** Production backups require both `mysqldump` and secure off-server copies of `APP_KEY` / `DATA_ENCRYPTION_KEY` (without them, `MZ-Seal` encrypted columns cannot be decrypted).
