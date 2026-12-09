# 09 — Testing and Quality Assurance

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Document Purpose:** Detail the automated testing architecture, verified November 26, 2026 execution results, historical test claims, known failures, and overall quality assessment.

---

## 1. Testing Architecture

| Layer | Location | File Count | Runner / Database |
|---|---|---:|---|
| **Flutter Unit & Widget Tests** | `mobile/mobile/test/` | **51** files (50 active + 1 empty placeholder) | `flutter test` with `mocktail` and `sqflite_common_ffi` |
| **Laravel Unit Tests** | `laravel/tests/Unit/` | **41** files | `phpunit --testsuite Unit` against SQLite `:memory:` (`phpunit.xml`) |
| **Laravel Integration Tests** | `laravel/tests/Integration/` | **13** files | `phpunit --testsuite Integration` against MySQL `mh_app_test` (rolled-back transactions) |
| **Laravel Feature Tests** | `laravel/tests/Feature/` | **2** files | `phpunit --testsuite Feature` (curriculum import verification) |

---

## 2. Executed Test Results (Observed 2026-11-26) vs. Historical Claims

### 2.1 Executed During This Documentation Audit (2026-11-26)
| Suite | Command | Result | Notes |
|---|---|---|---|
| **Flutter Suite** | `cd mobile/mobile && flutter test --no-pub` | **320 passed, 12 skipped, 0 failed** (02:45) | Compiles and passes across 49+ active test files. |
| **Laravel Unit (Default 128M)** | `cd laravel && php vendor/bin/phpunit --testsuite Unit --no-coverage` | **FATAL ERROR (OOM)** at ~183/231 | Exhausted `134,217,728` bytes in `masterminds/html5/src/HTML5/Parser/Scanner.php:351` (Dompdf HTML parsing). |
| **Laravel Unit (512M)** | `cd laravel && php -d memory_limit=512M vendor/bin/phpunit --testsuite Unit --no-coverage` | **231 tests, 1,834 assertions: 227 passed, 3 failures, 1 error** (02:30, peak 150 MB) | 4 failures/errors listed in Section 3. |
| **Laravel Integration & Feature** | Not executed | **BLOCKED (Read-Only Rules)** | `IntegrationTestCase` targets MySQL `mh_app_test`; not run to avoid touching DB state. |
| **Live Production Verification** | Not executed | **BLOCKED (Read-Only Rules)** | No SSH or live HTTP requests made to production. |

### 2.2 Historical Test Results (Preserved for Context)
- **2026-10-16 (`IMPLEMENTATION_STATUS.md`):** Reported Flutter `176 passed, 12 skipped, 0 failed` and PHPUnit `119 tests, 82 passed, 34 failures, 3 errors` (due to unapplied migrations on `mh_app_test`).
- **2026-11-19 (`Test_and_Regression_Report.md`, `Final_Release_Audit.md`):** Reported `ALL TEST SUITES PASSED — ZERO REGRESSIONS` prior to the uncommitted `2026-11-25` working-tree edits. Those reports are marked historical because current `2026-11-26` Unit execution shows `3` failures and `1` error.

---

## 3. Coverage by Domain & Critical Workflows

- **API & Contract Coverage:** `MasterArchitectureWPVerificationTest.php`, `MasterImplementationVerificationTest.php`, `EduAssignmentVersioningAndContractsTest.php`, `Master20261125FixesTest.php`.
- **Database & Curriculum Coverage:** `EducationCurriculumClassArchitectureTest.php`, `EduAcademicStructureTest.php`, `EduLearningTest.php`, `edu_academic_structure_test.dart`, `features_abcde_comprehensive_test.dart`.
- **Security & Module Access:** `ModuleAccessAndSecurityTest.php`, `SessionAndPermissionTest.php`, `imunify_solver_test.dart`.
- **Offline & Sync Coverage:** `f7_offline_test.dart`, `offline_resilience_test.dart`, `attendance_offline_lrc_test.dart`, `attendance_conflict_batches_test.dart`, `AttendanceBulkConflictTest.php`.
- **Regression & Critical UI:** `widget_test.dart`, `unit_test.dart`, `module_bottom_navigation_test.dart`, `quiz_navigation_router_test.dart`, `master_20261125_regression_test.dart`.

---

## 4. Known Failing Tests & Quality Limitations (2026-11-26)

1. **`MasterArchitectureWPVerificationTest::testMediaMigrationAudioLimitCeiling` (Error):**
   - `TypeError: App\Mz\Services\MediaMigration::resolveSafe(): Argument #1 ($rel) must be of type string, null given` (`MediaMigration.php:412`).
2. **`EducationLibraryAndCatalogTest::test_physical_book_copies_management` (Failure):**
   - `Failed asserting that actual size 2 matches expected size 1.` (`EducationLibraryAndCatalogTest.php:371`).
3. **`EducationLibraryAndCatalogTest::test_cannot_delete_physical_copy_on_active_loan` (Failure):**
   - `Failed asserting that 1 is identical to 0.` (`EducationLibraryAndCatalogTest.php:540`).
4. **`MasterFixesAttendanceBooksMediaSchedulingTest::testPastProgramAttendanceIsBlocked` (Failure):**
   - Expected `'PAST_PROGRAM_ATTENDANCE_BLOCKED'`, actual `'MEMBER_NOT_EXPECTED'` (`MasterFixesAttendanceBooksMediaSchedulingTest.php:277`).
5. **Memory Overhead in PDF Tests:** Default PHP 128 MB CLI limit crashes during `Dompdf` HTML5 scanning (requires `512M` or HTML simplification).
6. **Empty Test Placeholder:** `mobile/mobile/test/stage1_education_hiding_test.dart` is 0 bytes.
7. **Uncommitted Working Tree:** 33 modified tracked files and 6 untracked files from `2026-11-25` have not yet been reconciled/committed.
