# Role-Based Page Access Matrix

This matrix maps all discovered application modules and routes against user roles defined in `mobile/mobile/lib/models/user.dart`, `mobile/mobile/lib/models/admin.dart` (`Perm`), `mobile/mobile/lib/app/router.dart`, and `mobile/mobile/lib/features/admin/admin_home.dart`.

**Authenticated Accounts Used Across Sessions:**
1. `Ayele Mamo` (`መ/ሕ/ወ/033`) — **Member + Student + Teacher** (`isAdmin = false`, Amharic, Dark Theme)
2. `ዮናስ ታረቀኝ` — **Super Admin (`ከፍተኛ አስተዳዳሪ`)** (`isAdmin = true`, English, Dark Theme)

| Role | Scope / Key Permissions | Accessible Pages / Routes | Captured? | Notes |
|---|---|---|---|---|
| **Guest (Signed Out)** | Public routes | `/splash`, `/login`, `/register`, `/forgot`, `/system-login`, `/update` | **No** | Existing sessions preserved per task rules |
| **Member** | `moduleAccess.mezmur` / general member | `/hub`, `/notifications`, `/sinksar`, `/home/*`, `/player`, `/library`, `/programs/*`, `/settings/*`, `/projects`, `/projects/my-tasks`, `/support/report-problem` | **Yes** | `/settings/me` & `/settings/profile` blocked by `FLAG_SECURE` (`SecureScreen`) |
| **Student** | `moduleAccess.education` | `/edu`, `/edu/search`, `/edu/learn`, `/edu/classes`, `/edu/library`, `/edu/my-books`, `/edu/progress`, `/edu/magazines`, `/edu/assignments`, `/edu/announcements`, `/edu/report-card`, `/edu/certificates`, `/edu/retakes`, `/edu/my-scores`, `/edu/services`, `/edu/register` | **Yes** | Data-dependent detail routes (e.g. `/edu/quiz/:id`, `/edu/class/:id`) require active enrollment/quiz records |
| **Teacher** | Assigned teaching courses | `/edu/classes` (Teaching), `/edu/course/:id`, `/edu/assignments` (Teacher tab), `/edu/announcements` | **Yes** | Captured `EDU-015` |
| **Attendance Taker** | HR-assigned (`takerPage`) | `/admin/attendance`, `/admin/programs/:id/attendance` | **Yes (via Super Admin)** | `/admin/attendance` captured as `ATT-002` |
| **Department / HR Admin** | `departments.manage`, `hr.manage`, `chat.supervise`, `projects.*` | `/admin/departments`, `DepartmentMembersScreen`, `/admin/chat`, `/projects/approvals` | **Yes** | Captured `DEP-001`, `DEP-002`, `COM-003`, `OTH-003` |
| **Education Admin** | `education.*`, `borrowing.manage`, `library.circulate` | `/edu/admin`, `/edu/courses`, `/edu/manage`, `/edu/content`, `/edu/content/materials`, `/edu/registrations`, `/edu/admin/*`, `/edu/review`, `/admin/library-requests`, `/admin/library/circulation` | **Yes** | All 20 Education Admin screens captured (`EADM-001`–`EADM-020`) |
| **Mezmur / Promotion / Choir Admin** | `mezmurs.*`, `categories.manage`, `programs.manage`, `ads.manage`, `pages.manage`, `choir.manage`, `selection.*` | `/admin/mezmurs`, `/admin/mezmurs/edit/:id`, `/admin/categories`, `/admin/import`, `/admin/programs`, `/admin/programs/edit/:id`, `/admin/program-categories`, `/admin/ads`, `/admin/pages`, `/admin/pages/edit/:id`, `/admin/selections`, `/admin/weddings` | **Yes** | All captured (`MEZ-008`–`011`, `PRG-003`–`005`, `ADM-002`–`006`, `WED-001`) |
| **Finance & Inventory Admin** | `payments.*`, `items.*`, `assets.manage`, `stock.*`, `borrowing.*`, `fines.*`, `property.*` | `/admin/payments`, `/admin/receipt-review`, `/admin/fines`, `/admin/inventory`, `/admin/items`, `/admin/assets`, `/admin/stock-movements`, `/admin/borrowings`, `/admin/borrowings/new`, `/admin/borrowings/bulk`, `/admin/property-requests`, `/admin/borrowings/direct-policy` | **Yes** | All captured (`FIN-003`–`005`, `INV-001`–`009`) |
| **Super Admin** | `roleLevel >= 50` (`ከፍተኛ አስተዳዳሪ`) | All `/admin/*` routes including `/admin/users`, `/admin/admins`, `/admin/roles`, `/admin/settings`, `/admin/releases`, `/admin/guidance`, `/admin/reports`, `/admin/audit`, `/admin/activity`, `/admin/diagnostics`, `/admin/media-migration` | **Yes** | `/admin/users/:id` blocked by `FLAG_SECURE`; `/system` requires `System Authority` (`isSystem`) |
| **System Authority** | `isSystem` (`/system-login`) | `/system` (`SystemConsoleScreen`) | **No** | Requires `/system-login` credentials |
