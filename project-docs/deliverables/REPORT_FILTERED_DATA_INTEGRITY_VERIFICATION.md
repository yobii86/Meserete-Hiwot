# Report Filtered Data Integrity Verification

## 1. Purpose & Verification Principle

**Filter first, calculate second, export last.**  
Every report export and preview in Meserete Hiwot was audited to ensure that:
1. All selected filters are applied to the primary database query (and any secondary queries/joins) **before** retrieving the report dataset.
2. Every summary count, total, financial sum, average, percentage, and grouped breakdown is computed **strictly from the filtered dataset**.
3. Empty filtered results return zero/empty summaries and never fall back to unfiltered datasets.
4. PDF, XLSX, CSV, and `/preview` use the exact same `ReportExport::build()` specification.

---

## 2. Defects Found & Fixed During Calculation Audit

| # | Module / Service | Defect Identified | Fix Applied |
|---|---|---|---|
| 1 | `Reports::users()` | `by_status` summary ignored `from`/`to` date range when filtering by registration dates. | Applied `whereBetween('u.created_at', [$from, $to])` to `$byStatusQ` whenever `from` or `to` is provided. |
| 2 | `Attendance::monthlyMatrix()` | Monthly matrix export did not filter by `department_id`, `class_id`, `course_id`, `user_id`, or `via`. | Added all 5 parameterized filters directly to `monthlyMatrix()` query before matrix cell aggregation. |
| 3 | `Items::assets()` (via `Reports::inventory()`) | `Tracked Assets` secondary query ignored `category`, `domain`, `tracking_mode`, and `stock_status` filters, causing assets from excluded categories to appear in `inventory` exports. | Applied `category`, `domain`, `tracking_mode`, `low_stock`, and `out_of_stock` filters to `Items::assets()`. |
| 4 | `EduScores::activityReport()` + `ReportExport::educationActivity()` | (a) `when(! empty($classIds))` fell back to all courses when an `academic_year_id` or `class_id` matched zero classes. (b) `ReportExport::educationActivity()` read `$act['classes_count']` instead of `$act['summary']['classes_count']`, yielding `null` values. | (a) Replaced with `whereIn('co.class_id', $classIds ?: [0])`. (b) Read from `$act['summary']` with `(int)` defaults. |
| 5 | `ReportExport::projects` | Comma-separated query strings (`project_status`, `project_priority`, `project_ids`, `user_ids`, `overdue`) were passed as strings instead of arrays/booleans expected by `ProjectReports::summary()`. | Normalized string parameters into typed arrays/booleans before calling `ProjectReports::summary()`. |
| 6 | `ReportExport::educationMarks()` & `contributions` | `min_score`/`max_score` were accepted in schema but not enforced in `educationMarks()` long layout; `contributions` lacked a filtered `Total collected (ETB)` summary. | Enforced `min_score`/`max_score` in `educationMarks()` and added `Total collected (ETB)` computed from filtered `$rows` in `contributions`. |

---

## 3. Module-by-Module Verification Table

| Report & Export Entry Point | Filters Tested | Raw Dataset Filtering Result | Summary / Calculation Filtering Result | PDF / XLSX / CSV Consistency | Test Evidence | Remaining Defects |
|---|---|---|---|---|---|---|
| **Users / Members** (`GET /reports/export/users` & `/preview`) | `department_id`, `role_id`, `status`, `gender`, `from`, `to`, empty filter | Only matching members returned; out-of-range/other-dept excluded | `Matching members`, `Accounts: <status>`, `Registrations per day`, `Distinct sign-ins` computed from filtered set | Identical rows & summary across PDF, XLSX, CSV, `/preview` | `ReportExportFilteringTest::test_users_export_filters_by_department_status_role_gender_and_date`, `test_calculated_summaries_and_totals_exclude_filtered_out_records`; live `users` check | None |
| **Attendance** (`GET /reports/export/attendance` & `/preview`, `Attendance::monthlyMatrix`) | `department_id`, `program_id`, `status`, `via`, `member_group`, `from`, `to`, `month`/`year`, empty | Only matching attendance rows returned; other departments/statuses excluded | `Total Attendance Records`, `Present`, `Excused`, `Absent` (and occurrence/matrix totals) computed from filtered rows | Verified identical CSV/XLSX/PDF/preview counts | `ReportExportFilteringTest::test_attendance_export_filters_by_department_status_and_via`, `test_preview_and_all_export_formats_match_filtered_results`; live `attendance` check | None |
| **Programs** (`GET /reports/export/programs` & `/preview`) | `from`, `to`, `category_id`, `department_id`, `status`, `requires_attendance`, `q` | Only matching programs returned | `Total programs` & `Status: <st>` counts computed from filtered `$programs` | Identical table & summary across PDF, XLSX, CSV | Live `programs` check (`preview=0 rows, csv=103B, pdf=128556B`) | None |
| **General Inventory** (`GET /reports/export/inventory` & `/preview`) | `department_id`, `category`, `status`, `stock_status`, `tracking_mode`, `location_id`, `from`, `to` | Both `items` and `assets` tables filtered consistently | `Total Items`, `Tracked Assets`, `Low Stock Items`, `Estimated Valuation (ETB)` computed from filtered sets; empty = `0` | Identical across PDF, XLSX, CSV, `/preview` | `ReportExportFilteringTest::test_inventory_and_library_exports_enforce_filters_and_handle_empty_results`, `test_calculated_summaries_and_totals_exclude_filtered_out_records`; live `inventory` check | None |
| **Inventory Movements & Fines** (`inventory-transactions`, `inventory-fines`) | `from`, `to`, `department_id`, `item_id`, `movement_type`, `status`, `fine_type`, `q` | Movements and fine assessments filtered server-side | `Outstanding (ETB)`, `Paid (ETB)`, `Waived (ETB)` computed directly from filtered `$assessments` when filters are active | Identical across PDF, XLSX, CSV | Code audit of `Reports::inventoryTransactions()` & `inventoryFines()` | None |
| **Borrowings** (`GET /reports/export/borrowings` & `/preview`) | `from`, `to`, `item_id`, `user_id`, `department_id`, `status`, `overdue`, `q` | Both `$base()` and `$overdueQ` apply identical filters | `by_status`, `by_item`, `overdue`, `fines` all computed from filtered queries | Identical across PDF, XLSX, CSV | Code audit of `Reports::borrowings()` | None |
| **Library Circulation** (`library-inventory`, `library-loans`, `library-overdue`) | `status`, `condition`, `department_id`, `item_id`, `copy_id`, `user_id`, `from`, `to`, `q` | Copies, loans, and overdue loans filtered server-side | `Available`, `On loan`, `Lost`, `Active`, `Returned`, `Overdue` counts computed from filtered arrays; empty = `0` | Identical across PDF, XLSX, CSV | `ReportExportFilteringTest::test_inventory_and_library_exports_enforce_filters_and_handle_empty_results`; live `library-loans` check | None |
| **Contributions / Finance** (`GET /reports/export/contributions` & `/preview`) | `period`, `status` (`paid`/`unpaid`), `member_type`, `department_id`, `user_id`, `q` | `Payments::adminList()` filters members & payments server-side | `Members`, `Paid`, `Unpaid`, `Total collected (ETB)` computed from filtered `$rows` | Identical across PDF, XLSX, CSV | Live `contributions` check (`preview=5 rows, csv=360B, pdf=132788B`) | None |
| **Mezmurs & Selection** (`mezmurs`, `selection`, `mezmur-selection`) | `selection_id`, `department_id`, `result`, `participation`, `category_id`, `from`, `to`, `q` | Filtered by department, result, participation, and search | `Qualified`, `Pass`, `Fail` counts computed from filtered `$rows` | Identical across PDF, XLSX, CSV | Code audit of `Reports::mezmurs()`, `ReportExport`, `SelectionReports` | None |
| **Education** (`education`, `education-marks`, `education-scores`, `education-activity`, `education-exam`, `EduReportCard`) | `academic_year_id`, `term_id`, `class_id`, `course_id`, `course_ids`, `mark_status`, `min_score`, `max_score`, `student`, `quiz_id`, `from`, `to` | Filtered by year/term/class/course/student/status; empty class no longer falls back to all courses | Averages (`avgAcademic`, `avgEngagement`, `avgScore`), `activityReport` counts, and mark summaries computed from filtered sets | Identical across PDF, XLSX, CSV | `ReportExportFilteringTest::test_education_activity_empty_class_does_not_fallback_to_all_courses` | None |
| **Projects & Tasks** (`GET /reports/export/projects` & `/preview`) | `department_id`, `project_status`, `project_priority`, `budget_status`, `overdue`, `from`, `to` | `ProjectReports::summary()` enforces department access & project/task filters | `Projects`, `Active`, `Overdue`, `Tasks`, `Budget approved`, `Spent` computed from filtered queries | Identical across PDF, XLSX, CSV | Code audit of `ReportService::summary()` & `ReportExport` normalization | None |
| **Audit, Activity & Notifications** (`audit-logs`, `activity-logs`, `admin-activity`, `notifications`) | `from`, `to`, `module`, `action`, `outcome`, `actor_id`, `admin_id`, `user_id`, `type`, `delivery_status`, `q` | Filtered server-side with hidden-role protection preserved | `Entries` / `Actions` / `Sent` / `Read` counts computed from filtered rows | Identical across PDF, XLSX, CSV | `ReportExportFilteringTest::test_http_export_and_preview_enforce_permissions_and_validation`; live `audit-logs` check | None |

---

## 4. Test & Verification Summary

- **PHPUnit (`laravel/tests/Unit/ReportExportFilteringTest.php`)**: **7 passed (40 assertions)** in `3.53s`.
- **Flutter Widget Test (`mobile/mobile/test/report_export_filtering_test.dart`)**: **1 passed**.
- **Live Production Verification (`https://app.hersolan.pro`)**: Verified `401` unauthenticated, `422` invalid filter rejection, and matching `/preview`, CSV, and PDF exports across `users`, `attendance`, `programs`, `inventory`, `library-loans`, `contributions`, and `audit-logs`.
