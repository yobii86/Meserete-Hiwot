# 10 — Deployment and Operations

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Document Purpose:** Document hosting topology, server requirements, environment configuration, Android/iOS/Web build steps, database migrations, background jobs, monitoring, backups, and rollback procedures without exposing credentials.

---

## 1. Deployment Architecture

```mermaid
flowchart TB
    Users["Android APK / Web PWA / iOS Clients"] --> HTTPS["HTTPS + Imunify360 Edge"]
    HTTPS --> PublicRoot["cPanel Document Root (public/)\nindex.php + Flutter Web + sqflite_sw.js + sqlite3.wasm"]
    PublicRoot --> LaravelApp["Laravel 12 Application\n(PHP 8.2+ / 8.3.29)"]
    LaravelApp --> MySQL["MySQL / MariaDB (utf8mb4)\n165 Unique Tables"]
    LaravelApp --> Storage["STORAGE_PATH (storage/mz)\nSymlinked public/files"]
    LaravelApp --> Jobs["Jobs::tick() + Optional Cron (mz:jobs)"]
    Jobs --> FCM["Firebase Cloud Messaging"]
    Jobs --> SMTP["SMTP Mailer"]
    Jobs --> TG["Telegram Bot API"]
```

---

## 2. Server Requirements & Environment Configuration

- **Server:** Linux/cPanel PHP 8.2+ hosting (`PHP 8.3.29` verified locally), MySQL 8.0 / MariaDB (`utf8mb4_unicode_ci`), HTTPS TLS, optional `ffmpeg` binary for audio conversion.
- **Document Root Isolation:** Web server document root must point strictly to `laravel/public/` (never the repo root) so `.env` and `storage/` remain private.
- **Flutter Web Assets in `public/`:** Copy `sqflite_sw.js` and `sqlite3.wasm` to `public/` for IndexedDB SQLite support.
- **Environment Configuration (`laravel/.env`):** Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_TIMEZONE=Africa/Addis_Ababa`, `PUBLIC_BASE_URL`, `DB_*`, `JWT_SECRET`, `JWT_REFRESH_SECRET`, `JWT_REFRESH_TTL_DAYS=0`, `DATA_ENCRYPTION=true`, `DATA_ENCRYPTION_KEY`, `STORAGE_PATH`, and optional `FIREBASE_*`, `SMTP_*`, `TELEGRAM_*`, `CACHE_EDU_DASHBOARD`, `EDU_STRICT_CURRICULUM_GATE`. *(See [12_TECHNICAL_REFERENCE.md](12_TECHNICAL_REFERENCE.md) for the complete variable list.)*

---

## 3. Build & Release Procedures

### 3.1 Android APK Build & Portal Release
1. Configure `mobile/mobile/android/key.properties` (keystore path/aliases — never commit) and `android/app/google-services.json` (if FCM enabled).
2. Build signed release APK (`compileSdk 36`, `minSdk 23`, `targetSdk 35`):
   ```bash
   cd mobile/mobile
   flutter build apk --release --dart-define=API_BASE_URL=https://<domain>/api/v1
   ```
3. Upload APK in Admin → **App Releases** (`/admin/releases`) with `version_name`, `version_code`, `min_supported_code`, and `is_mandatory` flag. Clients check `/api/v1/app/version` and download via `/download/android/{code}.apk`.

### 3.2 iOS Build Requirements
- Requires macOS + Xcode + CocoaPods (`mobile/mobile/ios/Podfile`, iOS 13.0+ target, `Runner/Info.plist` configured with audio/fetch/remote-notification background modes and Camera/Photos/Mic/FaceID descriptions).
- **Status:** Configured in repository, **not built or verified** in this Windows workspace.

### 3.3 Flutter Web Build
```bash
cd mobile/mobile
flutter build web --release --dart-define=API_BASE_URL=https://<domain>/api/v1
```

---

## 4. Database Migrations, File Storage & Scheduled Jobs

1. **Backup Before Migration:** Take a full `mysqldump` snapshot and back up `APP_KEY` and `DATA_ENCRYPTION_KEY` off-server.
2. **Apply Migrations:**
   ```bash
   cd laravel
   php artisan migrate --force
   ```
3. **Storage Permissions & Symlink:** Ensure `STORAGE_PATH` (`storage/mz/public`) is writable and `public/files` points to `storage/mz/public`.
4. **Scheduled Jobs (`App\Mz\Jobs\Jobs`):**
   - Terminating HTTP hook `Jobs::tick()` runs due jobs every 60s on traffic (`JOBS_ENABLED=true`).
   - **Production Recommendation:** Configure a 1-minute server cron calling `php artisan mz:jobs` so reminders, `attendance:auto-close`, `sinksar:refresh`, `fines:recalculate`, and `choir:eligibility` run reliably during zero-traffic periods.

---

## 5. Logging, Monitoring, Troubleshooting & Rollback

- **Health Check:** `GET /health` returns HTTP 200 `{"status":"ok"}`.
- **Logs & Diagnostics:** Laravel logs to `laravel/storage/logs/laravel.log`; client error reports populate `diagnostic_reports` (`/admin/diagnostics`).
- **Troubleshooting:**
  - *500 on encrypted notifications/profiles:* Verify `APP_KEY` / `DATA_ENCRYPTION_KEY` matches the key used to seal rows (`Seal::open()` logs mismatches).
  - *WAF 403 on mobile:* Confirm `ImunifySolver` is active in `ApiClient`.
  - *PHP CLI memory error during exports/tests:* Increase PHP `memory_limit` to `512M`.
- **Rollback Procedures:**
  - **Runtime Feature Flags (`config/edu.php`):** Toggle `CACHE_EDU_DASHBOARD=false` or `EDU_STRICT_CURRICULUM_GATE=false` via `.env`.
  - **APK Rollback:** Unpublish faulty version or publish a patched build with higher `version_code` in `/admin/releases`.
  - **Database Rollback:** Restore pre-migration `mysqldump` backup rather than running destructive `down()` table drops.
