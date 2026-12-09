# 08 — Developer Guide

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Document Purpose:** Practical guide for developers setting up, extending, debugging, testing, and building the backend and Flutter client. *(No real credentials, keys, or secrets are included.)*

---

## 1. Development Environment & Verified Versions

- **PHP:** `^8.2` (verified `PHP 8.3.29` CLI) with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `gd`/`imagick`, `zip`.
- **Laravel:** `^12.0` (`laravel/composer.json`), `dompdf/dompdf: ^3.1`, `phpunit/phpunit: ^11.5.50`.
- **Flutter & Dart:** Verified `Flutter 3.44.1` (`stable`), `Dart 3.12.1` (`mobile/mobile/pubspec.yaml` SDK `^3.12.1`).
- **Database:** MySQL 8.0 / MariaDB (production/integration), SQLite (default Laravel Unit tests via `:memory:`).
- **Android Toolchain:** `compileSdk 36`, `minSdk 23`, `targetSdk 35`, Java 17.
- **Optional Media Tool:** `ffmpeg` on server PATH for audio conversions in `MediaMigration`.

---

## 2. Project Directory Structure

```text
MH-app-1.5.3/
├── laravel/
│   ├── app/Console/Commands/  # ImportEduCurriculum, ImportSynaxarium, RefreshSinksar
│   ├── app/Mz/                # Static domain services (139 files)
│   ├── bootstrap/app.php      # Middleware aliases, /api/v1 prefix, global exception envelope
│   ├── config/                # mz.php, edu.php, database.php, etc.
│   ├── database/baseline/     # schema.sql (76 tables) + reference_data.sql
│   ├── database/migrations/   # 51 migrations
│   ├── routes/api/            # 37 API route files
│   └── tests/                 # Unit (41), Integration (13), Feature (2)
├── mobile/mobile/
│   ├── lib/app/               # app.dart, router.dart, shell.dart, chrome.dart, deep_links.dart
│   ├── lib/core/              # config, l10n (2,715 keys), network, storage (LocalDb v6), theme
│   ├── lib/features/          # 21 feature directories (admin, auth, edu, library, mezmurs, etc.)
│   ├── lib/models/            # Typed JSON models
│   ├── lib/repositories/      # API repositories + providers
│   ├── lib/services/          # AudioPlayer, BookVault, DownloadManager, OfflinePack, SyncService
│   ├── android/               # Kotlin MainActivity, alarm/*, Sinksar AppWidgets
│   ├── ios/                   # Runner Info.plist & Podfile
│   └── test/                  # 51 Dart test files (50 active + 1 empty placeholder)
└── project-docs/              # Documentation & deliverables
```

---

## 3. Installation & Configuration

### 3.1 Backend (`laravel/`)
```bash
cd laravel
composer install
cp .env.example .env
php artisan key:generate
```
Configure local `.env` variables (DB connection, `JWT_SECRET`, `JWT_REFRESH_SECRET`, `DATA_ENCRYPTION_KEY`) and run `php artisan migrate`. Start locally with `php artisan serve`.

### 3.2 Flutter (`mobile/mobile/`)
```bash
cd mobile/mobile
flutter pub get
flutter gen-l10n
flutter run --dart-define=API_BASE_URL=http://localhost:8000/api/v1
```
For physical Android USB testing against localhost: `adb reverse tcp:8000 tcp:8000`.

---

## 4. Architecture & Coding Conventions

- **Laravel Services & Validation:**
  - Business logic lives in `App\Mz\Services\*` (static methods using `DB::table` / `MzBuilder`).
  - Validate payloads with `Ctx::body(Z::object([...]))` and `V::*` helpers (`laravel/app/Mz/Support/Z.php`, `V.php`).
  - Return `Http::ok()`, `Http::created()`, or `Http::page()`; throw `ApiError` for domain errors.
- **RBAC Synchronization:** Keep `laravel/app/Mz/Auth/Catalog.php` (`78` keys) synchronized with `Perm` in `mobile/mobile/lib/models/admin.dart`.
- **Migrations:** Write additive migrations only; preserve historical tables (`edu_question_banks`, `edu_quiz_draws`, `edu_attendance`).
- **Flutter State, Routing & Offline:**
  - Use Riverpod 3 providers (`lib/core/providers.dart`, `lib/repositories/providers.dart`).
  - Add user routes in `lib/app/router.dart` and admin routes in `lib/features/admin/admin_routes.dart`.
  - Add offline mutation ops to `SyncOp` (`sync_service.dart`) and `Sync.php` with UUID `op_id` idempotency.
- **Localization:** Add every new UI string to both `lib/l10n/app_en.arb` and `lib/l10n/app_am.arb` (`2,715` keys each).

---

## 5. Testing, Debugging & Build Commands

- **Laravel Unit Tests (use `512M` memory limit for PDF HTML parsing):**
  ```bash
  cd laravel
  php -d memory_limit=512M vendor/bin/phpunit --testsuite Unit --no-coverage
  ```
- **Laravel Integration Tests (requires MySQL `mh_app_test`):**
  ```bash
  cd laravel
  php vendor/bin/phpunit --testsuite Integration
  ```
- **Flutter Tests & Static Analysis:**
  ```bash
  cd mobile/mobile
  flutter test --no-pub
  flutter analyze --no-pub
  ```
- **Production Builds:**
  ```bash
  cd mobile/mobile
  flutter build apk --release --dart-define=API_BASE_URL=https://<domain>/api/v1
  flutter build web --release --dart-define=API_BASE_URL=https://<domain>/api/v1
  ```
- **Troubleshooting Tips:**
  - *PHPUnit OOM at 128M:* Pass `-d memory_limit=512M` (`Dompdf` HTML5 scanner peaks around ~150 MB).
  - *Flutter Web SQLite failure:* Verify `sqflite_sw.js` and `sqlite3.wasm` are in `web/` / public root and CSP allows `'wasm-unsafe-eval'`.
  - *Web file upload error:* Ensure `typed_picker.dart` registers bytes via `file_upload_helper.dart` for `MultipartFile.fromBytes`.
