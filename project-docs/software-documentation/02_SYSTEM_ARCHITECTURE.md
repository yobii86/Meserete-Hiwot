# 02 — System Architecture

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Document Purpose:** Provide a complete architectural blueprint of the Flutter client, Laravel backend, MySQL database, offline sync, background jobs, notifications, native Android/iOS integrations, and deployment topology.

---

## 1. Overall System Architecture

```mermaid
flowchart TB
    subgraph Clients["Client Layer (Flutter 3.44.1 / Dart 3.12.1)"]
        Android["Android Native APK\n(Kotlin Alarms + Sinksar AppWidgets)"]
        Web["Flutter Web PWA\n(CanvasKit + sqflite_common_ffi_web)"]
        iOS["iOS Project\n(Configured Info.plist / Podfile)"]
        SQLite["Local SQLite v6\n(7 tables: mezmurs, sync_queue, directory, cache)"]
        Keystore["FlutterSecureStorage\n(JWT, Refresh Token, AES-256-GCM Queue Key)"]
    end

    subgraph Network["Transport & Edge"]
        WAF["HTTPS + Imunify360 WebShield\n(Handled by client ImunifySolver)"]
    end

    subgraph Backend["Backend Layer (Laravel 12 / PHP 8.3.29)"]
        Routes["37 API Route Files (753 API routes)\n+ Web Public Routes (14 routes)"]
        MW["Middleware Pipeline\n(Throttle -> mz Auth -> mz:perm -> mz.module -> SecurityHeaders)"]
        Domain["app/Mz/ Static Domain Services\n(Auth, Crypto, Db, Http, Jobs, Notifications, Projects, Services, Support)"]
        Jobs["Terminating Job Runner\n(Jobs::tick + MySQL Named Locks)"]
    end

    subgraph Persistence["Database & File Storage"]
        MySQL["MySQL / MariaDB\n(165 Unique Tables, 51 Migrations)"]
        Disk["STORAGE_PATH (storage/mz)\n(Audio, Covers, Books, Receipts, Signatures, APKs)"]
    end

    subgraph External["External Services"]
        FCM["Firebase Cloud Messaging"]
        SMTP["SMTP Email"]
        TG["Telegram Bot API"]
        YT["YouTube Iframe"]
    end

    Android --> WAF
    Web --> WAF
    iOS --> WAF
    Clients <--> SQLite
    Clients <--> Keystore
    WAF --> Routes --> MW --> Domain
    Domain <--> MySQL
    Domain <--> Disk
    Domain --> Jobs
    Jobs --> FCM
    Jobs --> SMTP
    Jobs --> TG
    Clients --> YT
```

---

## 2. Flutter-to-Laravel Communication & Client Architecture

### 2.1 Flutter Application Structure (`mobile/mobile/lib/`)
- **`app/`:** `app.dart` (`MezmurApp` theme, l10n, textScaler `0.9–1.4`, `AppServicesHost`, `AppLockGate`), `router.dart` (`GoRouter` with `StatefulShellRoute.indexedStack`), `shell.dart` (`AppShell`, dynamic `NavLayout` for Mezmur vs Education, `AppNavigationDrawer`, `ModuleBackgroundWrapper`), `chrome.dart`, `deep_links.dart`, `notification_gate.dart`.
- **`core/`:** `config/app_config.dart`, `network/api_client.dart` (Dio + refresh interceptor + `ImunifySolver` + `file_upload_helper.dart`), `storage/local_db.dart`, `storage/secure_store.dart`, `providers.dart`, `theme/`, `l10n/`.
- **`features/`:** 16 feature modules (`admin`, `auth`, `chat`, `choir`, `edu`, `guidance`, `home`, `hub`, `library`, `members`, `mezmurs`, `notifications`, `pages`, `player`, `programs`, `projects`, `settings`, `sinksar`, `support`, `update`, `contributions`).
- **`repositories/` & `services/`:** Typed repositories wrapping `ApiClient` plus singleton services (`AudioPlayerService`, `BookVault`, `DownloadManager`, `OfflinePackService`, `SyncService`, `ProgramAlarms`, `LocalNotifications`, `PushService`, `UpdateService`).

### 2.2 Communication Sequence

```mermaid
sequenceDiagram
    participant UI as Flutter Widget / Provider
    participant Repo as Repository
    participant Dio as ApiClient (Dio)
    participant WAF as ImunifySolver
    participant API as Laravel /api/v1

    UI->>Repo: Request data or action
    Repo->>Dio: GET / POST (with Bearer JWT)
    Dio->>API: HTTPS Request
    alt WAF Challenge (403)
        API-->>Dio: WebShield Arithmetic Challenge
        Dio->>WAF: Solve challenge (<150ms)
        WAF-->>Dio: Cookie / Retry
        Dio->>API: Retried HTTPS Request
    end
    alt Token Expired (401)
        API-->>Dio: 401 UNAUTHORIZED
        Dio->>API: POST /api/v1/auth/refresh (rotating token)
        API-->>Dio: New JWT + Refresh Token
        Dio->>API: Retry original request
    end
    API-->>Dio: JSON Envelope {success, code, message, data, errors, meta}
    Dio-->>Repo: Parsed Model / Page
    Repo-->>UI: Riverpod State Update
```

---

## 3. Laravel Backend Architecture (`laravel/app/Mz/`)

Laravel 12 (`laravel/framework: ^12.0`) runs without Eloquent ORM overhead; services use `Illuminate\Support\Facades\DB`, `MzBuilder`, and `Z` schema validation:
- **Route Modularity:** `routes/api.php` loads all **37** files in `routes/api/*.php` under `/api/v1`. `routes/web.php` loads `routes/web/public.php` (share links `/m/{id}`, `/p/{id}`, `/c/{id}`, `/pg/{id}`, `/download`, `/health`).
- **Authentication & Authorization (`Middleware.php`, `ModuleGate.php`):**
  - `mz` validates JWT signature, `token_version`, member `device_id`, `revoked_access_tokens`, active `refresh_tokens` family, and `mustChangePassword` enforcement.
  - `mz:all` / `mz:any` check the 78-key RBAC catalog (`Catalog.php`) and log denials to `audit_logs`.
  - `mz.module:education` calls `ModuleGate::allows()` (checks `Settings::resolveModuleAccess` + staff/system exemptions).

```mermaid
flowchart LR
    Req["Incoming Request"] --> GlobalT["Throttle:global (300/min)"]
    GlobalT --> AuthMW["mz / mz:optional / mz:system_auth"]
    AuthMW --> PermMW["mz:all / mz:any (78 RBAC keys)"]
    PermMW --> ModMW["mz.module:education (ModuleGate)"]
    ModMW --> Val["Ctx::body(Z::object(...))"]
    Val --> Svc["App\\Mz\\Services\\*"]
    Svc --> Env["Http::ok / created / page / error"]
    Env --> Hdr["SecurityHeaders (CSP, HSTS, X-Frame)"]
```

---

## 4. Offline & Synchronization Architecture

```mermaid
flowchart TB
    UserAct["Offline User / Staff Action"] --> CheckOnline{"Online?"}
    CheckOnline -- Yes --> DirectAPI["Direct API Call"]
    CheckOnline -- No --> NeedsSig{"Contains Signature?"}
    NeedsSig -- Yes --> Seal["QueueSeal AES-256-GCM Encrypt\n(Key in FlutterSecureStorage)"]
    NeedsSig -- No --> PlainJSON["Plain JSON Payload"]
    Seal --> Queue["SQLite sync_queue (op_id UUID)"]
    PlainJSON --> Queue
    Queue --> Reconnect["Connectivity Restored"]
    Reconnect --> Replay["POST /api/v1/sync (SyncService)"]
    Replay --> ServerSync["Sync.php (Idempotent sync_receipts)"]
    ServerSync -- Applied --> ClearOp["Remove from sync_queue"]
    ServerSync -- Conflict --> ConflictQ["attendance_sync_conflicts /\nlibrary_sync_conflicts"]
    ConflictQ --> HR["HR / Librarian Review UI"]
```

- **Offline Pack (`OfflinePackService`):** Refreshes on login, reconnect, and every 30 min (`pack:my_card`, `/offline/pack` directory/programs/marks/items, featured Mezmurs, cached avatars).

---

## 5. Notifications & Background Processing

```mermaid
flowchart LR
    Trigger["Domain Event / Schedule"] --> QueueDB["notifications / scheduled_notifications"]
    HTTP["HTTP Request Terminates"] --> Tick["Jobs::tick() (every >=60s, MySQL lock)"]
    Cron["Optional CLI: php artisan mz:jobs"] --> Runner["Jobs::runDue()"]
    Tick --> Runner
    Runner --> Dispatch["Notifications::dispatchPending()"]
    Dispatch --> InApp["In-App Center (8 topics)"]
    Dispatch --> FCM["Fcm.php (Firebase Push)"]
    Dispatch --> Mail["Mailer.php (SMTP)"]
    Dispatch --> TG["Telegram.php (Bot API)"]
```

- **Background Jobs (`Jobs.php`):** `attendance:auto-close` (60s), `notifications:dispatch` (60s), `scheduled:dispatch` (60s), `telegram:updates` (60s), `programs:reminders` (300s), `borrowings:reminders` (1800s), `sinksar:refresh` (`00:05`), `fines:recalculate` (`00:30`), `choir:eligibility` (`02:15`), `cleanup` (`03:00`), `telegram:webhook` (86400s).

---

## 6. Native Android, iOS & Storage Architecture

- **Android (`mobile/mobile/android/`):** `compileSdk 36`, `minSdk 23`, `targetSdk 35`, Java 17. Includes native Kotlin `AlarmScheduler.kt` / `AlarmService.kt` / `AlarmReceiver.kt` (WakeLock + `STREAM_ALARM` + lock-screen `USE_FULL_SCREEN_INTENT`) and Sinksar AppWidgets (`SinksarCompactWidgetProvider.kt`, `SinksarExpandedWidgetProvider.kt`).
- **iOS (`mobile/mobile/ios/`):** `Info.plist` configured with background modes (`audio`, `fetch`, `remote-notification`) and Camera/Photos/Mic/FaceID permissions; `Podfile` present; build unverified.
- **File Storage:** `STORAGE_PATH` (`laravel/storage/mz` by default) stores audio, covers, digital books, PDF page renders, payment receipts, attendance/borrowing signatures, and APKs, with public files symlinked to `public/files`.
