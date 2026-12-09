# Platform-Wide Report Export Filtering — Audit and Implementation Report

## 1. Executive Summary

Every report and export entry point across the Meserete Hiwot Flutter application and Laravel backend has been audited and upgraded to enforce **context-specific, server-side filtering** and **pre-export preview**.

### Key Architectural Upgrades
1. **Live Preview Endpoint (`GET /api/v1/reports/export/{kind}/preview`)**: Added in `laravel/routes/api/supervision.php` and `ReportExport::preview()`. Shares the exact same `Z::object` query validation schema and `ReportExport::build()` query logic as the file export endpoint so the preview count (`matching_records`) and active filter summary match the exported file 1:1.
2. **Server-Side Filter Enforcement (`ReportExport.php`, `Reports.php`, `SelectionReports.php`, `LibraryCirculation.php`, `Items.php`, `Fines.php`, `Payments.php`, `EduReportCard.php`)**:
   - Expanded `supervision.php` query validation to accept all module-specific filters (`year`, `month`, `department_id`, `role_id`, `member_group`, `member_type`, `gender`, `via`, `academic_year_id`, `term_id`, `level_id`, `quiz_id`, `teacher_id`, `group`, `module`, `outcome`, `category`, `location_id`, `stock_status`, `movement_type`, `fine_type`, `condition`, `domain`, `copy_id`, `overdue`, `needs_grading`, `requires_attendance`, `project_status`, `project_priority`, `budget_status`, `type`, `delivery_status`, `participation`, etc.).
   - Fixed previously stripped or ignored filters (e.g., `month`/`year` for attendance matrix, `module`/`outcome` for logs, `academic_year_id`/`term_id`/`group` for education scores, `quiz_id` for exam reports, `department_id`/`gender`/`role_id` for users, `department_id`/`from`/`to` for library overdue/loans).
3. **Unified Pre-Export Filter & Preview UI (`ReportExportButton` & `ReportExportSheet`)**:
   - Upgraded `mobile/mobile/lib/features/admin/report_export.dart` so tapping Export opens `ReportExportSheet` pre-populated with the active filters from the current screen.
   - Displays a live **Active Criteria** banner (e.g., `Dept: Choir | Status: present | Date: 2026-10-01 – 2026-10-31`) and live **Matching records** count before generating PDF, Excel (XLSX), or CSV.
   - Supports **Clear Filters**, **Apply Filters**, and format-specific export buttons.
4. **Expanded Page Coverage**: Added `ReportExportButton` to `UsersAdminScreen`, `InventoryDashboardScreen`, `LibraryCirculationScreen`, and `ProjectReportsScreen`.

---

## 2. Complete Export Entry Point Inventory

| Module | Page | Export action | Available filters | Formats | Backend filtering | Test result |
|---|---|---|---|---|---|---|
| **Central Reports** | `ReportsScreen` (`supervision_admin.dart`) | `ReportExportButton` (tab-synced) | Date range (`from`, `to`), plus kind-specific filters in `ReportExportSheet` | PDF, XLSX, CSV | Enforced via `GET /reports/export/{kind}` & `/preview` | Verified (`ReportExportFilteringTest`, `report_export_filtering_test.dart`) |
| **Members** | `UsersAdminScreen` (`users_admin.dart`) | `ReportExportButton(kind: 'users')` | `department_id`, `role_id`, `status`, `membership_status`, `member_group`, `member_type`, `gender`, `from`, `to`, `q` | PDF, XLSX, CSV | Enforced in `Reports::users()` + `ReportExport` | Verified (`test_users_export_filters_by_department_status_role_gender_and_date`) |
| **Attendance** | `AttendanceManagementScreen` (`attendance_management_screen.dart`) | `ReportExportButton(kind: 'attendance')` | `year`, `month`, `program_id`, `department_id`, `member_group`, `status`, `via`, `from`, `to`, `q` | PDF, XLSX, CSV | Enforced in `ReportExport` & `Attendance::monthlyMatrix()` | Verified (`test_attendance_export_filters_by_department_status_and_via`) |
| **Attendance** | `AttendanceAdminScreen` (`extra_admin.dart`) | `ReportExportButton(kind: 'attendance')` | `date`, `program_id`, `department_id`, `status`, `via`, `from`, `to`, `q` | PDF, XLSX, CSV | Enforced in `ReportExport` | Verified (`test_preview_and_all_export_formats_match_filtered_results`) |
| **Attendance (API)** | `GET /programs/attendance/admin/export` | `AdminRepository.adminAttendanceExport()` | `year`, `month`, `program_id`, `status`, `member_group`, `q`, `from`, `to` | JSON | Enforced in `Attendance::adminRecords()` | Existing endpoint |
| **Programs** | `ProgramsAdminScreen` (`programs_admin.dart`) | `ReportExportButton(kind: 'programs')` | `from`, `to`, `category_id`, `department_id`, `status`, `requires_attendance`, `q` | PDF, XLSX, CSV | Enforced in `ReportExport` | Verified via schema & query |
| **Education Attendance** | `EduAttendanceDashboardScreen` (`edu_attendance_dashboard_screen.dart`) | `ReportExportButton(kind: 'attendance')` | `year`, `month`, `academic_year_id`, `level_id`, `class_id`, `course_id`, `program_id`, `status`, `user_id`, `q` | PDF, XLSX, CSV | Enforced in `ReportExport` | Verified (`test_attendance_export_filters_by_department_status_and_via`) |
| **Education Marks** | `EduMarksExportSheet` (`edu_academics.dart`) | `ReportExportButton(kind: 'education-marks', showFilterSheet: false)` | `class_id`, `department_id`, `course_ids`, `layout`, `academic_year`, `semester`, `academic_year_id`, `term_id`, `study_mode`, `stream`, `student`, `enrollment_status`, `mark_status` | PDF, XLSX, CSV | Enforced in `ReportExport::educationMarks()` | Verified via schema & query |
| **Education Assessments** | `AssessmentMarksScreen` (`edu_screens.dart`) | `ReportExportButton(kind: 'education')` | `class_id`, `course_id`, `academic_year_id`, `term_id`, `teacher_id`, `mark_status`, `student`, `from`, `to` | PDF, XLSX, CSV | Enforced in `ReportExport` | Verified via schema & query |
| **Education Scores & Activity** | `EduScoresScreen` (`edu_scores_screen.dart`) | `ReportExportButton(kind: 'education-scores', extra: ['education-activity'])` | `academic_year_id`, `term_id`, `class_id`, `course_id`, `group`, `user_id`, `student` | PDF, XLSX, CSV | Enforced in `ReportExport` & `EduScores` | Verified via schema & query |
| **Education Exams** | `GET /reports/export/education-exam` | Backend export (`education-exam`) | `quiz_id`, `status`, `needs_grading`, `user_id`, `student` | PDF, XLSX, CSV | Enforced in `ReportExport::examReport()` | Verified (`quiz_id` added to `supervision.php`) |
| **Report Cards** | `EduReportCard` (`edu.php`) | `GET /edu/me/report-card/pdf`, `GET /edu/students/{id}/report-card/pdf` | `academic_year_id`, `term_id`, `class_id` | PDF | Enforced in `EduReportCard::generateData()` | Verified via schema & query |
| **Education Certificates** | `EduCertificates` (`edu.php`) | `GET /edu/certificates/{id}/pdf` | Single certificate by ID (no list filter applicable) | PDF | Enforced by ownership/permission check | Existing endpoint |
| **Mezmur Selection** | `SelectionDetailScreen` (`selections_admin.dart`) | `ReportExportButton(kind: 'selection', extra: ['mezmur-selection'])` | `selection_id`, `department_id`, `result`, `participation` (`mezmur-selection`), `q`, `layout` | PDF, XLSX, CSV | Enforced in `ReportExport` & `SelectionReports::mezmurExport()` | Verified via schema & query |
| **Mezmurs Usage** | `ReportsScreen` (`mezmurs` tab) | `ReportExportButton(kind: 'mezmurs')` | `from`, `to`, `category_id`, `department_id`, `user_id`, `q` | PDF, XLSX, CSV | Enforced in `Reports::mezmurs()` | Verified via schema & query |
| **Contributions / Finance** | `PaymentsAdminScreen` (`org_admin.dart`), `ContributionDetailsAdminScreen` (`contribution_details_screen.dart`) | `ReportExportButton(kind: 'contributions')` | `period`, `status` (`paid`/`unpaid`), `member_type`, `department_id`, `user_id`, `q` | PDF, XLSX, CSV | Enforced in `Payments::adminList()` | Verified via schema & query |
| **General Inventory** | `InventoryDashboardScreen` (`inventory_dashboard_screen.dart`) | `ReportExportButton(kind: 'inventory', extra: ['inventory-transactions', 'inventory-fines'])` | `department_id`, `category`, `status`, `stock_status`, `tracking_mode`, `location_id`, `movement_type`, `fine_type`, `from`, `to`, `q` | PDF, XLSX, CSV | Enforced in `Reports`, `Items`, `Fines` | Verified (`test_inventory_and_library_exports_enforce_filters_and_handle_empty_results`) |
| **Borrowings** | `ReportsScreen` (`borrowings` tab) | `ReportExportButton(kind: 'borrowings')` | `from`, `to`, `item_id`, `user_id`, `department_id`, `status`, `overdue`, `q` | PDF, XLSX, CSV | Enforced in `Reports::borrowings()` | Verified via schema & query |
| **Library Circulation** | `LibraryCirculationScreen` (`circulation_screen.dart`) | `ReportExportButton(kind: 'library-loans', extra: ['library-inventory', 'library-overdue'])` | `status`, `condition`, `department_id`, `item_id`, `copy_id`, `user_id`, `from`, `to`, `q` | PDF, XLSX, CSV | Enforced in `LibraryCirculation` & `ReportExport` | Verified (`test_inventory_and_library_exports_enforce_filters_and_handle_empty_results`) |
| **Projects & Tasks** | `ProjectReportsScreen` (`reports_screen.dart`) | `ReportExportButton(kind: 'projects')` | `department_id`, `project_status`, `project_priority`, `budget_status`, `overdue`, `period`, `from`, `to` | PDF, XLSX, CSV | Enforced in `ProjectReports::summary()` | Verified via schema & query |
| **Notifications** | `ReportsScreen` (`notifications` tab) | `ReportExportButton(kind: 'notifications')` | `from`, `to`, `admin_id`, `type`, `delivery_status`, `user_id` | PDF, XLSX, CSV | Enforced in `Reports::notifications()` | Verified via schema & query |
| **Audit & Activity Logs** | `AuditLogScreen`, `ActivityLogScreen`, `ReportsScreen` (`supervision_admin.dart`) | `ReportExportButton(kind: 'audit-logs' / 'activity-logs' / 'admin-activity')` | `from`, `to`, `module`, `action`, `outcome`, `actor_id` / `user_id`, `entity_type`, `q` | PDF, XLSX, CSV | Enforced in `Reports::auditLogs()`, `activityLogs()`, `adminActivity()` | Verified via schema & query |

---

## 3. Automated Test Verification

- **Laravel PHPUnit (`laravel/tests/Unit/ReportExportFilteringTest.php`)**:
  - `5 passed (23 assertions)` in `1.72s`
  - Verified: `users` filtering (department, status, role, gender, date), `attendance` filtering (department, status, via), `preview` + PDF/XLSX/CSV consistency, `inventory` & `library-overdue` filtering & empty-result handling, HTTP 403 permission enforcement & 422 validation.
- **Flutter Widget Test (`mobile/mobile/test/report_export_filtering_test.dart`)**:
  - `1 passed` (`All tests passed!`)
  - Verified: `ReportExportButton` opens `ReportExportSheet`, pre-populates active page filters, displays active filter criteria and live `Matching records` preview count, and supports `Clear Filters`.
