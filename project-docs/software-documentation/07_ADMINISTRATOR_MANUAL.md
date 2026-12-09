# 07 — Administrator Manual

**Project:** Mezmur Zemseretee Hiwot (መሠረተ ሕይወት / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38`  
**Audience:** System Authorities, High/Super Administrators, Department Leads, HR, Finance, Librarians, Mezmur Admins, and Education Admins.

---

## 1. Administrative Dashboard & Role Model (`/admin`)

- **Access:** Open the Navigation Drawer → **Admin Panel** (`/admin`).
- **Structure:** `AdminHomeScreen` (`admin_home.dart`) displays **10 permission-filtered groups** tagged by scope (`shared`, `mezmur`, `education`), with live search and scope tabs.
- **Role Capabilities & Restrictions:**
  - **System Authority (`system_authority`):** IP-allowlisted hidden console (`/system/*`), manages top-level role permissions and force-logouts.
  - **Super / High Admin (`roleLevel >= 90` or `high_admin`/`super_admin`):** Passes all UI permission gates (`AppUser::isSuperAdmin`) and can update `modules.policy` (`PUT /api/v1/settings/modules`).
  - **Scoped Administrators & Member Staff:** Access is strictly filtered both in Flutter UI (`canAny(permissions)`) and authoritatively on every API route (`mz:all` / `mz:any`).
  - **Assigned Attendance Takers:** Even without admin permissions, assigned takers can open `/admin/attendance` and `/admin/programs/:id/attendance` for their assigned occurrences.

---

## 2. Member, Role & Department Administration

- **Users (`/admin/users`, `/admin/users/:id`):** Search, create, edit, enable/disable, soft-delete, view device history, reset bound devices (`users.reset_device`), force logout, or reset passwords.
- **Change Requests (`/admin/change-requests`):** Approve or reject member name/phone updates (`users.update`).
- **Member IDs & Groups (`/admin/member-ids`, `/admin/member-groups`):** Configure Member ID prefixes (`member_id.configure`) and manage member types (`member_groups.manage`).
- **Admins & Roles (`/admin/admins`, `/admin/roles`):** Promote members to admin, edit custom roles, grant/revoke per-user permissions (`admins.manage`).
- **Departments (`/admin/departments`):** Manage 7 departments (`departments.manage`), assign department members (`hr.manage`), appoint department admins, and enter monthly participation scores.

---

## 3. Mezmur, Program & Attendance Administration

- **Mezmurs & Categories (`/admin/mezmurs`, `/admin/categories`, `/admin/import`):** Create/edit/publish Mezmurs, upload audio/covers, create time-synced LRC timings (`LrcMaker`), bulk-assign categories, and bulk-import users/Mezmurs/categories from XLSX/CSV.
- **Programs (`/admin/programs`, `/admin/programs/calendar`, `/admin/program-categories`):** Create one-time or recurring schedules (including Ethiopian feast days), check schedule overlaps, manage occurrence overrides, and assign participants.
- **Attendance Hub (`/admin/attendance`):** 4-view hub (Year Analytics, Month Details, By Program, By Member):
  - **Taker Assignment:** HR assigns exactly 1 taker per occurrence (`attendance.assign`).
  - **Rules (`/admin/attendance/rules`):** Configure mandatory signature policy and exempt member groups (`attendance.configure`).
  - **Excuses (`/admin/permissions`):** Approve/reject/cancel absence excuse requests (`attendance.manage`).
  - **Corrections & Offline Conflicts (`/admin/attendance/corrections`, `/admin/attendance/conflicts`):** Review post-closure corrections (`attendance.correction.approve`) and bulk-resolve offline sync conflict batches (`attendance.override`).

---

## 4. Education, Library & Magazine Administration

- **Education Management (`/edu/manage`, `/edu/courses`, `/edu/registrations`, `/edu/admin/grades`):**
  - Configure active academic year and non-overlapping terms (`education.manage`, `education.settings`).
  - Manage canonical Grades 1–12 (`edu_levels`), create classes, enroll/promote/transfer students (`education.register`), set timetables, and assign course teachers.
- **Curriculum, Quizzes, Marks & Review (`/edu/content`, `/edu/content/materials`, `/edu/admin/quizzes`, `/edu/admin/scores`, `/edu/admin/attendance`, `/edu/review`):**
  - Author categories, subjects, units, lessons, and direct materials (`education.content`, `education.lessons`, `education.materials`).
  - Build quizzes & closing exams (`education.quizzes`, `education.exams`), grade short answers, review/approve/publish assessment marks (`education.marks`), and resolve student requests/complaints (`/edu/review`).
- **Seleda Magazine (`/edu/admin/magazines`):** Upload monthly Seleda PDF issues, covers, and issue-scoped quizzes.
- **Library Administration (`/edu/admin/catalog`, `/admin/library/circulation`, `/admin/library-requests`):**
  - Create digital books (PDF/EPUB + audio) and physical books (`items.manage`, `library.circulate`).
  - Register barcoded physical copies (`LIB-xxx`), approve/issue borrow requests (`borrowing.manage`), process returns, and resolve circulation conflicts.

---

## 5. Finance, Property, Projects, Choir, Comms & System Tools

- **Contributions & Receipts (`/admin/payments`, `/admin/receipt-review`):** Record monthly payments (`payments.manage`), configure student/worker rates (`payments.configure`), and approve/reject uploaded member receipts.
- **General Property & Fines (`/admin/items`, `/admin/borrowings`, `/admin/property-requests`, `/admin/fines`):** Manage church inventory, issue/return items, configure direct borrowing policy (`borrowing.configure`), approve department property requests (`property.review`), and override overdue fines (`fines.manage`).
- **Projects & Chat (`/projects`, `/projects/approvals`, `/admin/chat`):** Oversee department projects/budgets (`projects.manage`, `projects.all_departments`), approve expenses (`projects.expenses.approve`), and moderate department chats (`chat.supervise`).
- **Choir & Selections (`/admin/selections`, `/admin/weddings`):** Configure 5-component holiday selections, review rankings, apply overrides (`selection.*`), and manage wedding Mezmur services (`choir.manage`).
- **Communications & Guidance (`/admin/notify`, `/admin/notification-health`, `/admin/ads`, `/admin/pages`, `/admin/guidance`):** Send targeted broadcasts (`notifications.send` / `notifications.send_all`), monitor FCM/SMTP/Telegram health, manage Hub banners/pages (`ads.manage`, `pages.manage`), and edit guidance articles (`guidance.manage`).
- **Reports, Exports, Settings & Maintenance (`/admin/reports`, `/admin/audit`, `/admin/activity`, `/admin/settings`, `/admin/releases`, `/admin/diagnostics`, `/admin/media-migration`):**
  - Export **16** report kinds (`PDF`, `XLSX`, `CSV` — every export audited).
  - Manage system settings (`settings.manage`; `modules.policy` restricted to super/high/system admin), publish APK releases (`releases.manage`), inspect mobile diagnostic reports, and trigger media migration batches.
