# 05 — API Documentation

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Total Verified Routes:** **767** (`753` API routes across `37` route files in `laravel/routes/api/` + `/api/openapi.json`; `14` web/non-API routes)  
**Document Purpose:** Complete API reference derived from `php artisan route:list --json`, `Http.php`, `Page.php`, `ApiError.php`, `Middleware.php`, and `routes/api/*.php`.

---

## 1. Architecture, Versioning & Rate Limiting

- **Base Prefix:** `/api/v1` (`laravel/bootstrap/app.php`).
- **OpenAPI Spec:** `GET /api/openapi.json`.
- **Rate Limits (`App\Mz\Http\Throttle`):**
  - `global` (applied to all API routes): `300` requests / `60s` per IP.
  - `auth`: `30` requests / `15m` per IP.
  - `reset`: `10` requests / `1h` per IP.
  - `system`: `10` requests / `15m` per IP.
- **Security Headers (`App\Mz\Http\SecurityHeaders`):** `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: no-referrer`, `Content-Security-Policy`.

---

## 2. Authentication & Authorization Middleware

| Middleware | Enforcement (`App\Mz\Http\Middleware` & `ModuleGate`) |
|---|---|
| `mz` | Requires valid `Authorization: Bearer <jwt>` (`typ = access`), matching `token_version`, `status = active`, trusted `device_id` (for `account_type = user`), not in `revoked_access_tokens`, active `refresh_tokens` family, and checks `mustChangePassword`. |
| `mz:optional` | Populates `AuthContext` when valid Bearer token is present; proceeds anonymously otherwise. |
| `mz:all,<keys...>` | Requires `isAdmin` and **all** listed permission keys; denials logged to `audit_logs`. |
| `mz:any,<keys...>` | Requires `isAdmin` and **at least one** listed permission key. |
| `mz.module:education` | Checks `ModuleGate::allows($auth, 'education')` (`Settings::resolveModuleAccess` + staff/system exemptions); returns `403 MODULE_DISABLED` if turned off. |
| `mz:system_auth` | IP allowlist (`SYSTEM_ALLOWED_IPS`) + `isSystem`; returns `404` on auth failure. |

---

## 3. Standard JSON Envelopes, Pagination & Errors

### 3.1 Success Envelope (`App\Mz\Support\Http::ok` / `created`)
```json
{
  "success": true,
  "code": "OK",
  "message": "Logged in",
  "data": {
    "access_token": "<jwt-token>",
    "refresh_token": "<refresh-token>",
    "user": {
      "id": 1,
      "full_name": "Sample Member",
      "account_type": "user",
      "module_access": { "mezmur": true, "education": true }
    }
  },
  "errors": []
}
```

### 3.2 Paginated Envelope (`App\Mz\Support\Http::page` & `Page::paginate`)
Query params: `?page=1&limit=20` (clamped `1..100`, default `20`).
```json
{
  "success": true,
  "code": "OK",
  "message": "OK",
  "data": [
    { "id": 10, "title": "Sample Mezmur" }
  ],
  "errors": [],
  "meta": {
    "page": 1,
    "limit": 20,
    "total": 145,
    "pages": 8
  }
}
```

### 3.3 Error Envelope (`App\Mz\Support\Http::error` & `ApiError.php`)
```json
{
  "success": false,
  "code": "VALIDATION_ERROR",
  "message": "Validation failed",
  "data": null,
  "errors": [
    { "field": "pin", "code": "REQUIRED", "message": "REQUIRED" }
  ]
}
```
Standard HTTP error codes: `400 BAD_REQUEST`, `401 UNAUTHORIZED / INVALID_TOKEN / SESSION_REVOKED`, `403 FORBIDDEN / ACCOUNT_DISABLED / PASSWORD_CHANGE_REQUIRED / MODULE_DISABLED`, `404 NOT_FOUND / ROUTE_NOT_FOUND`, `409 CONFLICT / DUPLICATE / IN_USE`, `410 GONE`, `413 PAYLOAD_TOO_LARGE`, `422 VALIDATION_ERROR`, `429 TOO_MANY_REQUESTS`, `500 SERVER_ERROR` (sanitized).

---

## 4. Module-by-Module Endpoint Reference (`753` API Routes)

### 4.1 Authentication (`auth` — 8 routes)
| Method | Path | Middleware | Validation / Notes (`routes/api/auth.php`) |
|---|---|---|---|
| `POST` | `/api/v1/auth/register` | `mz.throttle:auth` | `full_name` (2–150), `phone`, `email?`, `pin` (4/6 digits) or `password`, `device_id`, `device_name`, `member_group?` (`!= children`), `member_type?` (`student\|worker`), `profile?` |
| `POST` | `/api/v1/auth/login` | `mz.throttle:auth` | `identifier` (3–190), `password` (1–128), `device_id`, `device_name` |
| `POST` | `/api/v1/auth/refresh` | `mz.throttle:auth` | `refresh_token` (20–200), `device_id?` |
| `POST` | `/api/v1/auth/logout` | `mz:optional` | `refresh_token?` |
| `POST` | `/api/v1/auth/forgot-password` | `mz.throttle:reset` | `identifier` |
| `POST` | `/api/v1/auth/reset-password` | `mz.throttle:reset` | `identifier`, `code` (6 digits), `new_password` |
| `GET` | `/api/v1/auth/me` | `mz` | Returns current public user profile & permissions |
| `POST` | `/api/v1/auth/change-password` | `mz`, `mz.throttle:auth` | `current_password`, `new_password` |

#### Example Request (`POST /api/v1/auth/login`)
```json
{
  "identifier": "+251900000000",
  "password": "<4-or-6-digit-pin>",
  "device_id": "device-uuid-example",
  "device_name": "Android Phone"
}
```

### 4.2 Self-Service Profile, Sessions, Receipts & Preferences (`me` — 33 routes, `mz`)
- `GET|PATCH /api/v1/me`, `GET /api/v1/me/profile`, `GET /api/v1/me/card`, `POST|DELETE /api/v1/me/avatar`.
- `GET|POST|DELETE /api/v1/me/change-request`, `GET /api/v1/me/change-requests`.
- `GET /api/v1/me/sessions`, `DELETE /api/v1/me/sessions/{sid}`, `POST /api/v1/me/sessions/revoke-others`, `POST /api/v1/me/sessions/revoke-all`.
- `GET|POST /api/v1/me/contribution-receipts`, `/calculate`, `/{id}/file`; `GET /api/v1/me/payments`, `POST /me/payments/receipt`, `GET /me/payments/receipts*`.
- `POST|DELETE /api/v1/me/fcm-tokens`, `GET|PUT /api/v1/me/notification-preferences`, `GET|PUT /api/v1/me/preferences`, `POST /api/v1/me/push-test`, `GET|POST|DELETE /api/v1/me/telegram*`, `GET|POST /api/v1/me/activity`.

### 4.3 Members, Groups, IDs, Departments, Admins & System
- `users` (16): `GET|POST /users`, `POST /users/bulk/preview`, `GET /users/change-requests`, `POST /users/change-requests/{id}/approve|reject`, `GET|PATCH|DELETE /users/{id}`, `GET /users/{id}/devices|profile-history`, `POST /users/{id}/disable|enable|force-logout|reset-device|reset-password`.
- `member-groups` (4): `GET|POST /member-groups`, `PATCH|DELETE /member-groups/{key}`.
- `member-ids` (2): `GET|PUT /member-ids/format`; `members` (1): `GET /members/{uuid}`.
- `professions` (2): `GET /professions`, `/categories`; `admin/professions` (4); `import` (2): `GET /import/templates/{kind}`, `POST /import/{kind}`.
- `departments` (15): `GET /departments`, `/departments/led`, `/departments/admins*`, `/departments/of-user/{id}`, `PATCH /departments/{id}`, `/departments/{id}/members*`, `/departments/{id}/admins/{userId}`, `GET|PUT /departments/{id}/participation`.
- `admins` (12): `GET|POST /admins`, `POST /admins/promote`, `GET /admins/permissions`, `GET|POST /admins/roles`, `PATCH|DELETE /admins/roles/{id}`, `GET|PATCH /admins/{id}`, `POST /admins/{id}/demote|reset-password`.
- `system` (6, `mz:system_auth` / `mz.throttle:system`): `POST /system/auth/login|refresh`, `GET /system/overview`, `GET /system/admins`, `POST /system/admins/{id}/force-logout`, `PUT /system/roles/{id}/permissions`.

### 4.4 Mezmurs, Categories, Favorites, Downloads & Offline Sync
- `home` (1): `GET /api/v1/home` (`mz:optional`).
- `mezmurs` (17): `GET|POST /mezmurs`, `GET /mezmurs/admin/list`, `GET /mezmurs/admin/{id}`, `POST /mezmurs/bulk/category`, `POST /mezmurs/changes`, `GET /mezmurs/lyrics-pack`, `GET|PATCH|DELETE /mezmurs/{id}`, `POST|DELETE /mezmurs/{id}/audio`, `POST|DELETE /mezmurs/{id}/cover`, `GET /mezmurs/{id}/stream|stream.mp3`, `PUT /mezmurs/{id}/today`.
- `categories` (10): `GET|POST /categories`, `POST /categories/reorder`, `GET|PATCH|DELETE /categories/{id}`, `POST|DELETE /categories/{id}/image`, `GET /categories/{id}/mezmurs`, `PUT /categories/{id}/today`.
- `favorites` (3): `GET /favorites`, `PUT|DELETE /favorites/{mezmurId}`.
- `downloads` (3): `GET /downloads`, `PUT|DELETE /downloads/{mezmurId}`.
- `offline` (1): `GET /offline/pack` (`mz`); `sync` (1): `POST /sync` (`mz`).

### 4.5 Programs, Attendance, Permissions & Reminders
- `programs` (48): `GET|POST /programs`, `/programs/calendar`, `/programs/categories*`, `POST /programs/check-overlap`, `POST /programs/preview-schedule`, `GET /programs/admin/list|{id}`, `GET|PATCH|DELETE /programs/{id}`, `/participants*`, `/occurrences*`, `/attendance-takers`, `/attendance/session*`, `/attendance/check`, `/attendance/bulk`, `/attendance/close`, `PUT|DELETE /programs/{id}/attendance/{userId}`, `POST /programs/{id}/attendance/{userId}/corrections`, `POST /programs/{id}/permission`, `DELETE /programs/{id}/permission`, `PUT /programs/{id}/my-reminders`, `GET /programs/attendance/takeable`, `/programs/attendance/signatures/{attendanceId}`, `/programs/attendance/admin/*` (by-program, export, member, members/search, monthly-summary, overview, records, yearly-summary).
- `attendance` (16): `GET /attendance/me*`, `GET /attendance/my-yearly-summary`, `GET /attendance/users/{id}*`, `GET /attendance/corrections`, `POST /attendance/corrections/{id}/review`, `GET|PUT /attendance/signature-policy`, `GET /attendance/sync-conflicts*`, `POST /attendance/sync-conflicts/{id}/resolve`, `POST /attendance/sync-conflicts/bulk-resolve`.
- `permissions` (6): `GET /permissions`, `GET|PUT /permissions/policy`, `GET /permissions/summary`, `PATCH /permissions/{id}`, `POST /permissions/{id}/cancel`.
- `reminders` (4): `GET|POST /reminders`, `PATCH|DELETE /reminders/{id}`.

### 4.6 Education (`edu` — 248 routes, `mz.module:education`) + Certificates (`1`)
- **Admin & Structure:** `/edu/admin/academic-years*` (9), `/edu/admin/terms/{id}` (2), `/edu/admin/levels*` (4) & `/edu/levels*` (2), `/edu/admin/grades*` (2), `/edu/admin/classes*` (16), `/edu/admin/courses*` (4), `/edu/admin/course-teachers/{id}`, `/edu/admin/curriculum/*` (2), `/edu/admin/enrollments/*` (2), `/edu/admin/schedules`, `/edu/admin/students/{userId}/*` (2), `/edu/registrations*` (6), `/edu/teaching`, `/edu/overview`.
- **Content & Learning:** `/edu/categories*` (5), `/edu/content/categories*` (6), `/edu/content/featured*` (4), `/edu/content/subjects*` (5), `/edu/subjects*` (12), `/edu/units*` (4), `/edu/lessons*` (6), `/edu/materials*` (4), `/edu/featured`, `/edu/search`.
- **Assignments & Announcements:** `/edu/courses/{id}/assignments`, `/edu/assignments*` (7), `/edu/teacher/assignments*` (7), `/edu/me/assignments*` (3), `/edu/submissions/{id}/*` (2), `/edu/assignment-submissions/{id}/grade`, `/edu/announcements*` (5), `/edu/courses/{id}/announcements` (2), `/edu/teacher/announcements*` (4), `/edu/me/announcements*` (2).
- **Quizzes, Marks, Outcomes & Certificates:** `/edu/quizzes*` (11), `/edu/attempts/{id}*` (4), `/edu/quiz-attempts/{id}*` (2), `/edu/question-banks/{id}*` (3), `/edu/assessments/{id}*` (5), `/edu/courses/{id}/assessments*` (3), `/edu/admin/assessments/{id}/*` (4), `/edu/admin/marks`, `/edu/admin/quizzes`, `/edu/admin/scores`, `/edu/admin/activity`, `/edu/admin/attendance/*` (3), `/edu/admin/requests*` (2), `/edu/admin/complaints*` (3), `/edu/me/*` (dashboard, journey, progress, quizzes, report-card, report-card/pdf, requests, complaints, scores, bookmarks), `/edu/my-certificates`, `/edu/my-outcomes`, `/edu/outcomes/{id}/*` (2), `/edu/retakes*` (2), `/edu/certificates*` (4), `GET /api/v1/certificates/verify/{code}`.
- **Seleda Magazine:** `/edu/magazines*` (13 routes; `/download` & `/pdf` require only `api` middleware).

### 4.7 Library, Property, Contributions, Projects, Choir, Sinksar & System
- `library` (45) + `pdf` (3): `/library/books*`, `/library/categories*`, `/library/digital-books*`, `/library/physical-books*`, `/library/circulation/*`, `/library/requests*`, `/library/loans/me*`, `/library/favorites`, `/pdf/document/{type}/{id}/pages|render`, `/pdf/page/{pageId}`.
- `items` (13), `borrowings` (20), `fines` (3), `property-requests` (6).
- `payments` (20), `org` (4: `/org/contribution-receipts*`).
- `projects` (52), `chat` (9).
- `selections` (18), `weddings` (9), `choir` (2).
- `sinksar` (5), `synaxarium` (6).
- `notifications` (4), `admin` (18), `advertisements` (10), `pages` (10), `guidance` (12), `reports` (8, incl. `/reports/export/{kind}`), `audit-logs` (1), `activity-logs` (1), `releases` (4), `settings` (4), `app` (1), `diagnostics` (1), `supervision` (2), `telegram` (1).

---

## 5. File Uploads & Downloads (`laravel/config/mz.php`)

- **Upload Limits:** Images `5 MB` (`MAX_IMAGE_MB`), Documents `20 MB` (`MAX_DOCUMENT_MB`), Audio `40 MB` (`MAX_AUDIO_MB`), Books `60 MB` (`MAX_BOOK_MB`), APK `250 MB` (`MAX_APK_MB`).
- **Download Streaming:** Audio streamed via `/api/v1/mezmurs/{id}/stream` & `/stream.mp3`; digital books served via `/api/v1/library/books/{id}/file`; public attachments via `/files/{path}`.
