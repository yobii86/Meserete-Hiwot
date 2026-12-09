# DOCUMENTATION UPDATE REPORT — Mezmur Zemseretee Hiwot

**Last Updated:** 2026-11-26  
**Verified Application Version:** `1.5.3+38` (`mobile/mobile/pubspec.yaml`)  
**Document Purpose:** Summarize the 2026-11-26 documentation reconciliation, verified metrics, test results, Stage 1 vs. Stage 2 alignment, and all files created or updated.  
**Mode:** Documentation-only (zero application code, database, or configuration changes).

---

## 1. Current Project Version & Git Status

- **App Version (`mobile/mobile/pubspec.yaml`):** `1.5.3+38`
- **Latest Commit:** `dd2dcb3` (2026-11-23 — *Release v1.5.3 (Build 38)*)
- **Uncommitted Working-Tree State (from 2026-11-25):** 33 modified tracked files and 6 untracked files (library circulation, media conversions, Synaxarium cleanup, Android alarms, and 3 migrations `2026_11_25_000001..000003`) were already present before this audit and left untouched.

## 2. Verified Architecture & Metrics (2026-11-26)

| Metric | Verified Value | Source / Method |
|---|---|---|
| **Backend Stack** | Laravel `^12.0`, PHP `8.3.29` | `laravel/composer.json`, `php -v` |
| **Mobile/Web Stack** | Flutter `3.44.1`, Dart `3.12.1` | `flutter --version`, `pubspec.yaml` |
| **Laravel Routes** | **767** total (**753** API, **14** web/non-API) | `php artisan route:list --json` |
| **Education API Routes** | **248** (`/api/v1/edu/*`) | `php artisan route:list --json` |
| **RBAC Permissions** | **78** permissions | `laravel/app/Mz/Auth/Catalog.php` |
| **Database Migrations** | **51** migration files | `laravel/database/migrations/` |
| **Export Kinds** | **16** (`ReportExport::KINDS`) | `laravel/app/Mz/Services/ReportExport.php` |
| **Localization Keys** | **2,715** keys (`app_en.arb` / `app_am.arb`) | Exact JSON key count |
| **Client Offline Schema** | SQLite **v6** (7 tables) | `mobile/mobile/lib/core/storage/local_db.dart` |

## 3. Stage 1 vs. Stage 2 Status Summary

- **Stage 1 (Initial Launch):** Member registration/management/profiles/QR IDs, 78-permission RBAC & 7 departments, Mezmur library/categories/lyrics/LRC/audio/favorites/offline downloads, `OfflinePackService` + AES-256-GCM `SyncService`, Sunday-school & program scheduling/alarms/attendance (online + offline + HR conflict queue), and Stage 1 admin communication (notifications, FCM, email, Telegram, broadcasts, banners, guidance) are **implemented and verified** in source.
- **Stage 2 (Education — Hidden in Stage 1 UX):** `248` `/edu` API routes and `features/edu/` exist in source for Stage 2. However, **4 Stage 1 hiding gaps** remain in code: `Settings::MODULES_POLICY_DEFAULT` (`education_enabled => true`), `AppNavigationDrawer` (`shell.dart:351`), `AdminHomeScreen` (`admin_home.dart:132`), and `ModuleGate::allows()` staff exemptions.

## 4. Actual Test Results (Observed 2026-11-26)

- **Flutter (`flutter test --no-pub`):** **320 passed, 12 skipped, 0 failed** (02:45).
- **Laravel Unit (Default 128M PHP CLI):** **Fatal OOM** (`134,217,728` bytes exhausted in `masterminds/html5/src/HTML5/Parser/Scanner.php:351`).
- **Laravel Unit (`php -d memory_limit=512M vendor/bin/phpunit --testsuite Unit --no-coverage`):** **231 tests, 1,834 assertions → 227 passed, 3 failures, 1 error** (02:30, peak 150 MB):
  - Error: `MasterArchitectureWPVerificationTest::testMediaMigrationAudioLimitCeiling` (`MediaMigration::resolveSafe(null)` `TypeError`).
  - Failures: `EducationLibraryAndCatalogTest::test_physical_book_copies_management`, `test_cannot_delete_physical_copy_on_active_loan`, and `MasterFixesAttendanceBooksMediaSchedulingTest::testPastProgramAttendanceIsBlocked`.
- **Laravel Integration & Production Server:** Not executed / not connected (read-only safety rules).

## 5. Known Bugs, Security & Operational Risks

- Uncommitted 2026-11-25 working-tree changes and the 4 failing Laravel Unit tests above.
- PHP 128 MB default CLI OOM during PDF HTML parsing tests.
- Stage 1 Education UX hiding gaps (`Settings.php`, `shell.dart`, `admin_home.dart`, `ModuleGate.php`).
- Plaintext credentials/keys in historical `MEMORY.md` and root helper scripts (`.env-ssh`, `deploy.py`) — should be rotated and removed.
- No cron configured for `php artisan mz:jobs`; iOS build unverified.

## 6. Documentation Files Created, Updated & Preserved

### Created
- [project-docs/README.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/README.md) — Main documentation navigation hub.
- [project-docs/deliverables/PROJECT_BASELINE_REPORT_2026_11_26.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/PROJECT_BASELINE_REPORT_2026_11_26.md) — Authoritative 2026-11-26 baseline report & Stage 1 roadmap.
- [project-docs/DOCUMENTATION_UPDATE_REPORT.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/DOCUMENTATION_UPDATE_REPORT.md) — This reconciliation summary.

### Updated
- [project-docs/deliverables/IMPLEMENTATION_STATUS.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/IMPLEMENTATION_STATUS.md)
- [project-docs/deliverables/APPLICATION_IMPLEMENTATION_AUDIT.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/APPLICATION_IMPLEMENTATION_AUDIT.md)
- [project-docs/deliverables/README.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/README.md)
- [MEMORY.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/MEMORY.md)

### Historical Documents Preserved & Marked with Reconciliation Notices
- [project-docs/deliverables/Mezmur_Zemseretee_Hiwot_System_Documentation.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/Mezmur_Zemseretee_Hiwot_System_Documentation.md)
- [project-docs/deliverables/Implementation_Roadmap.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/Implementation_Roadmap.md)
- [project-docs/complete-project-investigation/EXECUTIVE_SUMMARY.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/complete-project-investigation/EXECUTIVE_SUMMARY.md)
- [project-docs/complete-project-investigation/DATABASE_STRUCTURE_AUDIT.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/complete-project-investigation/DATABASE_STRUCTURE_AUDIT.md)
- [project-docs/complete-project-investigation/SECURITY_AND_TECHNICAL_QUALITY_REPORT.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/complete-project-investigation/SECURITY_AND_TECHNICAL_QUALITY_REPORT.md)
- [project-docs/implementation/Final_Release_Audit.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/implementation/Final_Release_Audit.md)
- [project-docs/implementation/Test_and_Regression_Report.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/implementation/Test_and_Regression_Report.md)
- [project-docs/implementation/Production_Deployment_Report.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/implementation/Production_Deployment_Report.md)

### Synchronized Deliverables (2026-11-26 Multi-Format Pass)
- [project-docs/DOCUMENTATION_FILE_INVENTORY.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/DOCUMENTATION_FILE_INVENTORY.md) — Complete 140-file documentation inventory across all formats.
- [project-docs/DOCUMENTATION_FILE_SYNCHRONIZATION_REPORT.md](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/DOCUMENTATION_FILE_SYNCHRONIZATION_REPORT.md) — Multi-format synchronization summary and validation results.
- [project-docs/deliverables/Mezmur_Zemseretee_Hiwot_System_Documentation.docx](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/Mezmur_Zemseretee_Hiwot_System_Documentation.docx) & [Mezmur_Zemseretee_Hiwot_System_Documentation.pdf](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/Mezmur_Zemseretee_Hiwot_System_Documentation.pdf) (162 pages, v2.0, TOC & diagrams updated).
- [project-docs/deliverables/Feature_and_Module_Inventory.xlsx](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/Feature_and_Module_Inventory.xlsx) (11 sheets synchronized to `1.5.3+38`).
- [project-docs/deliverables/Mezmur_Zemseretee_Hiwot_Complete_Updated_Presentation.pptx](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/Mezmur_Zemseretee_Hiwot_Complete_Updated_Presentation.pptx) & `.pdf` (both `deliverables/` and `updated_presentation/` copies, 39 slides).
- [project-docs/deliverables/Mezmur_Zemseretee_Hiwot_System_Presentation_EN.pptx](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/Mezmur_Zemseretee_Hiwot_System_Presentation_EN.pptx) & `_AM.pptx` (32 slides each).
- [project-docs/deliverables/System_Architecture.svg](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/System_Architecture.svg), [data_model_overview.svg](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/diagrams/data_model_overview.svg), [flow_library.svg](file:///c:/Users/HP/Documents/MH-app-1.5.3/project-docs/deliverables/diagrams/flow_library.svg).
- Presentation companion MDs (`APPLICATION_IMPLEMENTATION_AUDIT.md`, `PRESENTATION_*.md` in both `deliverables/` and `updated_presentation/`), `deliverables/README.md`, and `mobile/mobile/README.md`.

## 7. Remaining Documentation Gaps

- Dedicated per-endpoint OpenAPI specification (`laravel/resources/openapi.json`) has not been regenerated from the `753` current API routes (application resource file left untouched under read-only code rules).
- Laravel Integration tests (`mh_app_test`) and live production server state remain unverified in this read-only audit.
