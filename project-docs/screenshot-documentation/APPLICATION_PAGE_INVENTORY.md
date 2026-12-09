# Application Page Inventory — Meserete Hiwot Super-App (`v1.5.3`)

Complete inventory of pages discovered from `mobile/mobile/lib/app/router.dart`, `admin_routes.dart`, `project_routes.dart`, `admin_home.dart`, and verified on the physical Samsung Galaxy S22 (`SM-S901U`, Android 16).

> [!NOTE]
> Amharic page names below are taken directly from verified device screenshots (`app_am.arb` / rendered UI). Where a screen was not captured (e.g., Admin-only or Signed-Out routes), Amharic names are marked `[Pending verification]` rather than invented.

---

## 1. Home Dashboard & Navigation

| Page ID | English Name | Amharic Name | Route | Required Role | Access Path | Key Components & Actions | Screenshots | Status |
|---|---|---|---|---|---|---|---|---|
| `PAGE-HUB-01` | Main Hub Dashboard | የመተግበሪያው መነሻ (Hub) | `/hub` | Member | App launch / Top bar logo | Greeting, Contextual Help (`?`), Sinksar banner, Education card, Mezmur card, Top bar (Search, Notifications, Menu) | `HUB-001` | Captured |
| `PAGE-HUB-02` | Navigation Drawer | የአሰሳ ምናሌ | `/hub` (endDrawer) | Member | Top bar Hamburger (`≡`) | Header (`Ayele Mamo`), Home, Education, Mezmur, Admin Panel (if admin), Settings, About, Theme switch | `HUB-002` | Captured |
| `PAGE-HLP-01` | Contextual Help Sheet | መግቢያ / መመሪያ | Modal bottom sheet | Member | `?` icon on any screen | Start Tour button, numbered step-by-step usage cards | `HLP-001` | Captured |

---

## 2. Mezmur & Audio Player

| Page ID | English Name | Amharic Name | Route | Required Role | Access Path | Key Components & Actions | Screenshots | Status |
|---|---|---|---|---|---|---|---|---|
| `PAGE-MEZ-01` | Mezmur Home | መዝሙር | `/home` | Member | Hub -> Mezmur card | Sinksar banner, Featured Mezmurs, Categories preview, Upcoming Programs, Recently Added, 5-tab bar | `MEZ-001`, `MEZ-001b` | Captured |
| `PAGE-MEZ-02` | Mezmur Search | ፈልግ | `/home/search` | Member | Top bar Search icon | Search input for Mezmur title, lyrics, or category | `MEZ-002` | Captured |
| `PAGE-MEZ-03` | Mezmur Categories | ምድቦች | `/home/categories` | Member | Mezmur bottom bar -> ምድቦች | Seasonal/feast category cards with hymn counts | `MEZ-003` | Captured |
| `PAGE-MEZ-04` | Mezmur Category Detail | የምድብ ዝርዝር | `/home/category/:id` | Member | Tap any category | Play All, Shuffle, Subcategories, Mezmur track list, Download | `MEZ-004` | Captured |
| `PAGE-MEZ-05` | Mezmur Detail & Lyrics | የመዝሙር ዝርዝር | `/home/mezmur/:id` | Member | Tap any Mezmur | Artwork (tap to view lyrics), `ሀ-`/`ሀ+` font scale, Share, Seekbar, Play/Pause, Next/Prev, Repeat, Shuffle, EQ, Download, Favorite | `MEZ-005`, `MEZ-005b` | Captured |
| `PAGE-MEZ-06` | My Library (Favorites & Downloads) | የእኔ | `/library` | Member | Mezmur bottom bar -> የእኔ | Favorites tab, Downloads tab, Download All Favorites button | `MEZ-006`, `MEZ-007` | Captured |
| `PAGE-PLY-01` | Now Playing Player | አሁን በመጫወት ላይ | `/player` | Member | Tap Mini Player / `/player` | Full-screen audio controls, seekbar, repeat, shuffle, EQ, lyrics toggle | `PLY-001` | Captured |
| `PAGE-MEZ-07` | Internal Page | `[Pending verification]` | `/home/page/:id` | Member | Home / Banner links | Rich CMS page content | — | Not triggered |

---

## 3. Education (`ትምህርት`)

| Page ID | English Name | Amharic Name | Route | Required Role | Access Path | Key Components & Actions | Screenshots | Status |
|---|---|---|---|---|---|---|---|---|
| `PAGE-EDU-01` | Education Home | የትምህርት ክፍል | `/edu` | Student | Hub -> Education card | Status banner, Refresh Assignment, Read Magazine, Featured course carousel, 7 Subject Categories, Continue Learning | `EDU-001`, `EDU-001b` | Captured |
| `PAGE-EDU-02` | Education Search | ፈልግ | `/edu/search` | Student | Education top bar Search | Search lessons and subjects | `EDU-002` | Captured |
| `PAGE-EDU-03` | Education Classes | ክፍል | `/edu/classes` | Student / Teacher | Education bottom bar -> ክፍል | Assignments card, Announcements card, Enrolled classes, Teaching courses, Upcoming schedule, Curriculum | `EDU-003` | Captured |
| `PAGE-EDU-04` | Education Library | የእኔ ቤተ-መጻሕፍት | `/edu/library` | Student | Education bottom bar -> የእኔ ስብስብ | Search, Filter, Explore/Favorites/Downloads/Reading tabs, Digital PDF & Physical books | `EDU-004` | Captured |
| `PAGE-EDU-05` | My Borrowed Books | የተዋሱ መጻሕፍት | `/edu/my-books` | Student | Education Library -> Book icon | Physical book requests and active borrowings | `EDU-005` | Captured |
| `PAGE-EDU-06` | Education Progress | የትምህርት እድገት | `/edu/progress` | Student | Education bottom bar -> እድገት | Timeframe chips, 4 KPI cards, Report Card, Certificates, Retakes quick buttons | `EDU-006` | Captured |
| `PAGE-EDU-07` | Seleda Magazine List | ሰሌዳ መጽሔት | `/edu/magazines` | Student | Education Home -> መጽሔት አንብብ | Magazine issue cards | `EDU-007` | Captured |
| `PAGE-EDU-08` | Education Assignments | የቤት ሥራዎች | `/edu/assignments` | Student / Teacher | Classes -> የቤት ሥራዎች | My Assignments / Teacher Class tabs, status filter chips | `EDU-008` | Captured |
| `PAGE-EDU-09` | Education Announcements | የክፍል ዜና ኹረት | `/edu/announcements` | Student / Teacher | Classes -> የክፍል ዜና ኹረት | Class and course announcements | `EDU-009` | Captured |
| `PAGE-EDU-10` | Student Report Card | የውጤት ካርድ | `/edu/report-card` | Student | Progress -> የውጤት ካርድ | Approved term/annual report card | `EDU-010` | Captured |
| `PAGE-EDU-11` | Certificates | የምስክር ወረቀቶች | `/edu/certificates` | Student | Progress -> የምስክር ወረቀቶች | Earned certificates | `EDU-011` | Captured |
| `PAGE-EDU-12` | Retake Exams | ድጋሚ ፈተና | `/edu/retakes` | Student | Progress -> ድጋሚ ፈተና | Eligible retake exams | `EDU-012` | Captured |
| `PAGE-EDU-13` | My Scores & Activity | ውጤቶች እና ተሳትፎ | `/edu/my-scores` | Student | Progress / Deep link | Exams, Journey, Activity History tabs; grade badge; quiz attempts | `EDU-013` | Captured |
| `PAGE-EDU-14` | Student Services & Complaints | ጥያቄዎች፣ ቅሬታዎች እና የትምህርት... | `/edu/services` | Student | Progress / Deep link | Requests, Complaints, Academic Journey tabs; `+ New Request` FAB | `EDU-014` | Captured |
| `PAGE-EDU-15` | Teacher Course Detail | የትምህርት ኮርስ | `/edu/course/:id` | Teacher | Classes -> Teaching course | Students, Assignments, Marks, Exams tabs; `+ New Group` | `EDU-015` | Captured |
| `PAGE-EDU-16` | Education Learn Catalog | የትምህርት ማውጫ | `/edu/learn` | Student | Education Home -> Explore | Categories, Subjects, Grade-level lessons | `EDU-016` | Captured |

---

## 4. Programs, Attendance, Sinksar, Notifications, Communication & Finance

| Page ID | English Name | Amharic Name | Route | Required Role | Access Path | Key Components & Actions | Screenshots | Status |
|---|---|---|---|---|---|---|---|---|
| `PAGE-PRG-01` | Programs List | ፕሮግራሞች | `/programs` | Member | Mezmur bottom bar -> ፕሮግራሞች | Upcoming/Past/Mine tabs, category filter chips, program cards, Calendar icon | `PRG-001` | Captured |
| `PAGE-PRG-02` | Unified Ethiopian Calendar | ፕሮግራሞች (የዘመን አቆጣጠር) | `/programs/calendar` | Member | Programs -> Calendar icon | Year nav, Annual/Monthly/Weekly/Daily/Agenda tabs, category filters, 12-month grid | `PRG-002` | Captured |
| `PAGE-ATT-01` | My Attendance Calendar | የተገኘሁባቸው ፕሮግራሞች | `/settings/attendance` | Member | Settings -> የተገኘሁባቸው ፕሮግራሞች | Program filters, 4 KPI cards, Calendar/List toggle, Ethiopian calendar grid, legend | `ATT-001` | Captured |
| `PAGE-SNK-01` | Daily Sinksar Reader | መጽሐፈ ስንክሳር | `/sinksar` | Member | Hub / Mezmur -> Sinksar banner | Date nav, Grid/Calendar/Share/Help icons, summary, annual/monthly feasts, full text | `SNK-001`, `SNK-002` | Captured |
| `PAGE-NTF-01` | Notifications List | ማሳወቂያዎች | `/notifications` | Member | Top bar -> Bell icon | Unread filter chip, Mark All Read icon, notification cards | `NTF-001` | Captured |
| `PAGE-COM-01` | Department Chat List | የክፍል ውይይት | `/settings/chat` | Member | Settings -> የክፍል ውይይት | Assigned department chat list, Help (`?`) | `COM-001` | Captured |
| `PAGE-COM-02` | Department Chat Room | የክፍል ውይይት | `/settings/chat/:id` | Member | Chat List -> Department | Department group chat | `COM-002` | Captured |
| `PAGE-FIN-01` | My Monthly Payments | ወርሃዊ መዋጮ | `/settings/payments` | Member | My Data / Deep link | Total paid summary, paid/unpaid month chips, receipts list, breakdown table, `+ Submit Receipt` FAB | `FIN-001` | Captured |
| `PAGE-FIN-02` | My Borrowed Items | የተዋሱ ንብረቶች | `/settings/borrowings` | Member | My Data / Deep link | Active and past item borrowings | `FIN-002` | Captured |

---

## 5. Settings, Profile, Projects & Support

| Page ID | English Name | Amharic Name | Route | Required Role | Access Path | Key Components & Actions | Screenshots | Status |
|---|---|---|---|---|---|---|---|---|
| `PAGE-SET-01` | Settings Main | ማስተካከያ | `/settings` | Member | Bottom bar -> ማስተካከያ | Profile card, Attendance, Chat, Projects, Notifications, Change PIN, Sessions, Biometric Lock, Telegram, Reminders, Downloads, Categories, Language, Guidance, Report Problem, About, Sign Out | `SET-001`, `SET-001b` | Captured |
| `PAGE-SET-02` | Notification Settings | ማሳወቂያዎች | `/settings/notifications` | Member | Settings -> ማሳወቂያዎች | Notification channel & category toggles | `SET-002` | Captured |
| `PAGE-SET-03` | Download Settings | የወረዱ ፋይሎች | `/settings/downloads` | Member | Settings -> የወረዱ ፋይሎች | Offline audio/book download preferences | `SET-003` | Captured |
| `PAGE-SET-04` | Preferred Categories | ተመራጭ ምድቦች | `/settings/categories` | Member | Settings -> ተመራጭ ምድቦች | Preferred Mezmur category selection | `SET-004` | Captured |
| `PAGE-SET-05` | Reminders Management | ማስታወሻዎች | `/settings/reminders` | Member | Settings -> ማስታወሻዎች | Program & daily reminder configuration | `SET-005` | Captured |
| `PAGE-SET-06` | About App | ስለ መተግበሪያው | `/settings/about` | Member | Settings -> ስለ መተግበሪያው | Version, organization info, links | `SET-006` | Captured |
| `PAGE-ACC-01` | My Data & Member QR Card | የእኔ መረጃ | `/settings/me` | Member | Settings -> Profile card | Member ID, QR card, choir eligibility, payments, borrowings | — | Blocked (`FLAG_SECURE`) |
| `PAGE-ACC-02` | Profile Edit | መገለጫ | `/settings/profile` | Member | My Data -> Profile | Profile details & change request form | — | Blocked (`FLAG_SECURE`) |
| `PAGE-ACC-03` | Change PIN | ፒን መቀየር | `/settings/password` | Member | Settings -> ፒን መቀየር | Current PIN, New PIN (4–6 digits), Confirm PIN, Submit | `ACC-003` | Captured |
| `PAGE-ACC-04` | Active Login Sessions | የመግቢያ ክፍለ ጊዜዎች | `/settings/sessions` | Member | Settings -> የመግቢያ ክፍለ ጊዜዎች | Current device info, Sign Out Others, Sign Out All | `ACC-004` | Captured |
| `PAGE-HLP-02` | Guidance Center | የመመሪያ ማዕከል | `/settings/guidance` | Member | Settings -> የመመሪያ ማዕከል | Search, User Manuals (HTML/PPTX), Category filters, Interactive Tours, FAQs, Help Articles | `HLP-002` | Captured |
| `PAGE-HLP-03` | Report a Problem | ችግር ሪፖርት ያድርጉ | `/support/report-problem` | Member | Settings -> ችግር ሪፖርት ያድርጉ | Module, Screen, Description, Steps, Screenshot attach, Diagnostics toggle, Submit | `HLP-003` | Captured |
| `PAGE-OTH-01` | Projects Home | የፕሮጀክት አስተዳደር | `/projects` | Member | Settings -> ፕሮጀክቶች | My Tasks summary, Department projects list | `OTH-001` | Captured |
| `PAGE-OTH-02` | My Project Tasks | የእኔ ተግባራት | `/projects/my-tasks` | Member | Projects -> My Tasks | Status filter chips, task list | `OTH-002` | Captured |

---

## 6. Uncaptured Routes (Requires Sign-Out or Elevated Admin/Taker Role)

- **Guest / Auth (`01_AUTHENTICATION/`):** `/splash`, `/login`, `/register`, `/forgot`, `/system-login`, `/change-password`, `/update` — `[Pending verification]`.
- **Admin Home & User/Org Management (`03`–`05`, `17`):** `/admin`, `/admin/users`, `/admin/users/:id`, `/admin/member-ids`, `/admin/member-groups`, `/admin/change-requests`, `/admin/departments`, `/admin/admins`, `/admin/admins/:id`, `/admin/roles`, `/admin/settings`, `/admin/releases`, `/admin/guidance`, `/system`.
- **Admin Mezmur, Programs, Weddings & Choir (`06`, `10`, `11`):** `/admin/mezmurs`, `/admin/mezmurs/edit/:id`, `/admin/categories`, `/admin/import`, `/admin/programs`, `/admin/programs/calendar`, `/admin/programs/edit/:id`, `/admin/programs/:id/participants`, `/admin/program-categories`, `/admin/ads`, `/admin/pages`, `/admin/pages/edit/:id`, `/admin/selections`, `/admin/weddings`.
- **Admin Attendance, Finance, Inventory & Reports (`09`, `13`–`16`):** `/admin/attendance`, `/admin/programs/:id/attendance`, `/admin/attendance/corrections`, `/admin/attendance/rules`, `/admin/attendance/conflicts`, `/admin/permissions`, `/admin/payments`, `/admin/contributions`, `/admin/receipt-review`, `/admin/fines`, `/admin/notify`, `/admin/notify/:id`, `/admin/notification-health`, `/admin/inventory`, `/admin/items`, `/admin/assets`, `/admin/stock-movements`, `/admin/borrowings`, `/admin/borrowings/new`, `/admin/borrowings/bulk`, `/admin/borrowings/:id`, `/admin/property-requests`, `/admin/reports`, `/admin/audit`, `/admin/activity`, `/admin/diagnostics`, `/admin/media-migration`.
- **Education Admin (`08`):** `/edu/admin`, `/edu/courses`, `/edu/manage`, `/edu/manage/class/:id`, `/edu/manage/class/:id/assign`, `/edu/registrations`, `/edu/content`, `/edu/content/materials`, `/edu/content/subject/new`, `/edu/content/subject/:id`, `/edu/content/unit/new`, `/edu/content/unit/:id`, `/edu/content/lesson/new`, `/edu/content/lesson/:id`, `/edu/admin/grades`, `/edu/admin/attendance`, `/edu/admin/scores`, `/edu/admin/catalog`, `/edu/admin/quizzes`, `/edu/admin/magazines`, `/edu/admin/progression-settings`, `/edu/admin/calendar`, `/edu/review`, `/edu/review/assessment/:id`, `/edu/review/complaint/:id`, `/admin/library-requests`, `/admin/library/circulation`, `/admin/borrowings/direct-policy`.
- **Projects Admin / Detail (`20`):** `/projects/approvals`, `/projects/department/:id`, `/projects/department/:id/reports`, `/projects/:id`, `/projects/tasks/:id`, `/projects/issues/:id`, `/projects/suggestions/:id`.
