# Post-Deployment Real-User Verification — Report Export Filtering

## 1. Deployment Inspection (`https://app.hersolan.pro`)

Direct SSH inspection of `/home/hersolot/app.hersolan.pro/` confirmed that:
- **Backend fixes**: All 6 reported calculation & filtering fixes are present in the deployed Laravel codebase:
  - `Reports.php` (`byStatusQ` date-range filtering at lines 103–108)
  - `Attendance.php` (`monthlyMatrix()` `department_id`, `class_id`, `course_id`, `user_id`, `via` filters at line 1570+)
  - `Items.php` (`assets()` `category`, `domain`, `tracking_mode`, `stock_status` filters at lines 149, 610–613)
  - `EduScores.php` (`activityReport()` empty class guard `whereIn('co.class_id', $classIds ?: [0])` at line 260)
  - `ReportExport.php` (`contributions` `Total collected (ETB)` at line 371, `educationActivity()` summary mapping, `projects` array/boolean normalization, `educationMarks()` score range)
- **Flutter Web bundle**: `/home/hersolot/app.hersolan.pro/public/main.dart.js` (10,385,075 bytes, built Dec 7, 2026) contains `Filter & Export Report` and `reports/export/` calls.

---

## 2. Synthetic QA Account & Records

Created isolated synthetic QA records on the live database without modifying any real church member's permissions, accounts, or attendance:
- **QA Administrator**: `QA Export Verifier` (`id=94`, phone `+251999888777` / `0999888777`, role `high_admin`).
- **QA Member 1**: `QA_EXPORT_CHOIR_ALPHA` (`id=95`, status `active`, Department 1, registered `2026-10-15`).
- **QA Member 2**: `QA_EXPORT_EDU_BETA` (`id=96`, status `pending`, Department 2, registered `2026-08-15`).

---

## 3. Authenticated Browser End-to-End Verification

Signed in via `POST /api/v1/auth/login` (200 OK) on `https://app.hersolan.pro` in Chrome (after clearing service workers/caches), completed PIN setup, and tested the live Report Export Filtering UI across 4 admin screens with zero console errors:

| Screen | Export Action | Filters Selected | Preview Count Observed | API Requests & Status | Screenshots |
|---|---|---|---|---|---|
| **Users / Members** (`/#/admin/users`) | AppBar Export (`ወደ ውጭ ላክ`) | Unfiltered -> Search `QA_EXPORT` -> Clear Filters -> CSV Export | `25` -> `2` -> `25` | `GET /api/v1/reports/export/users/preview` (200)<br>`GET /api/v1/reports/export/users/preview?q=QA_EXPORT` (200)<br>`GET /api/v1/reports/export/users?format=csv` (200) | [Unfiltered](POST_DEPLOYMENT_E2E_SCREENSHOTS/users_export_sheet_unfiltered.png)<br>[Filtered](POST_DEPLOYMENT_E2E_SCREENSHOTS/users_export_sheet_filtered_qa.png) |
| **Reports** (`/#/admin/reports`) | AppBar Export (`ወደ ውጭ ላክ`) | Pre-filled 30-day range (`2026-11-07 – 2026-12-07`) -> Search -> Clear Filters -> PDF Export | `3` -> `0` -> `25` | `GET /api/v1/reports/export/users/preview?from=...&to=...` (200)<br>`GET /api/v1/reports/export/users/preview?from=...&to=...&q=...` (200)<br>`GET /api/v1/reports/export/users?format=pdf` (200) | [30-Day Range](POST_DEPLOYMENT_E2E_SCREENSHOTS/reports_export_sheet_30days.png)<br>[Empty Match](POST_DEPLOYMENT_E2E_SCREENSHOTS/reports_export_sheet_filtered_empty.png) |
| **Attendance** (`/#/admin/attendance`) | AppBar Export (`ወደ ውጭ ላክ`) | Default screen year (`year=2019`) | `12` | `GET /api/v1/reports/export/attendance/preview?year=2019` (200) | — |
| **Inventory** (`/#/admin/inventory`) | AppBar Export (`ወደ ውጭ ላክ`) | Default (`Inventory`, `Stock Movements`, `Fines` tabs) | `2` | `GET /api/v1/reports/export/inventory/preview` (200) | — |

---

## 4. Authenticated PDF, XLSX & CSV Content & Calculation Verification

Using a real HTTP login session (`POST /api/v1/auth/login` -> `200 OK`) against `https://app.hersolan.pro/api/v1`, every exported CSV row, XLSX `Summary` & `Members` worksheet, and PDF document was parsed and compared against `/preview`:

| Kind & Filter | Preview Count | CSV Rows | XLSX Summary / Rows | PDF Size & Header |
|---|---|---|---|---|
| `users` (`q=QA_EXPORT`) | `2` | `2` (`QA_EXPORT_CHOIR_ALPHA`, `QA_EXPORT_EDU_BETA`) | `Matching members: 2`, `Members` sheet: `2` | `132,327 B` (`%PDF-`) |
| `users` (`q=QA_EXPORT&status=active`) | `1` | `1` (`QA_EXPORT_CHOIR_ALPHA`) | `Matching members: 1`, `Members` sheet: `1` | `132,039 B` (`%PDF-`) |
| `users` (`q=QA_EXPORT&status=pending`) | `1` | `1` (`QA_EXPORT_EDU_BETA`) | `Matching members: 1`, `Members` sheet: `1` | `132,334 B` (`%PDF-`) |
| `users` (`q=QA_EXPORT&department_id=1`) | `1` | `1` (`QA_EXPORT_CHOIR_ALPHA`) | `Matching members: 1`, `Members` sheet: `1` | `131,969 B` (`%PDF-`) |
| `users` (`q=QA_EXPORT&from=2026-10-01&to=2026-10-31`) | `1` | `1` (`QA_EXPORT_CHOIR_ALPHA`) | `Matching members: 1`, `Members` sheet: `1` | `133,295 B` (`%PDF-`) |
| `users` (`q=QA_NONEXISTENT_999`) | `0` | `0` | `Matching members: 0`, `Members` sheet: `0` | `130,311 B` (`%PDF-`) |
| `attendance` (`status=present`) | `8` | `8` | `3,881 B` | `137,714 B` (`%PDF-`) |
| `attendance` (`status=absent`) | `0` | `0` | `3,176 B` | `129,610 B` (`%PDF-`) |
| `attendance` (`q=QA_NONEXISTENT_999`) | `0` | `0` | `3,192 B` | `130,149 B` (`%PDF-`) |
| `inventory` (`status=active`) | `2` | `2` | `3,884 B` | `133,085 B` (`%PDF-`) |
| `inventory` (`category=nonexistent_cat`) | `0` | `0` | `3,695 B` | `129,617 B` (`%PDF-`) |
| `contributions` (`status=paid`) | `5` | `5` | `3,388 B` | `133,143 B` (`%PDF-`) |

---

## 5. Remaining Minor Observations

- **Clear Filters Search Input Text**: Clicking `Clear Filters` resets the active query parameters, updates `Matching records:` and the active criteria banner immediately, and sends an unfiltered `/preview` request; however, the `TextField` controller in `ReportExportSheet` cleared its text only on state rebuild if not focused. No backend or filtering defect exists.
- **No unnecessary UI changes**: Existing screens and workflows were preserved; `ReportExportSheet` is already integrated cleanly across all export buttons.
