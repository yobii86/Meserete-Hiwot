# 12 — Technical Reference and Configuration

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Document Purpose:** Quick technical reference for technology versions, dependencies, configuration files, environment variable names, services, route files, migrations, native components, console commands, jobs, and exports. *(No secret values are included.)*

---

## 1. Technology Versions & Dependencies

- **Backend:** PHP `^8.2` (`8.3.29` verified), Laravel `^12.0`, `dompdf/dompdf: ^3.1`, `laravel/tinker: ^2.10.1`, `phpunit/phpunit: ^11.5.50` (`laravel/composer.json`).
- **Frontend:** Flutter `3.44.1`, Dart `^3.12.1` (`3.12.1` verified), `flutter_riverpod: ^3.4.3`, `go_router: ^18.0.1`, `dio: ^5.11.1`, `flutter_secure_storage: ^11.2.0`, `sqflite: ^2.4.4`, `sqflite_common_ffi_web: ^1.2.0`, `just_audio: ^0.10.6`, `just_audio_background: ^0.0.1-beta.17`, `audio_session: ^0.2.4`, `firebase_core: ^4.15.0`, `firebase_messaging: ^16.7.0`, `flutter_local_notifications: ^22.3.1`, `local_auth: ^2.3.0`, `mobile_scanner: ^7.4.2`, `qr_flutter: ^4.1.0`, `pdfrx: 2.4.8`, `pointycastle: ^4.0.0`, `signature: ^6.4.0`, `youtube_player_iframe: 5.2.2`, `video_player: 2.11.1` (`mobile/mobile/pubspec.yaml`).

---

## 2. Important Configuration Files & Environment Variables

### 2.1 Config Files
- `laravel/config/mz.php` — Core app, JWT, system console, Firebase, storage limits, encryption, SMTP, Telegram, Android SHA-256, jobs toggle.
- `laravel/config/edu.php` — Education feature flags (`cache_dashboard`, `strict_curriculum_gate`, `unified_quiz_builder`).
- `laravel/bootstrap/app.php` — Middleware aliases (`mz`, `mz.throttle`, `mz.module`), `/api/v1` prefix, exception envelope.
- `laravel/phpunit.xml` — Test suites (`Unit`, `Feature`, `Integration`), SQLite `:memory:` default for Unit.
- `mobile/mobile/lib/core/config/app_config.dart` — Build-time `--dart-define=API_BASE_URL`, timeouts (`15s` connect, `30s` receive), `pageSize = 20`.

### 2.2 Environment Variables (Names & Purpose Only)
| Variable | Purpose |
|---|---|
| `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_TIMEZONE` | Environment mode, debug flag, Laravel cipher key, timezone (`Africa/Addis_Ababa`) |
| `PUBLIC_BASE_URL`, `CORS_ORIGINS`, `TRUST_PROXY` | Public URL for share/deep links, CORS whitelist, proxy trust |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database driver and connection settings |
| `JWT_SECRET`, `JWT_REFRESH_SECRET`, `JWT_ACCESS_TTL`, `JWT_REFRESH_TTL_DAYS`, `JWT_ISSUER`, `JWT_AUDIENCE` | JWT signing & lifetimes (`15m` access, `0` non-expiring refresh) |
| `DATA_ENCRYPTION`, `DATA_ENCRYPTION_KEY`, `DATA_ENCRYPTION_OLD_KEYS` | `MZ-Seal` AES-256-GCM at-rest encryption & key rotation |
| `SYSTEM_ENCRYPTION_KEY`, `SYSTEM_ACCESS_TTL`, `SYSTEM_REFRESH_TTL_HOURS`, `SYSTEM_ALLOWED_IPS` | Hidden system console security & IP allowlist |
| `STORAGE_PATH`, `MAX_IMAGE_MB`, `MAX_AUDIO_MB`, `MAX_DOCUMENT_MB`, `MAX_BOOK_MB`, `MAX_APK_MB` | Local storage root and upload size ceilings |
| `FIREBASE_PROJECT_ID`, `FIREBASE_CLIENT_EMAIL`, `FIREBASE_PRIVATE_KEY` | FCM push credentials |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`, `SMTP_FROM` | Outbound email settings |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET`, `TELEGRAM_API_BASE` | Telegram bot integration |
| `JOBS_ENABLED`, `CACHE_EDU_DASHBOARD`, `EDU_STRICT_CURRICULUM_GATE`, `USE_UNIFIED_QUIZ_BUILDER` | Background runner & Education runtime flags |

---

## 3. Laravel Route Files (`37` API Files + Web) & Domain Services (`139` Files)

- **API Route Files (`laravel/routes/api/`):** `admins.php`, `admin_notifications.php`, `app.php`, `auth.php`, `borrowing.php`, `chat.php`, `content.php`, `diagnostics.php`, `edu.php`, `edu_academics.php`, `edu_announcements.php`, `edu_assignments.php`, `edu_learning.php`, `guidance.php`, `import.php`, `library.php`, `me.php`, `media_migration.php`, `member_groups.php`, `member_ids.php`, `org.php`, `personal.php`, `professions.php`, `programs.php`, `projects.php`, `promotions.php`, `property.php`, `releases.php`, `selections.php`, `sinksar.php`, `supervision.php`, `synaxarium.php`, `system.php`, `telegram.php`, `testing.php`, `users.php`, `weddings.php`.
- **Web Routes:** `laravel/routes/web/public.php` (`14` routes).
- **Domain Packages (`laravel/app/Mz/`):**
  - `Auth/` (7), `Crypto/` (3), `Db/` (5), `Http/` (6), `Jobs/` (3), `Notifications/` (5), `Projects/` (14), `Services/` (72), `Support/` (19).

---

## 4. Flutter Feature Directories & Native Components

- **Flutter Features (`mobile/mobile/lib/features/`):** `admin`, `auth`, `chat`, `choir`, `contributions`, `edu` (incl. `admin/`, `announcements/`, `assignments/`, `learn/`), `guidance`, `home`, `hub`, `library`, `members`, `mezmurs`, `notifications`, `pages`, `player`, `programs`, `projects`, `settings`, `sinksar`, `support`, `update`.
- **Android Native Kotlin (`mobile/mobile/android/app/src/main/kotlin/com/mezmur/zelideta/`):**
  - `MainActivity.kt`
  - `alarm/AlarmReceiver.kt`, `alarm/AlarmScheduler.kt`, `alarm/AlarmService.kt`
  - `EthiopianCalendarHelper.kt`, `SinksarCompactWidgetProvider.kt`, `SinksarExpandedWidgetProvider.kt`, `SinksarWidgetData.kt`, `SinksarWidgetManager.kt`
- **iOS Native (`mobile/mobile/ios/`):** `Runner/Info.plist`, `Podfile`.

---

## 5. Console Commands, Background Jobs & Exports

- **Console Commands (`laravel/app/Console/Commands/`):** `ImportEduCurriculum.php`, `ImportSynaxarium.php`, `RefreshSinksar.php`, plus `mz:jobs` / `mz:encrypt-data` registered in `routes/console.php`.
- **Scheduled Jobs (`App\Mz\Jobs\Jobs::all()`):** `attendance:auto-close` (60s), `notifications:dispatch` (60s), `scheduled:dispatch` (60s), `telegram:updates` (60s), `programs:reminders` (300s), `borrowings:reminders` (1800s), `sinksar:refresh` (`00:05`), `fines:recalculate` (`00:30`), `choir:eligibility` (`02:15`), `cleanup` (`03:00`), `telegram:webhook` (86400s).
- **Report Exports (`ReportExport::KINDS` — 16 kinds, `PDF`/`XLSX`/`CSV`):** `users`, `mezmurs`, `attendance`, `borrowings`, `notifications`, `admin-activity`, `audit-logs`, `activity-logs`, `contributions`, `selection`, `projects`, `education`, `programs`, `education-marks`, `mezmur-selection`, `education-exam` *(plus permission mappings for `education-scores`, `education-activity`, `library-inventory`, `library-loans`, `library-overdue`)*.
