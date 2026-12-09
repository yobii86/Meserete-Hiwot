# 11 — System Security and Access Control

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Document Purpose:** Document authentication, password/PIN cryptography, session governance, 78-permission RBAC, module access control, API/upload security, data encryption, audit logging, and known security risks. *(No real secret values are included.)*

---

## 1. Authentication & Credential Handling

- **PIN & Password Hashing (`App\Mz\Auth\Passwords`):** User PINs (4–6 numeric digits for members) and admin passwords are hashed using **Bcrypt** (`BCRYPT_ROUNDS=12`).
- **Brute-Force Lockout (`AuthService::login`):** 5 consecutive failed sign-in attempts lock the account for 15 minutes (`MAX_FAILED`, `LOCK_MINUTES`).
- **PIN Reset (`AuthService::forgotPassword/resetPassword`):** Issues a 6-digit OTP stored hashed (`password_resets.code_hash`) with attempt tracking and expiration, delivered via linked Telegram or SMTP email.

---

## 2. Token & Session Management

```mermaid
sequenceDiagram
    participant Client as Flutter Client
    participant MW as Middleware::resolve
    participant DB as MySQL (users, tokens)

    Client->>MW: Bearer Access JWT (15m TTL)
    MW->>MW: Verify HMAC signature, typ=access, iss, aud
    MW->>DB: Load AuthContext (users, roles, permissions)
    MW->>MW: Check token_version (tv) == user.token_version
    MW->>MW: Check status == active & device_id (for members)
    MW->>DB: Check jti NOT in revoked_access_tokens
    MW->>DB: Check sid active in refresh_tokens
    MW-->>Client: Authorized AuthContext (or 401/403)
```

- **Access & Refresh Tokens (`Tokens.php`, `config/mz.php`):** Access JWTs expire in `15m`; refresh tokens rotate per family (`family_id`) and do not expire (`JWT_REFRESH_TTL_DAYS=0`) per church decision.
- **Immediate Revocation:** Password changes, device resets, and force-logouts increment `token_version`; single-session logout blacklists `jti` in `revoked_access_tokens` and revokes the `refresh_tokens` family.
- **Device Binding:** Ordinary members (`account_type = 'user'`) are bound to 1 `device_id`; administrators may sign in on multiple devices.

---

## 3. RBAC Architecture & Complete Permission Catalog (`78` Keys)

Defined in `laravel/app/Mz/Auth/Catalog.php` and mirrored in `mobile/mobile/lib/models/admin.dart` (`Perm`):
- **Role Tiers:** `system_authority` (hidden, `mz:system_auth`), `high_admin` (`roleLevel >= 90` / `super_admin` in Flutter `isSuperAdmin`), `admin`, plus department-scoped `department_admins` and direct per-user grants (`user_permissions`) minus explicit revocations (`user_permission_revocations`).

| Group | Permission Keys (`78` Total in `Catalog::DEFINITIONS`) |
|---|---|
| **users (7)** | `users.view`, `users.create`, `users.update`, `users.disable`, `users.reset_device`, `member_id.configure`, `member_groups.manage` |
| **mezmurs (4)** | `mezmurs.view`, `mezmurs.create`, `mezmurs.update`, `mezmurs.delete` |
| **content (3)** | `categories.manage`, `ads.manage`, `pages.manage` |
| **programs & attendance (13)** | `programs.manage`, `programs.reminders_enforce`, `program_categories.manage`, `attendance.manage`, `attendance.view`, `attendance.close`, `attendance.correction.request`, `attendance.correction.approve`, `attendance.override`, `attendance.configure`, `attendance.assign`, `attendance.reports` |
| **notifications (2)** | `notifications.send`, `notifications.send_all` |
| **library & borrowing (6)** | `borrowing.manage`, `borrowing.approve`, `borrowing.configure`, `items.manage`, `fines.manage`, `library.circulate` |
| **property (2)** | `property.request`, `property.review` |
| **reports (3)** | `reports.view`, `audit_logs.view`, `activity_logs.view` |
| **admins & system (5)** | `admins.view`, `admins.manage`, `settings.manage`, `releases.manage`, `departments.manage` |
| **hr (1)** | `hr.manage` |
| **payments (3)** | `payments.manage`, `payments.configure`, `payments.view` |
| **education (17)** | `education.manage`, `education.register`, `education.content`, `education.certify`, `education.reports`, `education.view`, `education.classes`, `education.curriculum`, `education.lessons`, `education.materials`, `education.materials_approve`, `education.quizzes`, `education.exams`, `education.assessments`, `education.marks`, `education.attendance_view`, `education.settings` |
| **choir & selections (6)** | `choir.manage`, `selection.view`, `selection.configure`, `selection.exams`, `selection.review`, `selection.finalize` |
| **departments & projects (6)** | `chat.supervise`, `projects.view`, `projects.manage`, `projects.expenses.approve`, `projects.reports`, `projects.all_departments` |

*(Note: `guidance.manage` is also referenced in `admin_home.dart` / `guidance.php` — check `guidance.php` / `Perm.guidanceManage` for route enforcement.)*

---

## 4. Module Access Control, API Security & Encryption

- **Module Gate (`ModuleGate.php` & `Settings.php`):** `modules.policy` controls `mezmur_enabled` and `education_enabled` globally, by `member_group`, or by `user_id` (both default `true`). `ModuleGate::allows()` exempts `isSystem` and holders of `education.manage`, `education.register`, `education.content`. Updating `modules.policy` requires `isSystem` or `high_admin`/`super_admin` (`level >= 100`).
- **Input Validation & Error Sanitization:** Strict Zod-like schema parsing (`App\Mz\Support\Z`) rejects unexpected types; global exception handler (`bootstrap/app.php`) strips SQL/paths/stack traces.
- **File Upload Limits (`config/mz.php`):** Enforces byte caps (5 MB image, 20 MB doc, 40 MB audio, 60 MB book, 250 MB APK) and safe path resolution (`Upload.php`).
- **At-Rest Encryption (`Seal.php`, `DataEncryptor.php`):** AES-256-GCM (`MZ-Seal`) with key rotation (`DATA_ENCRYPTION_OLD_KEYS`) + HMAC-SHA256 blind indexes (`phone_bidx`).
- **Offline Data Protection:** `FlutterSecureStorage` holds tokens and the AES-256-GCM key for `QueueSeal` (`sync_service.dart`); `BookVault` encrypts offline digital books; `SecureScreen` applies Android `FLAG_SECURE` on sensitive profile/ID screens; `local_auth` provides biometric lock.
- **Audit Logging:** `Audit::log` records security, RBAC denials (`AUTHZ_DENIED`), settings edits, and all **16** report exports in `audit_logs`.

---

## 5. Known Security Risks & Recommendations

| Risk | Evidence | Recommendation |
|---|---|---|
| **Plaintext Credentials in Historical Repo Files** | Historical `MEMORY.md` entries, `.env-ssh`, and `deploy.py` in workspace root | Rotate SSH/DB/app credentials immediately and purge plaintext secrets from tracked/untracked workspace files. |
| **Unrestricted `MediaMigration::resolveSafe(null)`** | Failing unit test `testMediaMigrationAudioLimitCeiling` | Guard nullable path inputs before `resolveSafe()` to prevent 500 `TypeError`. |
| **Backup Key Dependency** | `MZ-Seal` columns unreadable without `DATA_ENCRYPTION_KEY` / `APP_KEY` | Store encrypted key backups separately from `mysqldump` backups. |
| **Default 128 MB PHP CLI Memory Limit** | Unit suite OOM in `html5/Parser/Scanner.php` | Set `memory_limit >= 512M` for CLI/export workers and optimize large HTML exports. |
