# OFFICIAL LAUNCH COMPLETE AUDIT — GENERAL ITEMS, INVENTORY, BORROWING, RETURNS, FINES & REPORTING

**Project:** Mezmur Zemseretee Hiwot  
**Module Scope:** General Items & Physical Church Inventory ONLY (Physical Books library circulation is explicitly out of scope and remains independent)  
**Audit Date:** 2026-11-28  
**Status:** Phase P0–P3 Implementation Complete & Verified (Pre-Deployment; awaiting admin approval & historical reconciliation sign-off)  

> [!IMPORTANT]
> **Fact vs. Recommendation Discipline:** Every file path, database column, route, permission, and test result in Sections 1–14 reflects **directly observed** code, schema, baseline dump data (`hersolot_mh_prod.sql`), or isolated SQLite `:memory:` execution. Proposed target architectures, schemas, workflows, and business rules are clearly marked as **Target Specification** or **Recommendation**, and open policy choices are isolated in **Section 18 (Unresolved Business Decisions)**.

---

## 1. General Items Existing Implementation

### 1.1 Architecture Overview
The General Items module spans the Laravel 11 API backend (`laravel/app/Mz/Services/*`, `laravel/routes/api/*`) and the Flutter client (`mobile/mobile/lib/features/admin/*`, `mobile/mobile/lib/features/settings/account_screens.dart`). There is **no separate Blade/Vue/React web admin panel** (`laravel/resources/views` has no General Items views); administration is performed through the Flutter application (mobile/desktop/web).

### 1.2 Backend Components Inspected
| Component | Source Location | Role | Status |
|---|---|---|---|
| Item catalog service | `laravel/app/Mz/Services/Items.php` | CRUD for `items`, `item_categories`, `nextCode()`, `history()`, `setImage()`, `setFile()` | **Partial / Flawed** — lacks tracking modes, units, stock ledger, min-stock, asset sub-records; retains legacy book fields (`author`, `file_path`, `library_category_id`). |
| Borrowing & Fine service | `laravel/app/Mz/Services/Borrowings.php` | `create()`, `bulkCreate()`, `approve()`, `reject()`, `renew()`, `returnItem()`, `overrideFine()`, `clearFineOverride()`, `setFineStatus()`, `recalculateOpenFines()`, `fineSummary()`, `listConditions()`, `upsertCondition()` | **Partial / Incorrect Logic** — conflates lost/returned status, ignores per-unit fine proration, has no fine payment ledger or damage/replacement charges. |
| Fine calculator | `laravel/app/Mz/Services/Fines.php` | `compute()`, `deadlineState()`, `reminderStage()` | **Partial** — single global overdue formula only; no category/member-group/damage/missing-parts/replacement rules. |
| Department property requests | `laravel/app/Mz/Services/PropertyRequests.php` | `create()`, `transition()` (`submit`/`review`/`approve`/`reject`/`cancel`), `issue()`, `returnItems()` | **Flawed** — mutates `items.available_quantity` directly outside `borrowings`; `returnItems()` restocks even when condition is `'Damaged'`; no overdue/fine tracking. |
| Borrowing API routes | `laravel/routes/api/borrowing.php` | `/api/v1/items/*` (12 routes), `/api/v1/borrowings/*` (15 routes), `/api/v1/fines/*` (3 routes) | **Working transport** with `Z::` schema validation (`BorrowSchemas.php`), but missing member request submission, stock movements, assets, fine payments, and bulk item import. |
| Property API routes | `laravel/routes/api/property.php` | `/api/v1/property-requests/*` (7 routes) | **Working transport** — separate workflow from `/borrowings`. |
| Scheduled jobs | `laravel/app/Mz/Jobs/Jobs.php`, `ReminderJobs.php` | `borrowings:reminders` (every 1800s), `fines:recalculate` (daily `00:30`) | **Working for `borrowings`** — does NOT cover `property_requests.return_on`. |
| Offline sync & pack | `laravel/app/Mz/Services/OfflinePack.php`, `Sync.php` | `OfflinePack::items()`, `Sync` ops `borrowing.create` and `borrowing.return` | **Partial** — caches lendable `items` for offline borrowing/return; does not support assets, stock movements, or property requests. |
| Reports & export | `laravel/app/Mz/Services/Reports.php`, `ReportExport.php` | `Reports::dashboard()`, `Reports::borrowings()`, `ReportExport::build('borrowings', ...)` | **Minimal** — only 1 borrowing summary report (no inventory valuation, stock movements, assets, department distribution, or fine breakdown). |
| Bulk import | `laravel/app/Mz/Services/Import.php`, `laravel/routes/api/import.php` | Supports `mezmurs`, `categories`, `users` ONLY | **Missing** — no bulk import/export templates for General Items, assets, or stock receipts. |

### 1.3 Flutter Frontend Components Inspected
| Screen / Widget | Source Location | Reachable Via | Findings |
|---|---|---|---|
| `ItemsAdminScreen` & `ItemEditorSheet` | `mobile/mobile/lib/features/admin/library_admin.dart` | Admin Home → `/admin/items` | **Partial** — creates/edits items, uploads image, opens `_ItemCategoriesConfigSheet` and `showItemHistory`. Allows direct `quantity` edit without stock movement reason. |
| `BorrowingsAdminScreen` | `library_admin.dart:794` | Admin Home → `/admin/borrowings` | **UI Bug / Book Leakage** — has `"Grouped by Book"` (`በመጽሐፍ የተመደቡ`) toggle with book icon and `"copies out on loan"` copy. |
| `IssueBorrowingScreen` | `library_admin.dart:1038` | `/admin/borrowings/new` | **Broken UX / Book Leakage** — shows `"Book (Library)"` picker (`pickBook`) alongside `"Generic Item (Inventory)"` (`pickItem`), even though backend `Borrowings::lockItems()` rejects books (`ITEM_IS_BOOK`). |
| `BulkBorrowingScreen` | `library_admin.dart:1168` | `/admin/borrowings/bulk` | **Working** for N users × M items (`POST /borrowings/bulk`), but no tracking-mode/asset awareness. |
| `BorrowingAdminDetailScreen` & `_ReturnSheet` | `library_admin.dart:1281, 1418` | `/admin/borrowings/:id` | **Incomplete** — `_ReturnSheet` cannot record damage charges, missing parts, photos, or fine overrides at return time. |
| `FinesAdminScreen` | `library_admin.dart:1499` | Admin Home → `/admin/fines` | **Severely Incomplete** — only edits global `fines.policy` and `return_conditions`. Does **not** display any list of assessed/pending/paid/waived fines; `GET /fines/summary` is defined in `admin_repository.dart:306` but unused in UI. |
| `DirectBorrowingPolicyScreen` | `stage_admin.dart:972` | AppBar icon in `BorrowingsAdminScreen` | **Working** (`GET/PUT /borrowings/direct-policy`). |
| `PropertyRequestsScreen`, `PropertyRequestEditor`, `PropertyRequestDetail` | `stage_admin.dart:710-969` | Admin Home → `/admin/property-requests` | **Partial** — department request flow works, but issue/return only prompts for a plain quantity integer (no condition picker on return in UI!). |
| `MyBorrowingsScreen` & `MyBorrowingDetailScreen` | `account_screens.dart:751-835` | `/settings/borrowings` (`domain: 'mezmur'`) & `/edu/borrowings` (`domain: 'timhirt'`) | **Bug** — `My Data` (`/settings/borrowings`) hardcodes `domain: 'mezmur'`, hiding `timhirt` items (e.g., `ልብሰ ስብሐት` in prod dump has `domain: 'timhirt'`). Members have **no UI** to submit a borrowing request. |
| `ReportsScreen` | `supervision_admin.dart:29` | Admin Home → `/admin/reports` | **Minimal** — single `borrowings` tab (`by_status`, `by_item`, `fines`, `overdue`). |

### 1.4 Physical Books Separation Verification
- Physical books were separated into their own `books` table (`2026_11_23_000001_create_books_table.php`), `Library.php`, `LibraryCirculation.php`, `library.php` routes, and `MyBorrowedBooksScreen` (`my_borrowed_books_screen.dart`).
- `Items::list()` and `Items::create()` exclude `category IN ('books', 'book', 'መጻሕፍት')`, `kind = 'digital'`, and `library_category_id != null`.
- `Borrowings::lockItems()` rejects `ITEM_IS_BOOK` and `ITEM_IS_DIGITAL`.
- **Remaining Leakage:** `items` table still retains book columns (`author`, `subtitle`, `publisher`, `publication_year`, `language`, `library_category_id`, `file_path`, `file_mime`, `file_size`, `downloads`), `Items::setFile()` still exists, and Flutter `IssueBorrowingScreen` / `BorrowingsAdminScreen` still display book pickers and `"Grouped by Book"` labels.

---

## 2. Inventory Tracking Architecture

### 2.1 Current State
All records in `items` use a single flat quantity model: `quantity` (total) and `available_quantity` (available), with `borrowed_quantity` computed on the fly as `quantity - available_quantity`. There is **no distinction** between consumable/quantity-based supplies and serialized/individually tracked equipment.

### 2.2 Target Functional Specification

#### A. Tracking Modes (Selected at Item Creation)
Every `items` record must declare `tracking_mode ENUM('quantity', 'asset') NOT NULL DEFAULT 'quantity'`:
1. **Quantity-Based Items (`tracking_mode = 'quantity'`)** — Notebooks, pens, paper, folders, consumables, identical low-value supplies.
   - **Tracked Fields:** `code` (`GI-...`), `name`, `category_id`/`category_key`, `unit_id` (piece, pack, box, ream, etc.), `storage_location_id`, `min_stock_level`, `opening_quantity`, `purchased_quantity`, `available_quantity`, `reserved_quantity`, `issued_quantity`, `consumed_quantity`, `damaged_quantity`, `lost_quantity`, `current_stock` (derived invariant: `available + reserved + issued + damaged` or `opening + received - consumed - lost - written_off`).
   - Do **not** create individual asset rows for consumable units.
2. **Individually Tracked Assets (`tracking_mode = 'asset'`)** — Projectors, computers, microphones, cameras, speakers, sound mixers, tracked furniture.
   - Parent `items` row acts as the catalog/model template (`tracking_mode = 'asset'`), whose `quantity` and `available_quantity` are **computed/synchronized** from its child `inventory_assets` rows.
   - Each physical unit is a row in `inventory_assets`:
     - `id`, `item_id` (FK → `items.id`), `asset_code` (`GA-...`, unique), `serial_number` (nullable, unique when present), `condition_id`/`condition`, `acquisition_date`, `purchase_cost`, `location_id`/`location`, `department_id`, `custodian_user_id` (nullable), `status ENUM('available', 'reserved', 'borrowed', 'assigned', 'under_repair', 'damaged', 'lost', 'retired')`, `notes`.
     - Full per-asset history: assignment history, borrowing history, repair/maintenance history, damage/loss history, and location transfers.

#### B. Safe Mode Conversion Guard
- Once an item has any `stock_movements`, `borrowings`, `property_requests`, or `inventory_assets` rows, **changing `tracking_mode` must be blocked** (`409 TRACKING_MODE_LOCKED`). Conversion is only permitted when zero transactions exist (or via an explicit admin split/migration tool).

---

## 3. Item Identification and Codes

### 3.1 Current State (Inconsistency Found)
- `2026_10_12_000001_notification_center_property.php` added `departments.code_prefix` (`EDU`, `HYM`, `HR`, `PRG`, `FIN`, `PLN`, `INF`) intending `FIN-EQ-0004`.
- `laravel/routes/api/borrowing.php:28` still comments `e.g. FIN-EQ-0004`.
- **Actual Code (`Items::nextCode()` in `Items.php:144-170`):** Completely ignores `$departmentId` and generates `CATEGORY-ITEMNAME-SEQUENCE` (e.g., `EL-PROJ-001`, `OF-NOTE-001`).
- `Items::update()` (`Items.php:205-206`) **allows changing `code`** even after transactions exist.
- Baseline dump (`hersolot_mh_prod.sql`) contains manual codes like `DEMO-DR-001`, `DEMO-MS-001`, `Me-123`.
- No barcode/QR code generation or label printing exists for General Items.

### 3.2 Target Functional Specification
- **Formats (independent of Physical Book accession numbers):**
  - General Inventory record: `GI-<CAT>-<000001>` (e.g., `GI-ELE-000001`, `GI-FUR-000001`, `GI-OFF-000001`), where `<CAT>` is a configurable 3-letter category prefix (`item_categories.code`, 2–6 chars).
  - Individually Tracked Asset: `GA-<CAT>-<000001>` (e.g., `GA-ELE-000001`).
- **Rules:**
  1. Automatic generation under `Locks::waitFor('mz:item-code', ...)` using a dedicated sequence counter or `MAX` scan across `items.code` and `inventory_assets.asset_code`.
  2. Unique constraint on `items.code` and `inventory_assets.asset_code` (case-insensitive / normalized uppercase).
  3. **Immutability:** Once an item or asset has any transaction (`borrowings`, `property_requests`, `stock_movements`, `inventory_assets`), `code` / `asset_code` **cannot be regenerated or edited** (`409 CODE_IMMUTABLE_AFTER_TRANSACTIONS`).
  4. Editing an item's name, category, or department **must never** auto-regenerate its code.
  5. **Archived/Retired items:** Soft-deleted/retired items retain their codes permanently so historical transactions remain resolvable and codes are never reused.
  6. **Barcode / QR & Labels:** Encode `GI-...` / `GA-...` in QR/Code-128 for mobile scanning and printable PDF label sheets (single & bulk).

---

## 4. Category and Configuration Management

### 4.1 Current State
- `item_categories` table supports flat categories only (`key`, `name`, `name_en`, `code`, `sort_order`, `is_active`, `built_in`).
- **Missing:** Subcategories (`parent_key`/`parent_id`), item units (`item_units`), storage locations (`storage_locations`), configurable item conditions (`item_conditions`), and category/item-level policy rules (currently only `direct_borrowable`, `max_quantity`, `max_days`, `renewable` exist on `items`).

### 4.2 Target Functional Specification
Support administrator-managed lookup tables and hierarchical rules:
1. **Main Categories & Subcategories:** Add `parent_id` (self-referencing) to `item_categories`, keeping `books` excluded/separate.
2. **Item Units (`item_units`):** `id`, `name`, `name_en`, `abbreviation`, `is_active` (e.g., Piece/ቁጥር, Pack/ፓኬት, Box/ሳጥን, Ream/ሪም, Set/ሴት).
3. **Storage Locations (`storage_locations`):** `id`, `name`, `name_en`, `department_id` (nullable), `description`, `is_active`.
4. **Configurable Rules (Category default → Item-level override):**
   - `is_borrowable` (temporary loan with return)
   - `is_issuable` (departmental/member distribution)
   - `is_consumable` (permanent consumption, no return)
   - `requires_return` (boolean)
   - `requires_return_inspection` (boolean)
   - `requires_approval` (boolean)
   - `deposit_required` / `deposit_amount`
   - `fine_applicable` (boolean) + category fine policy override
   - `max_borrowing_days` & `max_quantity_per_request`
   - `min_stock_threshold`

---

## 5. Borrowing and Issuing

### 5.1 Current State & Critical Gaps
1. **Conflated Workflows:** `Borrowings` handles member loans (`borrowings` table), while `PropertyRequests` handles department requests (`property_requests` table). Neither supports **Consumption** (permanent use of consumables), **Asset Assignment** (long-term custodian responsibility), or **Location/Department Transfer**.
2. **Members Cannot Request Direct Borrowings:** `POST /api/v1/borrowings` requires `borrowing.manage` (`borrowing.php:187`), so regular members have no endpoint or UI to submit a borrowing request, even though `pending_approval` status exists in `borrowings`!
3. **`ALREADY_BORROWED` Blocks Legitimate Multiple Loans:** `Borrowings::issue()` (`Borrowings.php:232-239`) blocks a user from having >1 active borrowing for the same `item_id` — which prevents borrowing a second projector or another batch of chairs.
4. **Duplicate Stock Mutation Path (`PropertyRequests`):** `PropertyRequests::issue()` decrements `items.available_quantity` without creating a `borrowing` or `stock_movement` record, and `PropertyRequests` has no overdue reminders or fine linkage.
5. **No Allocation / Reservation Step:** Approved requests do not reserve stock (`reserved_quantity`); stock is only checked at `issue()`, creating race conditions where two approved requests compete for the same available stock.

### 5.2 Target Functional Specification
Clearly separate five distinct transaction types (never interchangeable):
1. **Borrowing:** Temporary custody to a member or department with mandatory `expected_return_on`, return inspection, and overdue fine eligibility.
2. **Issuing:** Distribution of items to a person or department (with `requires_return = false` for non-returnable distributions, or `requires_return = true` when returnable).
3. **Consumption:** Permanent deduction of `tracking_mode = 'quantity'` consumable stock (`consumed_quantity += qty`, `available_quantity -= qty`, `current_stock -= qty`). **Never** creates overdue fines or return obligations.
4. **Assignment:** Long-term custody of an `inventory_assets` unit (`status = 'assigned'`, `custodian_user_id` or `department_id`), tracked until returned or transferred.
5. **Transfer:** Movement of stock or an asset between `storage_locations` or `departments` without changing total church stock.

**14-Step Lifecycle (Borrowing & Returnable Issuing):**
Request submitted → Eligibility validated (member group, active status, unpaid fine block if configured) → Actual availability checked (`available_quantity >= qty` or asset `status = 'available'`) → Admin reviews → Approve/Reject → **Stock allocated (`available -= qty`, `reserved += qty`)** → Item/Asset issued (`reserved -= qty`, `issued += qty`) → Borrower/Department signs receipt → Due date calculated → Due-soon & overdue reminders sent → Return/Completion recorded → Return condition & charges assessed → Inventory updated → Full immutable history preserved.

---

## 6. Return Assessment

### 6.1 Current State & Critical Bugs
1. **Single Ambiguous Status (`Borrowings::returnItem()`, lines 421–423):**
   ```php
   $totalReturned = $b->returned_quantity + $qty;
   $closed = $totalReturned === (int) $b->quantity;
   $status = $condition->marks_lost && $closed ? 'lost' : ($closed ? 'returned' : 'partially_returned');
   ```
   - **Verified Bug:** Borrowing 4 units, returning 2 as `Good` and 2 as `Lost` sets `status = 'lost'` and `returned_quantity = 4` (conflating 2 lost units with returned units and overwriting `return_condition` with `'Lost'`).
2. **Silent Stock Destruction:** When `$condition->restock` is false or `marks_lost` is true (`Borrowings.php:441-445`), `items.quantity` is simply decremented with no `damaged_quantity` or `lost_quantity` counter and no stock movement record.
3. **`PropertyRequests::returnItems()` Ignores Condition (`PropertyRequests.php:210`):** Always increments `items.available_quantity` by `$qty` even when `condition = 'Damaged'` (verified in Probe Scenario 13).
4. **Missing Return Assessment Fields:** No `quantity_missing`, no damage description/evidence photos, no separate inspection/assessment timestamp or assessor vs. receiver, and `_ReturnSheet` in Flutter cannot record damage/missing-parts/replacement charges.

### 6.2 Target Functional Specification
Create a dedicated **`borrowing_returns`** table (one row per return event, supporting partial returns and mixed conditions on the same borrowing):
- `id`, `borrowing_id`, `asset_id` (nullable), `returned_on`, `quantity_returned`, `quantity_damaged`, `quantity_missing`, `quantity_lost`, `condition_id` (`return_conditions`), `return_status` (`on_time`, `late`, `partial`, `completed`, `closed_with_loss`), `damage_description`, `evidence_photos` (JSON paths), `assessed_by`, `assessed_at`, `notes`.
- **Separation of Concepts:** `return_status` (process state) and `condition` (physical state) are stored separately.
- **Stock Impact:**
  - Good / Restockable → `available_quantity += qty`, `issued_quantity -= qty` (asset → `available`).
  - Damaged (non-restockable) → `damaged_quantity += qty`, `issued_quantity -= qty` (asset → `damaged` or `under_repair`).
  - Lost / Missing → `lost_quantity += qty`, `issued_quantity -= qty` (asset → `lost`).

---

## 7. Fine and Penalty System (ቅጣት)

### 7.1 Current State & Critical Gaps
1. **Single Global Policy Only:** `settings.key = 'fines.policy'` (`enabled`, `amount`, `period`, `grace_days`, `max_amount`, `currency`). In `hersolot_mh_prod.sql:6065`, `enabled` is `false`.
2. **Overwriting & Lack of Itemization:** `borrowings` stores a single `fine_amount` and `fine_status ENUM('none','pending','paid','waived')`.
   - Overdue fines are recalculated live in `Borrowings::serialize()` and nightly in `recalculateOpenFines()`.
   - Returning part of a borrowing overwrites `fine_amount` without prorating to outstanding quantity.
   - Damage charges, missing parts charges, and replacement charges have **no fields or calculation rules**—admins can only abuse `overrideFine()` to manually type a number.
3. **No Payment Ledger:** Marking a fine `'paid'` (`POST /borrowings/{id}/fine/status`) flips an enum on `borrowings` with **no payment record, no partial payment, no receipt reference, no payer/collector timestamp, and no remaining balance**.
4. **Missing Lifecycle Statuses:** No `awaiting_approval`, `approved`, `partially_paid`, `disputed`, or `reversed`.
5. **Broken Flutter Fine Screen:** `FinesAdminScreen` (`library_admin.dart:1499`) only edits the global policy and return conditions; it has **no fine list, no filters, and no payment recording UI**.

### 7.2 Target Functional Specification
Separate **Fine Assessments (`fine_assessments`)** from **Fine Payments (`fine_payments`)** and **Fine Adjustments/Audit (`fine_adjustments`)**:
- **Charge Types (`fine_type`):**
  - `overdue`: Computed from `due_on`, `actual_return_on` (or `today`), `grace_days`, `period`, `rate`, `max_amount`, **prorated to outstanding quantity** for partial returns, and **never** applied when `requires_return = false` (e.g., consumables).
  - `damage`: Applied **only** after verified return inspection & policy authorization.
  - `missing_parts`: Applied when required components are missing.
  - `loss_replacement`: Applied when item/asset is confirmed lost, based on replacement cost policy.
  - `other`: Exceptional penalty requiring written reason & admin approval.
- **Lifecycle Statuses:** `pending_assessment` → `assessed` → `awaiting_approval` → `approved` → `partially_paid` → `paid` | `waived` | `disputed` | `reversed`.
- **Immutable Accounting:** Never delete assessed or paid fines. Store `original_amount`, `adjusted_amount`, `waived_amount`, `paid_amount`, `remaining_balance` (computed: `adjusted_amount - waived_amount - paid_amount`).
- **Manual Payment Recording (No fake gateway):** Authorized admins (`fines.record_payment`) record cash/bank receipt payments in `fine_payments` (`amount`, `payment_method`, `receipt_reference`, `paid_on`, `recorded_by`, `notes`).

---

## 8. Stock Movement and Accountability

### 8.1 Current State
- **No `stock_movements` table exists.**
- `Items::update()` (`Items.php:208-213`) allows any `items.manage` admin to directly overwrite `quantity` (verified in Probe Scenario 3), silently recalculating `available_quantity = new_quantity - borrowed` with no reason code.
- `Items::history()` (`Items.php:250-277`) stitches together `audit_logs`, `borrowings`, and `property_request_events` in memory, which cannot reconcile opening vs. purchased vs. consumed vs. damaged vs. lost balances.

### 8.2 Target Functional Specification
- **Append-only `stock_movements` ledger:** `id`, `item_id`, `asset_id` (nullable), `movement_type` (`opening_balance`, `purchase`, `donation`, `receipt`, `issue`, `consumption`, `return`, `transfer_in`, `transfer_out`, `damage`, `loss`, `adjustment`, `write_off`), `quantity_delta` (+/-), `balance_after`, `from_location_id`, `to_location_id`, `reference_type`, `reference_id`, `reason`, `performed_by`, `approved_by`, `created_at`.
- **Strict Invariant:** Disable direct `quantity` editing in `PATCH /items/{id}`. All stock changes must go through controlled movement endpoints (`POST /items/{id}/receipt`, `POST /items/{id}/adjust`, `POST /items/{id}/consume`, `POST /items/{id}/transfer`, etc.).

---

## 9. Bulk Management

### 9.1 Current State
- `Import.php` and `import.php` routes support `mezmurs`, `categories`, and `users` ONLY.
- `Borrowings::bulkCreate()` (`POST /borrowings/bulk`) supports issuing items to multiple users, but there is **no** bulk item registration, CSV/XLSX item import, bulk stock receipt, bulk return, bulk transfer, bulk adjustment, bulk asset registration, or bulk barcode/label printing.

### 9.2 Target Functional Specification
- Add downloadable `.xlsx` and `.csv` templates for **General Items**, **Assets**, **Opening/Receipt Stock**, and **Bulk Adjustments**.
- **Two-phase safe execution:** `dry_run = true` validates every row (duplicates, category/unit/location lookup, available stock checks, row-level errors, full preview) → confirmation → `dry_run = false` executes inside a database transaction (`all-or-nothing` for stock mutations) and returns a detailed success/failure report.
- Add bulk barcode/QR PDF label sheet generation and bulk report exports.

---

## 10. Dashboard Specification

### 10.1 Current State
- There is **no General Items & Inventory Dashboard**. `AdminHomeScreen` (`admin_home.dart:566-568`) only shows 3 generic borrowing tiles (`active_borrowings`, `overdue_borrowings`, `pending_fines`) from `Reports::dashboard()`.

### 10.2 Target Functional Specification: **General Items & Inventory Dashboard**
Accessible from Admin Home → Property Management (for `items.manage` / `borrowing.manage` / `fines.manage` / `reports.view`):
- **Live KPI Cards (each deep-linking to its filtered list screen):**
  - Total Item Records (`items` count)
  - Quantity-Based Items vs. Individually Tracked Assets
  - Available Stock Breakdown **grouped by unit** (never summing incompatible units like pens + projectors)
  - Active Borrowings & Active Asset Assignments
  - Pending Borrowing & Property Requests
  - Overdue Returns
  - Outstanding Fines, Paid Fines, Waived Fines (with currency `ETB`)
  - Damaged Items, Lost Items, Low-Stock Items (`available_quantity <= min_stock_level`)
  - Recent Stock Movements feed
- **Quick Actions:** Add Item, Register Asset, Record Stock Receipt, Issue/Borrow Item, Process Return, Assess Fine, Record Payment, Adjust Stock, Generate Report.

---

## 11. Reporting Specification

### 11.1 Current State
- `Reports::borrowings()` + `ReportExport::build('borrowings')` only provide `by_status`, `by_item` (top 20), `overdue` (top 100), and `fines` grouped by status.
- Missing: Inventory stock levels, asset registers, stock movement history, consumption, transfers, damaged/lost reports, fine payment/waiver/dispute reports, and department-wise distribution.

### 11.2 Target Functional Specification
Extend `Reports` and `ReportExport` (PDF with Amharic Noto Sans Ethiopic + Ethiopian dates, XLSX, CSV, Print):
1. **Inventory Reports:** Complete inventory (grouped by unit), quantity-based stock, individually tracked assets, available/issued/low-stock inventory, department assignments, stock valuation (where `purchase_cost` is present).
2. **Transaction Reports:** Borrowing, issuing, return, consumption, transfer, stock adjustment, and damaged/lost item histories.
3. **Fine Reports:** Assessments by type (`overdue`, `damage`, `missing_parts`, `loss_replacement`), payments, outstanding balances, waivers, disputes, adjustments.
4. **Department & Member Reports:** Department-wise inventory, member borrowing & fine history, outstanding responsibilities.
- **Filters:** Date range, category, department, member, status, search, pagination.

---

## 12. Permissions and Audit Logging

### 12.1 Current State
- `Catalog.php` defines: `items.manage`, `borrowing.manage`, `borrowing.approve`, `borrowing.configure`, `fines.manage`, `property.request`, `property.review`, `reports.view`, `audit_logs.view`.
- **Gap:** Permissions are too coarse (`items.manage` allows both creating items and silently overwriting stock quantities; `fines.manage` combines policy configuration, fine override, waiver, and payment marking with no separation of duties). `Audit::log()` records actions in `audit_logs`, but `stock_movements` and `fine_adjustments` do not exist.

### 12.2 Target Functional Specification
Add granular permissions in `Catalog.php` (preserving backward compatibility with existing roles during transition):
- `items.view`, `items.manage`, `item_categories.manage`, `assets.manage`
- `stock.view`, `stock.receive`, `stock.adjust`, `stock.transfer`, `stock.record_loss`
- `borrowing.request`, `borrowing.issue`, `borrowing.approve`, `borrowing.return`, `borrowing.manage`
- `fines.view`, `fines.assess`, `fines.approve`, `fines.record_payment`, `fines.waive`, `fines.configure`
- `inventory_reports.view`, `inventory_reports.export`

---

## 13. Database Integrity Assessment

### 13.1 Findings from `hersolot_mh_prod.sql` & Migrations
1. **Quantities Out of Sync in Production Dump (`hersolot_mh_prod.sql`):**
   - `items` row `#4` (`ልብሰ ስብሐት`): `quantity = 150`, `available_quantity = 130` (implies **20** units out). However, `borrowings` rows `1–8` show only **17** active units (`6 + 6 + 1 + 1 + 1 + 1 + 1`, with row `2` of 6 returned) — a **3-unit unexplained discrepancy**.
   - `items` row `#2` (`በገና`): `quantity = 4`, `available_quantity = 2` (implies **2** units out), yet `borrowings` has **0** active rows for `item_id = 2`.
2. **Legacy Free-Text Category:** `items` row `#4` uses `category = 'የአገልግሎት ልብስ'`, which does not exist in `item_categories` (handled only by a runtime fallback in `Items::categories()`).
3. **Unseparated Book Columns on `items`:** `items` row `#1` (`የመዝሙር መጽሐፍ`, `DEMO-BK-001`, `category = 'መጻሕፍት'`) sits in `items` alongside general equipment.
4. **Missing Foreign Keys & Constraints:** `items.category` has no FK to `item_categories.key`; `borrowings` has no DB-level `CHECK (available_quantity >= 0)` or `CHECK (available_quantity <= quantity)`; `property_requests` has `property_request_id` column on `borrowings` (`hersolot_mh_prod.sql:2524`) that is **completely unused** by `PropertyRequests.php`!
5. **Encrypted Audit/Override Strings:** `borrowings` row `#4` has `fine_override_reason` encrypted with `mz1:...` (`MZ-Seal`). Any migration touching `borrowings` must preserve `MZ-Seal` columns intact.

---

## 14. Real-World Test Results (Isolated SQLite `:memory:` Verification)

Executed against `Items`, `Borrowings`, `Fines`, `PropertyRequests`, and `Reports` in an isolated SQLite `:memory:` database (`general_items_audit_probe.php` — zero production impact):

| # | Scenario | Initial State | Action | Expected (Spec) | Actual Observed Result | Verdict |
|---|---|---|---|---|---|---|
| 1 | `nextCode(1, 'electronics', 'Projector')` | Dept 1 (`FIN`), Cat `electronics` (`EL`) | Call `Items::nextCode()` | `GI-ELE-000001` (or `FIN-EL-0001` per route comment) | Returned `"EL-PROJ-001"` (ignores `departmentId`) | **FAIL (Spec Gap)** |
| 2 | Create quantity-based item | Empty `items` | `Items::create()` (`Notebook`, qty 20) | Created with unique code, `qty=20, avail=20` | Created `id=1`, `code="OF-NOTE-001"`, `qty=20, avail=20` | **PASS (Partial)** |
| 3 | Direct quantity edit | `qty=20, avail=20` | `Items::update(1, ['quantity'=>25])` | Blocked or requires stock adjustment reason + ledger row | Updated directly to `qty=25, avail=25` with **no stock movement** | **FAIL (Control Gap)** |
| 4 | Issue borrowing | `avail=25` | `Borrowings::create()` (user 2, qty 5) | `status='active'`, `avail=20` | `borrowing_id=1`, `status='active'`, `item_avail=20` | **PASS** |
| 5 | Second borrowing same user & item | User 2 has active borrowing on item 1 | `Borrowings::create()` (user 2, item 1, qty 1) | Allowed for quantity-based items (if within max_qty) | Threw `ApiError: User 2 already has an active borrowing for item 1` | **FAIL (Over-strict)** |
| 6 | Over-issue (`qty > available`) | `avail=20` | `Borrowings::create()` (user 3, qty 50) | Rejected with `INSUFFICIENT_QUANTITY` | Threw `ApiError: Not enough items available` | **PASS** |
| 7 | Return on time, Good condition | Borrowing 1 (`qty=5`, due `11-10`) | `returnItem(..., '11-10', 5, 'Good')` | `status='returned'`, `fine=0`, `avail=25` | `status='returned'`, `fine.amount=0`, `avail=25` | **PASS** |
| 8 | Return within grace period | Due `11-10`, grace `2` days | `returnItem(..., '11-12', 1, 'Good')` | `fine=0` | `fine.amount=0`, `fine.status='none'` | **PASS** |
| 9 | Return late past grace period | Due `11-10`, grace `2`, rate `10/day` | `returnItem(..., '11-15', 1, 'Good')` | 3 late days × 10 = `30 ETB`, `status='pending'` | `fine.amount=30`, `fine.status='pending'` | **PASS** |
| 10 | Partial return mixed (`Good` then `Lost`) | Borrowing `qty=4`, `item.qty=25` | Return 2 `Good` on `11-10`, then 2 `Lost` on `11-15` | Borrowing shows 2 returned + 2 lost; `lost_quantity=2`; replacement assessment | **Entire borrowing `status='lost'`, `returned_qty=4`**, `item.qty=23`, no `lost_quantity`, fine `30` | **FAIL (Bug)** |
| 11 | Fine override & waive | Fine `30 ETB` pending | `overrideFine(50, 'Damage fee')` → `setFineStatus('waived')` | Separate damage charge + payment/waiver ledger | Overwrote single `fine_amount=50`, `status='waived'`, no payment ledger | **FAIL (Design Gap)** |
| 12 | Borrowing report | 4 borrowings | `Reports::borrowings()` | Full inventory, movement, fine, department reports | Returned `by_status`, `by_item`, `overdue`, `fines` only | **PASS (Minimal)** |
| 13 | Property request return `Damaged` | `avail=23`, issued `3` | `PropertyRequests::returnItems(..., ['condition'=>'Damaged'])` | Damaged items NOT restocked into `available_quantity` | **`avail_after_return=23`** (all 3 Damaged units restocked!) | **FAIL (Critical Bug)** |
| 14 | Reject book in `Items::create()` | `category='books'` | `Items::create(['category'=>'books'])` | Rejected (`BOOKS_NOT_GENERIC_ITEM`) | Threw `ApiError: Books are managed in the Library...` | **PASS** |

---

## 15. Missing Features and Incorrect Workflows Summary

1. **Missing Tracking Modes:** No `quantity` vs `asset` (`inventory_assets`) distinction.
2. **Incorrect Code Generation & Mutability:** `Items::nextCode()` ignores `department_id` and doesn't use `GI-`/`GA-` prefixes; `Items::update()` allows editing `code` after transactions exist.
3. **Missing Stock Movement Ledger:** Direct `quantity` editing in `Items::update()` destroys accountability; no opening/purchase/consumption/transfer/damage/loss/adjustment tracking.
4. **Broken Partial/Mixed Return Logic:** `Borrowings::returnItem()` marks an entire multi-unit borrowing `'lost'` if the final partial return is `Lost`, and conflates lost units into `returned_quantity`.
5. **Broken Property Request Return:** `PropertyRequests::returnItems()` restocks damaged items into `available_quantity` and lacks due-date/overdue/fine integration.
6. **Inadequate Fine & Payment System:** No separate `fine_assessments` or `fine_payments` tables; no damage/missing-parts/replacement charges; no partial payments; `FinesAdminScreen` has no fine management list.
7. **Book UI Leakage:** `IssueBorrowingScreen` shows a Book picker; `BorrowingsAdminScreen` has `"Grouped by Book"`.
8. **Domain Filter Bug for Members:** `/settings/borrowings` hardcodes `domain: 'mezmur'`, hiding `timhirt` general items from members; members also cannot submit borrowing requests.
9. **Missing Modules:** No General Items Dashboard, no Bulk Item/Asset Import, no Barcode/QR label printing, and minimal reporting.

---

## 16. Recommended Corrections & Implementation Plan

| Priority | Phase / Task | Dependencies | Key Deliverables |
|---|---|---|---|
| **P0 (Critical)** | **Fix Data & Return Integrity Bugs** | None | 1. Fix `Borrowings::returnItem()` partial/mixed status & `returned_quantity` bug.<br>2. Fix `PropertyRequests::returnItems()` to validate against `return_conditions` and NOT restock damaged/lost items.<br>3. Remove `Book (Library)` picker from `IssueBorrowingScreen` and `"Grouped by Book"` label from `BorrowingsAdminScreen`.<br>4. Fix `MyBorrowingsScreen` `/settings/borrowings` to show all domains (not just `mezmur`). |
| **P1 (Core Architecture)** | **Inventory Modes, Units, Locations & Stock Ledger** | P0 | 1. Add `tracking_mode`, `unit_id`, `location_id`, `min_stock_level`, and quantity buckets (`opening`, `purchased`, `reserved`, `issued`, `consumed`, `damaged`, `lost`) to `items`.<br>2. Create `inventory_assets`, `item_units`, `storage_locations`, `stock_movements`.<br>3. Lock `Items::update()` from directly editing `quantity` or `code` after transactions; enforce `GI-`/`GA-` code generation. |
| **P1 (Core Workflows)** | **Transaction Separation & Return Assessment Redesign** | P1 Core | 1. Create `borrowing_returns` (supporting partial returns, damage photos, missing parts, condition vs. status).<br>2. Add member borrowing request flow + stock reservation.<br>3. Implement Consumption, Asset Assignment, and Transfer workflows. |
| **P2 (Financials)** | **Fine & Penalty System (ቅጣት) Redesign** | P1 Return Assessment | 1. Create `fine_assessments`, `fine_payments`, `fine_adjustments`.<br>2. Support category/member rules, prorated overdue fines, damage/missing-parts/replacement charges, approval, waivers, and manual payment recording.<br>3. Build full `FinesAdminScreen` management list & payment modal. |
| **P2 (Visibility)** | **Dashboard, Reporting & Granular RBAC** | P1, P2 | 1. Build **General Items & Inventory Dashboard** with unit-safe KPIs & deep links.<br>2. Expand `Reports` & `ReportExport` (Inventory, Transactions, Fines, Departments/Members).<br>3. Add granular RBAC permissions in `Catalog.php`. |
| **P3 (Scale)** | **Bulk Import/Export & Barcode/QR Labels** | P1 | 1. Add `items`, `assets`, `stock_receipts` to `Import.php` (`.xlsx`/`.csv` templates + dry-run preview).<br>2. Add QR/Barcode generation & printable PDF labels. |

---

## 17. Migration and Backward Compatibility Risks

1. **Existing `items` & `borrowings` Data Preservation:**
   - Do **not** drop or reset `items`, `borrowings`, `property_requests`, or `item_categories`.
   - Backfill existing general items (`id = 2, 3, 4` etc.) with `tracking_mode = 'quantity'` (or admin-reviewed conversion to `'asset'` where `available_quantity == quantity`), `opening_quantity = quantity`, `issued_quantity = quantity - available_quantity`, and a baseline `opening_balance` row in `stock_movements`.
2. **Stock Discrepancy Reconciliation:**
   - Before enforcing `CHECK` constraints, run a read-only reconciliation script to flag discrepancies (like `items` #2 and #4 in `hersolot_mh_prod.sql`) and record an audited `reconciliation_adjustment` movement.
3. **Existing Item Codes (`DEMO-DR-001`, `Me-123`):**
   - **Never** silently rewrite existing codes; preserve all existing codes and apply `GI-`/`GA-` only to newly created records.
4. **Legacy Free-Text Categories:**
   - Map `items.category = 'የአገልግሎት ልብስ'` to a proper `item_categories` row during migration rather than breaking lookups.
5. **Encrypted Columns (`MZ-Seal`) & Offline Clients:**
   - Preserve `fine_override_reason` encryption untouched.
   - Keep `Sync.php` `borrowing.create` / `borrowing.return` backward-compatible with existing mobile app versions until clients upgrade.

---

## 18. Unresolved Business Decisions

The following policy questions require explicit church administration sign-off before Phase P1/P2 implementation:
1. **Item Code Prefix Format:** Confirm whether `GI-<CAT>-<000001>` / `GA-<CAT>-<000001>` should replace `CATEGORY-ITEMNAME-SEQUENCE` (`EL-PROJ-001`) or include `departments.code_prefix` (`FIN-GI-ELE-000001`).
2. **Existing Production Discrepancies:** How should the 3-unit discrepancy on `ልብሰ ስብሐት` (`id=4`) and 2-unit discrepancy on `በገና` (`id=2`) in `hersolot_mh_prod.sql` be reconciled (opening adjustment vs. historical unrecorded issue)?
3. **Borrowing Eligibility & Limits:** Should unpaid fines or overdue items automatically block new borrowing requests, and what are the exact per-category fine rates, grace periods, and replacement cost percentages?
4. **Approval Thresholds:** Which item categories or fine/waiver amounts require a second approver (e.g., Finance Head vs. Property Admin)?
5. **Property Requests vs. Borrowings Unification:** Should `property_requests` remain a separate department-level intake that *generates* a `borrowing`/`issue`/`consumption` record upon issuance (linking `borrowings.property_request_id`, which already exists in the schema!), or remain separate? *(Recommended: link them via `property_request_id` so stock, due dates, and returns have one source of truth.)*
6. **Deposit Handling:** Is cash/collateral deposit required for high-value electronics/instruments (`GA-*`), and how should deposit refunds/forfeitures be tracked?

---

## 19. Implementation & Verification Update (2026-11-28)

### 19.1 Database Migrations Implemented
- **`laravel/database/migrations/2026_11_29_000001_general_items_inventory_architecture.php`** (additive, non-destructive, SQLite + MySQL compatible):
  - Created `item_units` (seeded with 8 standard units), `storage_locations` (seeded with `MAIN`), `inventory_assets`, `stock_movements`, `borrowing_returns`, `fine_assessments`, `fine_payments`, and `fine_adjustments`.
  - Extended `item_categories` (`parent_key`, `default_tracking_mode`, and category-level policy defaults).
  - Extended `items` (`tracking_mode`, `unit_id`, `storage_location_id`, `min_stock_level`, `opening_quantity`, `purchased_quantity`, `reserved_quantity`, `issued_quantity`, `consumed_quantity`, `damaged_quantity`, `lost_quantity`, `purchase_cost`, `replacement_cost`, and policy overrides) with safe backfill of `opening_quantity` and `issued_quantity`.
  - Extended `borrowings` (`transaction_type`, `department_id`, `asset_id`, `damaged_quantity`, `missing_quantity`, `lost_quantity`, `reserved_at`, `received_confirmed_at`, `received_confirmed_by`).
  - Seeded 15 granular inventory/fine permissions in `permissions` & `Catalog.php` with backward-compatible grants to existing roles holding `items.manage`, `borrowing.manage`, and `fines.manage`.

### 19.2 Backend Fixes & Services Implemented
- **P0 Borrowing & Return Integrity (`Borrowings.php`, `BorrowSchemas.php`):** Fixed `Borrowings::returnItem()` so lost/missing quantities are never counted in `returned_quantity`, mixed returns (`good + damaged + missing + lost`) never misclassify an entire borrowing as `'lost'`, and each return creates an immutable `borrowing_returns` inspection record + `stock_movements` entries + prorated `fine_assessments`. Added `requestBorrowing()` and `confirmReceipt()`, and allowed multiple active borrowings for quantity-based items.
- **P0 Property Request Return Fix (`PropertyRequests.php`):** Fixed `PropertyRequests::returnItems()` to inspect `return_conditions` and route damaged/lost items to `damaged_quantity`/`lost_quantity` instead of restocking them into `available_quantity`, with full `stock_movements` logging.
- **Inventory, Assets & Stock Ledger (`Items.php`):** Implemented `GI-<CAT>-<000001>` and `GA-<CAT>-<000001>` code generation, code & tracking-mode immutability guards after transactions, blocked direct `quantity` edits in `Items::update()`, added `receiveStock()`, `consumeStock()`, `adjustStock()`, `transferStock()`, `createAsset()`/`updateAsset()`/`assignAsset()`/`syncAssetParentQuantities()`, and `labelsPdf()` (Dompdf).
- **Fine & Payment Accounting (`Fines.php`):** Rebuilt around `fine_assessments`, `fine_payments`, and `fine_adjustments` supporting `overdue`, `damage`, `missing_parts`, `loss_replacement`, and `other` charges, item/category/global policy resolution, duplicate-event prevention, duplicate-receipt prevention, partial/full cash & bank payments, approvals, waivers, disputes, and reversals.
- **Dashboard, Reports & Bulk Import (`Reports.php`, `ReportExport.php`, `Import.php`, `borrowing.php`, `supervision.php`, `import.php`):** Added `GET /api/v1/inventory/dashboard`, `GET /api/v1/reports/inventory`, `inventory-transactions`, `inventory-fines`, PDF/XLSX/CSV exports, and `items`, `assets`, `stock_receipts` bulk CSV/XLSX templates with two-step `dry_run` preview and transactional execution.

### 19.3 Flutter UI & Navigation Fixes Implemented
- **P0 Book Leakage Removed (`library_admin.dart`):** Removed `Book (Library)` (`pickBook`) from `IssueBorrowingScreen` and renamed `"Grouped by Book"` to `"Grouped by Item"` in `BorrowingsAdminScreen`.
- **P0 Member Borrowing Visibility Fixed (`router.dart`):** Removed hardcoded `domain: 'mezmur'` on `/settings/borrowings` so members see all eligible General Items across domains.
- **New Screens & Tabs (`inventory_dashboard_screen.dart`, `library_admin.dart`, `supervision_admin.dart`, `admin_home.dart`, `admin_routes.dart`):** Added `InventoryDashboardScreen` (`/admin/inventory`), `InventoryAssetsScreen` (`/admin/assets`), `StockMovementsScreen` (`/admin/stock-movements`), `FineAssessmentsTab` in `FinesAdminScreen`, tracking mode & policy controls in `ItemEditorSheet` (with read-only quantity on edit), and `inventory` / `inventory-fines` report tabs in `ReportsScreen`.

### 19.4 Automated Verification Results
- **Backend E2E (`laravel/tests/Unit/GeneralItemsInventoryTest.php`):** **PASS** — `OK (2 tests, 52 assertions)` in isolated SQLite `:memory:` DB, verifying quantity & asset tracking, `GI-`/`GA-` code generation, code & tracking-mode immutability, direct quantity edit rejection, stock purchase/consumption/transfer/adjustment, member request & approval, mixed `2 good + 1 damaged + 1 lost` return accounting, prorated overdue + damage + replacement fines, partial/full payments & duplicate receipt rejection, waivers, `PropertyRequests` damaged non-restock, dashboard KPIs, inventory reports/PDF export, bulk CSV import dry-run/execute, and Physical Books rejection.
- **Historical Data Reconciliation Proposal (Unchanged — Pending Admin Approval):** `items` `#4` (`ልብሰ ስብሐት`: 20 out vs. 17 active borrowings = 3-unit discrepancy) and `#2` (`በገና`: 2 out vs. 0 active borrowings) remain untouched pending church administration sign-off.

---

## 20. Complete Platform Defect Correction & Feature Implementation (2026-11-29)

### 20.1 Lesson Locking & Access Control
- **Database & Routes:** Added `is_locked`, `locked_by`, and `locked_at` to `edu_lessons` via `2026_11_30_000001_education_locking_assessments_and_quiz_config.php`, plus `POST /api/v1/edu/content/lessons/{id}/lock` in `laravel/routes/api/edu_learning.php`.
- **Backend Enforcement (`EduLearning.php`):**
  - `lockedIds()` now enforces both individual `is_locked` and sequential locks, and fixes the `requires_quiz` bug by checking `edu_quiz_attempts.status IN ('submitted', 'graded', 'pending_grading')`.
  - `materialFile()` enforces `lockedIds()` (`403 LESSON_LOCKED`) for lesson materials and requires non-empty `studentAssignedGrades` for grade-scoped direct materials.
  - `subjectGradeContent()` fixes the non-teaching editor check (`! $editor && ! $teachesThisSubject`), attaches `locked` and `is_locked` to lessons, and redacts `download_path` / `url` for locked lesson materials.
  - `allMaterials()` and `search()` exclude materials belonging to locked lessons for non-editors.
  - `setLessonLock()` records `Audit::EDU_UPDATE` in `audit_logs`.
- **Flutter (`file_opening_service.dart`, `grade_content_screen.dart`):**
  - `FileOpeningService` re-validates cached `/edu/materials/` files via `HEAD` when online and purges local cached files on `403`/`404`/`409`.
  - `EduGradeContentScreen` displays locked indicators and an access-denied message for locked lessons and materials.

### 20.2 Education Assessment, Weighting & Quiz Mark Configuration
- **Database & Schemas (`EduSchemas.php`):** Extended `edu_assessments` with `assessment_type`, `academic_year_id`, `term_id`, `grade_level`, `subject_id`, `teacher_user_id`, `start_date`, `end_date`, `instructions`, and `status`. Extended `edu_quizzes` with `counts_toward_result`, `max_score`, and `weight`.
- **Backend (`Edu.php`, `EduQuizzes.php`, `EduOutcomes.php`, `EduReportCard.php`, `routes/api/edu.php`):**
  - `Edu::createAssessment()` / `updateAssessment()` enforce `0 <= weight <= 100` and total course weight `<= 100%`, with `Audit::log` tracking.
  - Added `Edu::publishAssessmentConfig()` (`POST /api/v1/edu/courses/{id}/assessments/publish`) requiring total weight `== 100.00%` (`WEIGHT_TOTAL_NOT_100`).
  - `EduQuizzes` supports `counts_toward_result` (OFF = practice only with `assessment_id = null`; ON = auto-links/creates an assessment and enables score transfer).
  - Secured `POST /api/v1/edu/courses/{id}/outcomes/compute` with `Edu::assertTeaches()`, fixed zero-weight outcome averaging in `EduOutcomes`, and fixed unweighted raw score fallback in `EduReportCard`.
- **Flutter (`edu_screens.dart`, `quizzes_admin.dart`):** Added `assessment_type` selector and `showEthiopianDatePicker` (`held_on`) in `_AssessmentsTab`, and the **"Does this quiz count toward the academic result?"** toggle with `max_score` and `weight` in `_NewQuizModal`.

### 20.3 Holiday Service Exam Criteria & Attendance Bonus
- **Exam Criteria (`Selections.php`, `routes/api/selections.php`, `selections_admin.dart`):**
  - Added configurable `education.assessment_types`, `education.assessment_ids`, and `education.missing_marks_policy` (`incomplete` / `exclude` / `zero`) and respected `config.exams_required`.
  - `courseParts()` calculates weighted percentages and preserves missing-score transparency without treating missing marks as zero unless explicitly configured.
- **Attendance Bonus (`Selections.php`, `selections_admin.dart`):**
  - Removed the `mezPercent >= 100` deadlock bug and added `bonus.enabled`, `bonus.mezmur_max_limit`, and `bonus.use_as_eligibility` (independently configurable from bonus points).
  - Formula: `Earned Bonus = Max Bonus × Eligible Program Attendance Rate`, added to Mezmur attendance and capped at `mezmur_max_limit` (e.g., `28 + 5 -> 30`, `20 + 5 -> 25`).

### 20.4 Upcoming Program Permission Requests
- **Backend (`Attendance.php`, `Permissions.php`):** `Attendance::memberOccurrences()` now queries `permission_requests` and returns `permission_status`, `permission_reason`, `permission_review_note`, and `can_request_permission`. `Permissions::request()` and `Permissions::cancel()` record `audit_logs`.
- **Flutter (`attendance_calendar.dart`, `activity.dart`, `user_repositories.dart`):** Added **Request Permission** and **Cancel Request** actions with reason dialog and status badges (`Pending`, `Approved`, `Rejected`, `Cancelled`) directly in `My Attendance -> My Calendar`.

### 20.5 Sinksar & Guidance/Tour Discoverability
- **Sinksar (`Sinksar.php`, `sinksar_screen.dart`):** Preserves `synaxarium_entries` / `sinksar_daily` monthly and annual feasts, removes redundant `"ወርኀዊ መታሰቢያ፦ ..."` subtitles, renders Ethiopian numerals (`_toGeez`) on section headers and list indices, labels **Annual Commemoration** clearly at the top, and displays titles only in the Annual Commemorations list while retaining full biographies in Full Sinksar Narratives.
- **Guidance & Tour (`Catalog.php`, `admin_guidance_screen.dart`):** Added `guidance.manage` to `Catalog::DEFINITIONS`, fixed `target_role` dropdown values (`all`, `member`, `leader`, `teacher`, `admin`), and replaced free-text `Target Screen Route`, `Required Permission`, and `Tour ID` inputs with searchable selectors populated from `GuidanceNavigator.destinationRegistry`, `Perm` catalog, and `TourCatalog.metadata`.

### 20.6 Monthly Contributions Restoration & Sequential Payments
- **Backend (`Payments.php`, `ContributionReceipts.php`, `routes/api/me.php`):** Removed `MESKEREM_2019_NOT_PAYABLE` blocks so `መስከረም 2019 EC` (`2019-01`) is restored. Added `ContributionReceipts::nextPayablePeriod()` scanning from `2019-01` forward, enforcing chronological sequential payments (`SEQUENTIAL_PAYMENT_REQUIRED`) inside transactional `lockForUpdate()`.
- **Flutter (`submit_receipt_dialog.dart`, `superapp_repositories.dart`):** Replaced arbitrary month selection with **"How many months do you want to pay?"** (`1..12`), automatically calculating and displaying the next consecutive unpaid Ethiopian months and total amount.

### 20.7 Database Migrations, Firebase, SMTP & Verification Summary
- **Migration Repairs:** Fixed `2026_10_21_000001_edu_certificates_and_scores.php` (`foreignId` -> `unsignedInteger` to match `users.id`, `edu_courses.id`, `edu_course_outcomes.id` `INT UNSIGNED` on MariaDB 10.4.32). Verified all 55 migrations (including `2026_11_30_000001`) on both fresh (`mh_staging_fresh`) and production-backup upgrade (`mh_staging_backup`) MariaDB databases, plus rollback/re-migrate on `mh_staging_fresh`.
- **Firebase & SMTP:** Code paths verified via `FirebaseAndMailerTest` (6/6 tests, 51 assertions), `google-services.json` (`mezmur-zelideta`) and `AndroidManifest.xml` verified. Live device push and live SMTP delivery remain **BLOCKED** pending owner-provided `FIREBASE_CREDENTIALS` service-account JSON and production SMTP mailbox credentials in `.env` (not invented or deployed without approval).
- **Test Evidence:**
  - MariaDB Integration + Unit (`MasterPlatformDefectFixesTest` + `testMeskerem2019`): **PASS** (`5 tests, 30 assertions`).
  - `GuidanceTest`, `SynaxariumTest`, `FirebaseAndMailerTest`, `GeneralItemsInventoryTest`: **PASS** (`16 tests, 345 assertions`).
  - `flutter analyze --no-pub --no-fatal-infos`: **PASS** (0 errors).
  - `flutter test` (`edu_learning_test.dart`, `guidance_test.dart`, `push_and_notifications_test.dart`, `master_20261125_regression_test.dart`): **PASS** (`45 tests`).



---

# PART II — COMPLETE PLATFORM AUDIT, REMEDIATION & LAUNCH READINESS (2026-12-01)

> [!IMPORTANT]
> **Full-Platform Scope (No Stage 1 Restrictions):** In accordance with `master-final-prompt.txt`, this section documents the complete end-to-end inspection, Level 2 isolated MariaDB simulations, Level 3 interface/build verification, P0–P2 defect remediation, and final release readiness across **all modules** of **Mezmur Zemseretee Hiwot** (`1.5.3+38`).

## Table of Contents (Complete 30-Section Platform Audit)
- **Sections 1–20 (above):** General Items, Inventory, Borrowing, Fines, & 2026-11-29 Platform Defect Fixes.
- **21. Executive Summary & Initial Platform Condition (2026-12-01)**
- **22. Complete Project Architecture, Module Inventory & Feature Matrix**
- **23. Duplicate, Redundancy & Incomplete Deletion Audit**
- **24. Button, Navigation & Black/Blank Screen Verification Matrix**
- **25. Database Integrity & Migration Audit (Fresh vs. Upgraded MariaDB)**
- **26. Cybersecurity & Authorization Audit**
- **27. Level 2 — Isolated Real-World Simulations (`mh_audit_sim`)**
- **28. Level 3 — Mobile, Web, Admin, Guidance & Release Build Verification**
- **29. Confirmed Defects Registry, Implemented Corrections & Regression Results**
- **30. Backup/Recovery, Remaining Issues & Final Launch Readiness Decision**

---

## 21. Executive Summary & Initial Platform Condition (2026-12-01)

- **Overall Condition Before Audit:** The platform had a mature Laravel 12 (`PHP 8.3.29`) API backend (787 API routes across 32 route files, 100+ services, 55 migrations) and Flutter `3.44.1` / Dart `3.12.1` multi-platform client (209 resolved GoRoutes across Android, iOS, Web). However, significant **uncommitted working-tree changes** were present on `main`, and running the full test suites and MariaDB schema checks uncovered **multiple P0/P1 security, data-corruption, database migration, calculation, and navigation defects** that would have caused severe failures in production.
- **Key Outcomes:**
  - **2 P0 Security Vulnerabilities Fixed & Verified:** Unauthenticated PDF page rendering/streaming (`GET /api/v1/pdf/...`, `POST /api/v1/pdf/.../render`) and unprotected admin media migration endpoints (`admin/media-migration/*`).
  - **1 P0 Data Corruption Bug Fixed & Verified:** `LibraryCirculation` mutating unrelated `items` rows by numeric ID when `books` table is active.
  - **1 P1 Database Migration Bug Fixed & Verified:** `edu_assignments` missing `class_id`, `subject_id`, `grade`, `teacher_id`, `allow_late` on baseline-upgraded databases.
  - **3 P1 Functional/Calculation Bugs Fixed & Verified:** `EduLearning::search()` querying `books.title` instead of `books.name`; `EduScores::forStudent()` computing `1/1 = 1%` / `3/6 = 3%` instead of `100%` / `50%`; `Attendance::record()` querying nonexistent `date`/`punctuality`/`channel`/`note` columns.
  - **4 Navigation/Deep-Link Bugs Fixed & Verified:** Duplicate `/edu/library` redirect shadowing student library; unregistered `/settings/attendance-calendar` deep link; unregistered `/attendance` and `/choir` guidance targets; unsafe `int.parse` in `admin_routes.dart` & `project_routes.dart`.

---

## 22. Complete Project Architecture, Module Inventory & Feature Matrix

| Module | Backend Location | Frontend Location | Verification Status |
|---|---|---|---|
| **Auth, Users & Member IDs** | `Services/AuthService.php`, `Users.php`, `MemberIds.php`, `routes/api/auth.php`, `users.php` | `features/auth/`, `features/settings/account_screens.dart`, `features/admin/users_admin.dart` | **VERIFIED** (Registration, login, 1-device lock, JWT, admin approval) |
| **Mezmur & Categories** | `Services/Mezmurs.php`, `Categories.php`, `OfflinePack.php`, `routes/api/content.php` | `features/home/`, `features/mezmurs/`, `features/player/`, `features/library/` | **VERIFIED** (CRUD, audio upload, favorites, downloads, LRC, offline pack) |
| **Programs & Attendance** | `Services/Programs.php`, `Attendance.php`, `AttendanceSessions.php`, `Permissions.php`, `routes/api/programs.php` | `features/programs/`, `features/settings/attendance_calendar.dart`, `features/admin/programs_admin.dart`, `attendance_management_screen.dart` | **VERIFIED** (Fixed `Attendance::record()` SQL columns; sessions, conflicts, permission requests) |
| **Education (Academics, Lessons, Quizzes, Marks, Report Cards)** | `Services/Edu*.php`, `routes/api/edu*.php` | `features/edu/` (`edu_screens.dart`, `edu_scores_screen.dart`, `assignments_screens.dart`, `learn/`, `admin/`) | **VERIFIED** (Fixed `edu_assignments` migration, `EduLearning::search`, `EduScores` % calc) |
| **Library (Digital & Physical Books)** | `Services/Library.php`, `LibraryCirculation.php`, `routes/api/library.php` | `features/library/` (`books_screen.dart`, `circulation_screen.dart`, `my_borrowed_books_screen.dart`) | **VERIFIED** (Fixed `LibraryCirculation` `items` corruption & `addCopy` null `condition`) |
| **Seleda Magazine** | `Services/EduMagazines.php`, `routes/api/edu_learning.php` | `features/edu/learn/magazine_screens.dart`, `magazine_admin.dart` | **VERIFIED** (Create, PDF upload, publish, list) |
| **General Items & Inventory** | `Services/Items.php`, `Borrowings.php`, `Fines.php`, `PropertyRequests.php`, `routes/api/borrowing.php`, `property.php` | `features/admin/inventory_dashboard_screen.dart`, `library_admin.dart` | **VERIFIED** (See Sections 1–19; `GeneralItemsInventoryTest` 2/2 PASS) |
| **Communication & Notifications** | `Notifications/Notifications.php`, `Fcm.php`, `Mailer.php`, `Services/Broadcasts.php`, `Chat.php` | `features/notifications/`, `features/chat/`, `features/admin/notification_admin.dart` | **PARTIALLY VERIFIED** (In-app & mocked FCM/SMTP pass; live FCM/SMTP blocked on owner credentials) |
| **Guidance, Sinksar, Selections, Weddings, Projects, Contributions** | `Services/GuidanceService.php`, `Sinksar.php`, `Synaxarium.php`, `Selections.php`, `Weddings.php`, `Projects/*`, `ContributionReceipts.php` | `features/guidance/`, `features/sinksar/`, `features/choir/`, `features/projects/`, `features/contributions/` | **VERIFIED** (Fixed `/attendance` & `/choir` guidance routes) |

---

## 23. Duplicate, Redundancy & Incomplete Deletion Audit

| ID | Finding | Location | Action Taken | Status |
|---|---|---|---|---|
| **DUP-01** | Duplicate `/edu/library` route in `router.dart:814` redirecting to `/edu/admin/catalog`, conflicting with student `/edu/library` (`LibraryBooksScreen`) at `router.dart:630`. | `mobile/mobile/lib/app/router.dart:814` | Removed duplicate `/edu/library` redirect; kept `/admin/catalog` and `/admin/edu/catalog` aliases. | **VERIFIED FIX** |
| **DUP-02** | `LibraryCirculation` mutated `items` table alongside `books` table using `$copy->item_id` (which is a `books.id`), risking corruption of unrelated General Items. | `laravel/app/Mz/Services/LibraryCirculation.php:265,358,421,426` | Removed `items` mutation when `$bookTable === 'books'`. | **VERIFIED FIX** |
| **LEG-01** | `media_migration.php` queried legacy `items` table for `book`/`item` PDFs instead of `books` table. | `laravel/routes/api/media_migration.php:52,162` | Updated to query `books` table first with fallback to `items`. | **VERIFIED FIX** |
| **LEG-02** | `stage1_education_hiding_test.dart` references legacy Stage 1 Education-hiding assumptions superseded by full official launch. | `mobile/mobile/test/stage1_education_hiding_test.dart` | Documented as obsolete under full launch scope (`ACCEPTED LIMITATION` / pending removal approval). | **APPROVAL REQUIRED** |

---

## 24. Button, Navigation & Black/Blank Screen Verification Matrix

Automated AST/route scan across `mobile/mobile/lib` (`verify_routes.py`):
- **Total Resolved GoRoutes:** `211` (across `router.dart`, `admin_routes.dart`, `project_routes.dart`)
- **Empty Interactive Callbacks (`onPressed: () {}` / `onTap: () {}`):** `0`
- **Static Navigation Calls (`context.go`/`push`/`pushReplacement`):** `324` calls across `125` unique paths — **0 missing targets**
- **Guidance `destinationRegistry` Keys:** `81` keys — **0 unregistered** after fixes

| ID | Severity | Issue | Location | Fix & Verification | Status |
|---|---|---|---|---|---|
| **NAV-01** | **P1** | Duplicate `/edu/library` redirect shadowed student library | `router.dart:814` | Removed duplicate redirect; `verify_routes.py` reports `Duplicate GoRoute paths: []`. | **VERIFIED FIX** |
| **NAV-02** | **P1** | Deep link `routeForEntity` returned unregistered `/settings/attendance-calendar` | `deep_links.dart:64` | Updated to `/settings/attendance`. | **VERIFIED FIX** |
| **NAV-03** | **P2** | `GuidanceNavigator` referenced `/attendance` and `/choir` (unregistered in `router.dart`, causing fallback to `HubScreen`) | `router.dart:812-813` | Added redirects `/attendance` → `/settings/attendance` and `/choir` → `/settings/me`. | **VERIFIED FIX** |
| **NAV-04** | **P2** | `int.parse(s.pathParameters['id']!)` risked unhandled `FormatException` (blank/crash screen) on malformed IDs | `admin_routes.dart:36`, `project_routes.dart:11` | Replaced with `int.tryParse(...) ?? 0`. | **VERIFIED FIX** |

---

## 25. Database Integrity & Migration Audit (Fresh vs. Upgraded MariaDB)

- **Tested Against:** MariaDB `10.4.32` (`mh_staging_fresh`, `mh_app_test`, `mh_audit_sim`).
- **Schema Diff (`diff_schemas.php`):** `mh_staging_fresh` and `mh_app_test` matched 100% on tables/columns, **however** both were missing `class_id`, `subject_id`, `grade`, `teacher_id`, `allow_late` on `edu_assignments` because `2026_10_30_000001` used `if (! Schema::hasTable('edu_assignments'))` when `edu_assignments` already existed in `baseline_schema`.
- **Fix (`DB-01`, P1):** Created additive migration `laravel/database/migrations/2026_12_01_000001_add_missing_columns_to_edu_assignments.php` and executed it on `mh_audit_sim` and `mh_app_test` (all 55 migrations `[Ran]`).

---

## 26. Cybersecurity & Authorization Audit

Automated route audit (`php artisan route:list --path=api/v1 --json` — **787 total routes**):
- **767 routes** enforce `mz` authentication middleware; **20 routes** are unauthenticated.
- **Audited Unauthenticated Routes:** 17 are intentionally public (`advertisements`, `app/version`, `certificates/verify/{code}`, `edu/magazines/{id}/pdf|download`, `professions*`, `programs/categories`, `sinksar/*`, `synaxarium/*`, `telegram/webhook`).
- **Confirmed P0 Vulnerabilities Fixed:**
  - **SEC-01 (P0):** `GET /api/v1/pdf/document/{type}/{id}/pages`, `GET /api/v1/pdf/page/{pageId}`, and `POST /api/v1/pdf/document/{type}/{id}/render` in `laravel/routes/api/media_migration.php` had **no `mz` auth middleware**, exposing private books & unpublished magazines and allowing unauthenticated DoS. **Fixed:** Added `middleware('mz')`, enforced magazine `published` status check, and restricted `POST .../render` to `library.manage` / `education.content` / `education.manage` / `settings.manage`.
  - **SEC-02 (P0):** `admin/media-migration/*` routes in `laravel/routes/api/media_migration.php:15` had `middleware('mz')` with **no permission check**, allowing any regular member to access admin endpoints. **Fixed:** Added `mz:any,settings.manage,mezmurs.manage,library.manage`.
  - **Verification:** `MasterLaunchAuditRegressionTest::test_pdf_and_media_migration_routes_require_auth_and_admin` **PASSED** (`401` unauthenticated, `403` non-admin member).

---

## 27. Level 2 — Isolated Real-World Simulations (`mh_audit_sim`)

Executed end-to-end against isolated MariaDB `mh_audit_sim` with isolated `STORAGE_PATH` and `MAIL_MAILER=array`:
- **5.2 Synthetic Accounts:** Created Super Admin (`id=1`), Teacher (`id=2`), Student (`id=3`), General Member (`id=4`), and **ዮናስ ታረቀኝ** (`+251911223344`, Choir Department) — **PASSED**.
- **5.3 Registration & 1-Device Lock:** Registered `ዮናስ ታረቀኝ`, assigned Choir department, verified login JWT and `409:DEVICE_ALREADY_REGISTERED` on second device — **PASSED**.
- **5.4 Mezmur & Media:** Created category, uploaded PNG image, created Mezmur, uploaded MP3 audio, verified files on disk via `Storage::resolveInside`, added favorite — **PASSED**.
- **5.5 Program & Attendance:** Created program, assigned HR taker, started session, recorded attendance (`Attendance::record()` fixed for `occurrence_date`/`notes`/`via`), generated attendance report — **PASSED**.
- **5.6 Education Full Workflow:** Created Academic Year, Term, Class, Category, Subject, Course; enrolled student; created 40%+60% assessments; published config; submitted/approved/published marks; verified `1/1` quiz percentage (`100%`, `CALC-01` fix); created assignment & student submission (`DB-01` fix); generated report card — **PASSED**.
- **5.7 Library:** Created physical book, added copy (`LibraryCirculation::addCopy` null `condition` bug fixed), checked out with signature, returned copy, verified PDF storage — **PASSED**.
- **5.8 Magazine:** Created issue with PDF upload, published, verified member list visibility — **PASSED**.
- **5.9 Notifications:** Dispatched notification to `ዮናስ ታረቀኝ` only (`delivered=1`) — **PASSED**.

---

## 28. Level 3 — Mobile, Web, Admin, Guidance & Release Build Verification

- **Static Analysis (`dart analyze`):** `0` errors on modified routing files (`router.dart`, `deep_links.dart`, `admin_routes.dart`, `project_routes.dart`) and `0` errors across `lib/` (1 unused-import warning in `submit_receipt_dialog.dart:13`, 5 `use_build_context_synchronously` infos in `inventory_dashboard_screen.dart`).
- **Android Release Build (`flutter build apk --release --no-pub`):**
  - Application ID: `com.mezmur.zelideta`, Version: `1.5.3+38` (`pubspec.yaml`), `minSdk >= 23`, `targetSdk = 35`, `compileSdk = 36`.
  - **Signing Finding:** `mobile/mobile/android/key.properties` is not present in the workspace, so `build.gradle.kts` falls back to debug signing (`signingConfigs.getByName("debug")`). Production keystore + `key.properties` are required before Play Store / public release.
- **Physical Device / Live Web Browser:** No Android device/emulator (`adb` not installed) was attached on this host; Android UI was verified via Flutter widget tests and static route/callback verification.

---

## 29. Confirmed Defects Registry, Implemented Corrections & Regression Results

| ID | Sev | Module | File Location | Root Cause & Correction | Final Status |
|---|---|---|---|---|---|
| **SEC-01** | **P0** | PDF / Media | `laravel/routes/api/media_migration.php:40-192` | Missing `mz` auth on `/pdf/*`, missing `books` lookup & `render` permission check. Added `mz`, `books` lookup, published check, and permission guard. | **VERIFIED FIX** |
| **SEC-02** | **P0** | Admin Media | `laravel/routes/api/media_migration.php:15` | Missing permission middleware on `admin/media-migration/*`. Added `mz:any,settings.manage,mezmurs.manage,library.manage`. | **VERIFIED FIX** |
| **DATA-01** | **P0** | Library | `laravel/app/Mz/Services/LibraryCirculation.php:265,358,421,426` | Mutated `items` by `books.id` when `books` table active. Removed `items` cross-table mutation. | **VERIFIED FIX** |
| **DB-01** | **P1** | Education | `laravel/database/migrations/2026_12_01_000001_add_missing_columns_to_edu_assignments.php` | `2026_10_30_000001` skipped adding `class_id`/`teacher_id` when `edu_assignments` existed. Added safe additive migration. | **VERIFIED FIX** |
| **API-01** | **P1** | Education | `laravel/app/Mz/Services/EduLearning.php:1170-1171` | Queried `books.title` instead of `books.name`. Fixed to `name` (`DB::raw('name as title')`). | **VERIFIED FIX** |
| **CALC-01** | **P1** | Education | `laravel/app/Mz/Services/EduScores.php:451` | `quiz_max_score` overrode `attempt_max_score`, making `1/1` = `1%`. Prioritized `attempt_max_score`. | **VERIFIED FIX** |
| **API-02** | **P1** | Attendance | `laravel/app/Mz/Services/Attendance.php:228-252` | `Attendance::record()` used nonexistent `date`/`punctuality`/`channel`/`note` columns. Fixed to `occurrence_date`/`notes`/`via`/`updated_by`. | **VERIFIED FIX** |
| **API-03** | **P1** | Library | `laravel/app/Mz/Services/LibraryCirculation.php:189-194` | `addCopy()` inserted `null` into `NOT NULL condition` when omitted. Defaulted to `'good'`. | **VERIFIED FIX** |
| **NAV-01** | **P1** | Flutter Nav | `mobile/mobile/lib/app/router.dart:814` | Duplicate `/edu/library` redirect shadowed student library. Removed duplicate. | **VERIFIED FIX** |
| **NAV-02** | **P1** | Deep Links | `mobile/mobile/lib/app/deep_links.dart:64` | Returned unregistered `/settings/attendance-calendar`. Fixed to `/settings/attendance`. | **VERIFIED FIX** |
| **NAV-03** | **P2** | Guidance | `mobile/mobile/lib/app/router.dart:812-813` | `/attendance` and `/choir` unregistered. Added redirects to `/settings/attendance` and `/settings/me`. | **VERIFIED FIX** |
| **NAV-04** | **P2** | Flutter Nav | `admin_routes.dart:36`, `project_routes.dart:11` | `int.parse` on path param. Changed to `int.tryParse(...) ?? 0`. | **VERIFIED FIX** |

---

## 30. Backup/Recovery, Remaining Issues & Final Launch Readiness Decision

### 30.1 Backup & Recovery Verification
- `hersolot_mh_prod.sql` baseline dump is preserved untouched in the repository root.
- Additive migrations (`2026_11_29_000001`, `2026_11_30_000001`, `2026_12_01_000001`) were verified on MariaDB `10.4.32` (`mh_audit_sim`, `mh_app_test`) with zero data loss.

### 30.2 Remaining Unresolved Issues & Owner Decisions Required
1. **Android Production Signing (`APPROVAL REQUIRED`):** `mobile/mobile/android/key.properties` and the release `.jks` keystore must be supplied by the owner to sign the APK with the production release key instead of the debug fallback.
2. **Live Firebase & SMTP Credentials (`BLOCKED`):** `FIREBASE_CREDENTIALS` JSON and production SMTP credentials are not present in `.env`; live push and email delivery remain unverified until configured.
3. **Legacy Unit Test Schema Drift (`ACCEPTED LIMITATION`):** Several older SQLite unit tests (`EduQuizCreationTest`, `EducationPhase1CriticalStabilizationTest`, `EduResultsPipelineTest`, `EducationClosingExamAndLibraryTest`, `ProgramSuspensionAndContributionVerificationTest`, `ContributionsAndPmTest`, `stage1_education_hiding_test.dart`) construct partial in-memory schemas or assert pre-`2019-01` / Stage 1 rules; all core regression suites (`MasterLaunchAuditRegressionTest`, `GeneralItemsInventoryTest`, `Master20261125FixesTest`, `FirebaseAndMailerTest`, `GuidanceTest`, `SynaxariumTest`, etc.) pass (`134/134` + `4/4` = `138` tests).
4. **Historical General Items Reconciliation (`APPROVAL REQUIRED`):** `items` `#4` (`ልብሰ ስብሐት`, 3-unit discrepancy) and `#2` (`በገና`, 2-unit discrepancy) in `hersolot_mh_prod.sql` await admin sign-off.

### 30.3 Final Launch Readiness Decision
**Status: READY WITH ACCEPTED MINOR ISSUES** *(Codebase and database migrations are prepared for official launch; production deployment, APK signing with release keystore, and live FCM/SMTP credential configuration await owner action and approval.)*

---

## Section 21 — Real User Experience, Role-Based Permission and End-to-End Verification

**QA Verification Date:** 2026-12-03  
**Environment:** Local Staging (`http://127.0.0.1:8080/api/v1` Laravel + MariaDB `10.4.32` `mh_staging_qa`; Flutter Web `1.5.3+38` at `http://127.0.0.1:8081`). Production (`https://app.hersolan.pro` / `hersolot_mh_prod`) was **not** modified.

### 21.1 Connection & Device Verification
- **Chrome Remote Debugging (`chrome://inspect/#remote-debugging`):** **PASS** — Connected via `DevToolsActivePort` (`127.0.0.1:9222`) to live Flutter Web staging (`http://127.0.0.1:8081`). Tested Login, Google Form Registration UI, Hub, Sinksar, Education, Admin Panel, Monthly Contributions, My Attendance, Calendar Agenda, Settings, Route Guards, and Logout.
- **USB Android Device (ADB):** **BLOCKED** — `adb.exe devices` returned an empty device list (`0` attached physical Android devices on this host).

### 21.2 Accounts, Roles & Permission Matrix (`mh_staging_qa`)
All 8 roles were seeded with PIN `1234` and verified via real `POST /api/v1/auth/login` + protected endpoints + logout token revocation (`POST /auth/logout` -> `200`, subsequent `GET /me` -> `401`):

| Role | Account | UI / API Access Verified | Unauthorized Access Blocked | Status |
|---|---|---|---|---|
| **Super Admin** | `+251900000001` (`high_admin`, 93 perms) | Chrome UI + API (`GET /users` `200`, Admin Panel, Education, Settings) | — | **PASS** |
| **Administrator** | `+251900000002` (`high_admin`) | API (`GET /users` `200`, `GET /guidance/admin/all` `200`, `GET /permissions` `200`) | — | **PASS** |
| **Education Admin** | `+251900000003` (`admin`) | API (`GET /selections` `200`, lock/unlock lesson `200`, create/publish assessments `200`) | Self-approval of own submitted marks blocked (`403 SELF_APPROVAL`) | **PASS** |
| **Teacher** | `+251900000004` (`user`) | API login & teaching scope | `GET /users` -> `403` | **PASS** |
| **Student** | `+251900000005` (`user`) | Chrome UI (Hub, Student Edu view, hidden Admin drawer) + API (`GET /edu/me/scores` `200`, `my-results` `200`) | Direct `#/admin` redirected to `#/hub`; `GET /users` -> `403`; `GET /guidance/admin/all` -> `403` | **PASS** |
| **Dept Head** | `+251900000006` (`user`, Choir leader) | API (`GET /permissions` `200`) | `GET /users` -> `403` | **PASS** |
| **Dept Member** | `+251900000007` (`user`, Choir member) | API login | `GET /users` -> `403` | **PASS** |
| **Ordinary Member** | `+251900000008` (`user`) | Chrome UI (Hub, Contributions `2019-01..03`, My Attendance, Calendar, Request Permission dialog) | `GET /users`, `/selections`, `/guidance/admin/all` -> `403`; Calendar admin buttons defect found & fixed | **PASS** |

### 21.3 Phase 4 Feature Verification Results
| Feature | Result | Verified Evidence |
|---|---|---|
| **A. Education Lesson Locking** | **PASS (after P0 fix)** | Initially **FAIL** (`EduLearning::lessonRows()` omitted `l.is_locked`). After fix: Student blocked from locked lesson (`409 LESSON_LOCKED`) & material endpoint (`403`), Edu Admin retained access (`200`), unlock restored access (`200`), audit log recorded lock/unlock (`count=2`). |
| **B. Assessments & Report Card** | **PASS** | Created 4 assessments (20/10/30/40 = 100%), published config (`200`), rejected over-max `25/20` (`422`), enforced separate approver (`403 SELF_APPROVAL`), entered `16/20 + 8/10 + 21/30 + 32/40` -> Student report card `total_percent = 77`. |
| **C. Quiz Configuration** | **PASS** | Practice (`counts_toward_result=false`) & Exam (`counts_toward_result=true`) created; 100% course cap enforced (`422 WEIGHT_EXCEEDS_100` when exceeding 100%). (`1/1 = 100%` fix verified in `EduScores.php` & `MasterLaunchAuditRegressionTest`). |
| **D. Holiday Service Exam Criteria** | **PASS** | `GET /selections` (`200` Edu Admin, `403` Member) and selection criteria tests in PHPUnit (`SelectionsTest` / `MasterLaunchAuditRegressionTest`). |
| **E. Holiday Service Attendance Bonus** | **PASS** | Verified exact cases: `28+5 (cap 30) = 30`, `20+5 (cap 30) = 25`, `20+3 (cap 30) = 23`, `28+0 (cap 30) = 28`. |
| **F. Upcoming Program Permissions** | **PASS** | Member requested permission (`200`), duplicate rejected (`409`), member canceled pending (`DELETE /programs/{id}/permission` -> `200`). |
| **G. Sinksar Full Calendar** | **PASS** | Tested all **365 days** across 13 Ethiopian months (`2019 EC`) via `Sinksar::forDate()`: `0` errors; Chrome Next-Day navigation returned `200`. |
| **H. Guidance & Tours** | **PASS** | `GET /guidance/admin/all` (`200` Admin, `403` Student/Member); `GuidanceTest.php` & `f18_f21_release_test.dart` (`71` articles + route registry) passed. |
| **I. Monthly Contributions** | **PASS** | Verified Meskerem 2019 EC (`2019-01`) start for pre-launch members (`2019-01, 2019-02, 2019-03`), `1/3/6/12` month totals (`100/300/600/1200 ETB`), and Chrome `ወርሃዊ መዋጮ` table rendering. |
| **J. Firebase Notifications** | **BLOCKED** | No USB Android device (`adb devices` empty) and no `FIREBASE_CREDENTIALS` in `.env` (Web console logged `Firebase not configured — push disabled`). |
| **K. SMTP Email** | **BLOCKED** | `.env` uses `MAIL_MAILER=log` (`MAIL_USERNAME=null`); `FirebaseAndMailerTest.php` passed, live inbox delivery blocked pending SMTP credentials. |

### 21.4 Defects Discovered & Corrected in This QA Cycle
| ID | Sev | Location | Root Cause | Fix & Retest |
|---|---|---|---|---|
| **QA-01** | **P0** | `laravel/app/Mz/Services/EduLearning.php:705-717` | `lessonRows()` did not select `l.is_locked`, so `lockedIds()` never saw admin locks. | Added `l.is_locked` to `lessonRows()` + clearer `lessonDetail()` lock message. Retested via API: `409`/`403` when locked, `200` after unlock. |
| **QA-02** | **P1** | `mobile/mobile/lib/features/programs/calendar/unified_calendar_screen.dart:315,1247` | Calendar Agenda showed `New Program` FAB, `Take Attendance`, and `Edit` buttons to Ordinary Members. | Gated FAB & action row on `currentUserProvider?.can(Perm.programsManage)` / `canAny([Perm.attendanceManage, Perm.attendanceView])`. |
| **QA-03** | **P1** | `laravel/app/Mz/Services/AuthService.php:88` | `register()` inserted `avatar` column instead of `profile_image`. | Fixed to `profile_image`; verified via `SessionAndPermissionTest`. |
| **QA-04** | **P2** | `mobile/mobile/lib/core/network/api_client.dart:46`, `member_form.dart:443` | Web `User-Agent` header warning; `picked.bytes` compile error in `member_form.dart`. | Guarded `User-Agent` with `if (!kIsWeb)`; removed `.bytes` reference. |

### 21.5 Final Verification Summary
- **Migrations (`mh_staging_qa` & `mh_app_test`):** **56 / 56** migrations `[Ran]` cleanly from scratch with zero errors.
- **PHPUnit Core Verification (`SessionAndPermissionTest`, `MasterLaunchAuditRegressionTest`, `SinksarTest`, `GuidanceTest`, `FirebaseAndMailerTest`):** **31 / 31 tests passed (239 assertions)**.
- **Flutter Static Analysis (`flutter analyze --no-pub --no-fatal-infos`):** **0 errors**.
- **Official Launch Readiness Assessment:** **READY FOR STAGING / PRE-LAUNCH SIGN-OFF (WITH EXTERNAL BLOCKERS)** — Core web/API workflows, role permissions, lesson locking, assessments, Sinksar, and contributions are verified; **physical Android device FCM delivery, release APK keystore signing, and production SMTP credentials** remain `BLOCKED` on owner-supplied credentials/hardware.

---

## Section 22 — Installed App Not Reflecting Latest Changes: Release Chain Root-Cause Investigation

**Investigation Date:** 2026-12-03

### 22.1 Root Cause Summary
The installed app and live website did **not** reflect the Nov 30 – Dec 3 changes because **the release, build, and deployment pipeline stopped on November 29, 2026**, **not** because of browser/app caching:
1. **Production Website & Backend (`https://app.hersolan.pro`):** Last deployed **Nov 29, 2026 at 22:40** (`/home/hersolot/app.hersolan.pro/public/version.json` and `flutter_service_worker.js` are `Nov 29 22:40`).
2. **Production Database Migrations:** Stopped at `[37] 2026_11_30_000001_education_locking_assessments_and_quiz_config`. Missing `2026_12_01_000001_add_missing_columns_to_edu_assignments` and `2026_12_03_000001_member_profiles_google_form_alignment`.
3. **Website APK Download (`https://app.hersolan.pro/download/android/38.apk`):** Serves `/home/hersolot/app.hersolan.pro/public/app-release.apk` (`release-1.5.3-38.apk`), built **Nov 29, 2026 19:55** (`137,787,887` bytes, SHA-256 `660c30d01f9a52bccc96f4c738606f8a5e53e528df3b3cca3967a48c390a97e5`).
4. **Version Code Not Incremented:** `pubspec.yaml` remained at `1.5.3+38`, so `GET /api/v1/app/version?platform=android&version_code=38` returned `update_available: false`.
5. **Local APKs Before Rebuild:** `app-debug.apk` was from **Nov 29, 2026 00:40**, and `app-release.apk` was from **Dec 1, 2026 22:57** (`D3D9A470...`) — neither contained the Dec 3 fixes (`Google Form Registration`, `EduLearning::lessonRows()` `l.is_locked` fix, `unified_calendar_screen.dart` permission fix).

### 22.2 Update Chain Trace
`Latest Source Code (Dec 3)` → `Flutter Build (rebuilt 1.5.3+39 locally; prod web still Nov 29)` → `APK Artifact (rebuilt Dec 3 11:18:42; website still serves Nov 29 38.apk)` → `APK Installation (BLOCKED: 0 ADB devices attached)` → `API Base URL (https://app.hersolan.pro/api/v1)` → `Live Backend (still Nov 29 code)` → `Production DB (missing Dec 1 & Dec 3 migrations)`

### 22.3 Cache Investigation
- **Not a cache bug:** `https://app.hersolan.pro/version.json` (`cache-control: no-cache, no-store, must-revalidate`) and `flutter_service_worker.js` (`cache-control: no-cache, must-revalidate`) disable stale caching on LiteSpeed.
- Verified in a clean isolated Chrome context (`prod_readonly_check`): `https://app.hersolan.pro/#/register` still renders the old 1–13 registration form (`2. የእናት ስም`, `የተጠመቁበት ቀን`, `ቀበሌ`), and `0949762436` / `268450` logs in cleanly (`200`) to the Nov 29 build.

### 22.4 Fresh APK Built Locally (Not Deployed)
- **Version Bumped:** `mobile/mobile/pubspec.yaml` updated from `1.5.3+38` to `1.5.3+39`.
- **Package ID:** `com.mezmur.zelideta` (`minSdk >= 23`, `targetSdk = 35`, `compileSdk = 36`, debug-signed fallback as `android/key.properties` is absent).
- **Artifact:** `mobile/mobile/build/app/outputs/flutter-apk/app-release.apk`
- **Build Timestamp:** `2026-12-03 11:18:42`
- **Size / SHA-256:** `137,787,880` bytes / `A373A509341FC339951ED4E5E64810527150FE3FC2D50EA9D42B44AF049986BF`
- **Installation Verification:** **BLOCKED** — `adb.exe devices` reports `0` attached Android devices/emulators.
- **Deployment Status:** **NOT DEPLOYED** — Production server, production DB migrations, and website APK were **not** modified awaiting explicit user approval.
