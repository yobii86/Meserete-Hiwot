# Master Application Screen Inventory (5-Level Taxonomy)

**Levels:** `Module` -> `Feature` -> `Page` -> `States` -> `Interactive Components`

---

## 1. Application Entry & Identity (`APP`)
- **Feature: Authentication & Onboarding**
  - `APP-01` **Splash Screen** (`/splash`, `SplashScreen`) — *Status: Not captured (active session preserved)*
  - `APP-02` **Member Login** (`/login`, `LoginScreen`) — *Status: Not captured (active session preserved)*
  - `APP-03` **Member Registration** (`/register`, `RegisterScreen`) — *Status: Not captured (active session preserved)*
  - `APP-04` **Forgot PIN** (`/forgot`, `ForgotPasswordScreen`) — *Status: Not captured (active session preserved)*
  - `APP-05` **System Authority Login** (`/system-login`, `SystemLoginScreen`) — *Status: Not captured (active session preserved)*
  - `APP-06` **Forced PIN Change** (`/change-password`, `ChangePasswordScreen`) — *Status: Not triggered (also captured via `/settings/password` as `ACC-003`)*
  - `APP-07` **Force Update Gate** (`/update`, `ForceUpdateScreen`) — *Status: Not triggered*

## 2. Home Dashboard & Navigation (`HUB`)
- **Feature: Super-App Hub & Global Shell**
  - `HUB-01` **Main Hub Dashboard** (`/hub`, `HubScreen`) — *Status: Captured and verified (`HUB-001`, `HUB-003`)*
    - States: Member Amharic Dark (`HUB-001`), Super Admin English Dark (`HUB-003`)
    - Interactive Components: `ContextualHelpButton` (`?`), `HolyDayBanner`, `BannerCarousel`, Education & Mezmur module cards
  - `HUB-02` **Global Navigation Drawer** (`/hub` endDrawer, `AppNavigationDrawer`) — *Status: Captured and verified (`HUB-002`, `HUB-004`)*
    - States: Member (`HUB-002`, Admin Panel hidden), Super Admin (`HUB-004`, Admin Panel visible)
  - `HUB-03` **Contextual Help Sheet** (Modal, `ContextualHelpSheet`) — *Status: Captured and verified (`HLP-001`)*

## 3. Membership & Organizational Management (`MEM`, `DEP`, `ROL`)
- **Feature: Member Directory & Configuration**
  - `MEM-01` **Users Directory** (`/admin/users`, `UsersAdminScreen`) — *Status: Captured and verified (`MEM-001`)*
    - Interactive Components: Search, Status chips (`All`, `Waiting for approval`, `Active`, `Disabled`), `_MemberFilterSheet`, `Create user` FAB, Export
  - `MEM-02` **Member Detail (Admin)** (`/admin/users/:id`, `UserDetailAdminScreen`) — *Status: Blocked by security protection (`SecureScreen` / `FLAG_SECURE`)*
  - `MEM-03` **Member ID Format** (`/admin/member-ids`, `MemberIdFormatScreen`) — *Status: Captured and verified (`MEM-002`)*
  - `MEM-04` **Member Groups** (`/admin/member-groups`, `MemberGroupsScreen`) — *Status: Captured and verified (`MEM-003`)*
  - `MEM-05` **Profile Change Requests** (`/admin/change-requests`, `ChangeRequestsScreen`) — *Status: Captured and verified (`MEM-004`)*
- **Feature: Departments & Roles**
  - `DEP-01` **Departments Directory** (`/admin/departments`, `DepartmentsScreen`) — *Status: Captured and verified (`DEP-001`)*
  - `DEP-02` **Department Members & Leader** (Pushed from `DepartmentsScreen`, `DepartmentMembersScreen`) — *Status: Captured and verified (`DEP-002`)*
  - `ROL-01` **Administrators List** (`/admin/admins`, `AdminsScreen`) — *Status: Captured and verified (`ROL-001`)*
  - `ROL-02` **Roles & Permissions Matrix** (`/admin/roles`, `RolesScreen`) — *Status: Captured and verified (`ROL-002`)*
  - `ROL-03` **Admin Account Editor** (`/admin/admins/:id`, `AdminEditorScreen`) — *Status: Captured and verified (`ROL-003`)*

## 4. Mezmur & Audio Player (`MEZ`, `PLY`)
- **Feature: Member Mezmur Discovery & Playback**
  - `MEZ-01` **Mezmur Home** (`/home`, `HomeScreen`) — *Status: Captured and verified (`MEZ-001`, `MEZ-001b`)*
  - `MEZ-02` **Mezmur Search** (`/home/search`, `SearchScreen`) — *Status: Captured and verified (`MEZ-002`)*
  - `MEZ-03` **Mezmur Categories** (`/home/categories`, `MezmurCategoriesScreen`) — *Status: Captured and verified (`MEZ-003`)*
  - `MEZ-04` **Category Detail** (`/home/category/:id`, `CategoryScreen`) — *Status: Captured and verified (`MEZ-004`)*
  - `MEZ-05` **Mezmur Detail & Lyrics** (`/home/mezmur/:id`, `MezmurScreen`) — *Status: Captured and verified (`MEZ-005`, `MEZ-005b`)*
  - `MEZ-06` **My Library (Favorites & Downloads)** (`/library`, `LibraryScreen`) — *Status: Captured and verified (`MEZ-006`, `MEZ-007`)*
  - `PLY-01` **Now Playing Full-Screen Player** (`/player`, `NowPlayingScreen`) — *Status: Captured and verified (`PLY-001`)*
- **Feature: Mezmur Content Administration**
  - `MEZ-07` **Categories Admin** (`/admin/categories`, `CategoriesAdminScreen`) — *Status: Captured and verified (`MEZ-008`)*
  - `MEZ-08` **Mezmurs Admin** (`/admin/mezmurs`, `MezmursAdminScreen`) — *Status: Captured and verified (`MEZ-009`)*
  - `MEZ-09` **Bulk Import** (`/admin/import`, `ImportScreen`) — *Status: Captured and verified (`MEZ-010`)*
  - `MEZ-10` **Mezmur Editor** (`/admin/mezmurs/edit/:id`, `MezmurEditorScreen`) — *Status: Captured and verified (`MEZ-011`)*

## 5. Education & Education Administration (`EDU`, `EADM`)
- **Feature: Student & Teacher Experience**
  - `EDU-01` **Education Home** (`/edu`, `EduHomeScreen`) — *Status: Captured and verified (`EDU-001`, `EDU-001b`)*
  - `EDU-02` **Education Search** (`/edu/search`, `EduSearchScreen`) — *Status: Captured and verified (`EDU-002`)*
  - `EDU-03` **Classes & Teaching Workspace** (`/edu/classes`, `EduClassesScreen`) — *Status: Captured and verified (`EDU-003`)*
  - `EDU-04` **Education Library** (`/edu/library`, `LibraryBooksScreen`) — *Status: Captured and verified (`EDU-004`)*
  - `EDU-05` **My Borrowed Books** (`/edu/my-books`, `MyBorrowedBooksScreen`) — *Status: Captured and verified (`EDU-005`)*
  - `EDU-06` **Education Progress** (`/edu/progress`, `EduProgressScreen`) — *Status: Captured and verified (`EDU-006`)*
  - `EDU-07` **Seleda Magazine List** (`/edu/magazines`, `EduMagazinesListScreen`) — *Status: Captured and verified (`EDU-007`)*
  - `EDU-08` **Assignments** (`/edu/assignments`, `EduAssignmentsScreen`) — *Status: Captured and verified (`EDU-008`)*
  - `EDU-09` **Announcements** (`/edu/announcements`, `EduAnnouncementsScreen`) — *Status: Captured and verified (`EDU-009`)*
  - `EDU-10` **Report Card** (`/edu/report-card`, `EduReportCardScreen`) — *Status: Captured and verified (`EDU-010`)*
  - `EDU-11` **Certificates** (`/edu/certificates`, `EduCertificatesScreen`) — *Status: Captured and verified (`EDU-011`)*
  - `EDU-12` **Retakes** (`/edu/retakes`, `EduRetakesScreen`) — *Status: Captured and verified (`EDU-012`)*
  - `EDU-13` **My Scores & Activity** (`/edu/my-scores`, `EduStudentScoresView`) — *Status: Captured and verified (`EDU-013`)*
  - `EDU-14` **Student Services & Complaints** (`/edu/services`, `EduSelfServiceScreen`) — *Status: Captured and verified (`EDU-014`)*
  - `EDU-15` **Teacher Course Detail** (`/edu/course/:id`, `EduCourseScreen`) — *Status: Captured and verified (`EDU-015`)*
  - `EDU-16` **Learn Catalog** (`/edu/learn`, `EduLearnScreen`) — *Status: Captured and verified (`EDU-016`)*
  - `EDU-17` **Class Registration** (`/edu/register`, `EduRegisterScreen`) — *Status: Captured and verified (`EDU-017`)*
- **Feature: Education Administration (`EADM`)**
  - `EADM-01`..`EADM-20`: **Education Admin Panel**, **Courses**, **Manage Classes**, **Learning Content**, **Materials**, **Registrations**, **Attendance Dashboard**, **Scores & Activity**, **Canonical Grades**, **Book Catalog**, **Quizzes**, **Magazines**, **Progression Settings**, **Academic Calendar**, **Review Queue**, **Library Requests**, **Library Circulation**, **Subject Form**, **Unit Editor**, **Lesson Editor** — *All 20 captured and verified (`EADM-001`–`EADM-020`)*

## 6. Attendance, Programs & Special Services (`ATT`, `PRG`, `WED`)
- `ATT-01` **My Attendance Calendar** (`/settings/attendance`) — *Captured (`ATT-001`)*
- `ATT-02` **Admin Attendance Management** (`/admin/attendance`) — *Captured (`ATT-002`)*
- `ATT-03` **Permission Requests** (`/admin/permissions`) — *Captured (`ATT-003`)*
- `ATT-04` **Attendance Corrections** (`/admin/attendance/corrections`) — *Captured (`ATT-004`)*
- `ATT-05` **Attendance Signature Policy** (`/admin/attendance/rules`) — *Captured (`ATT-005`)*
- `ATT-06` **Attendance Conflicts** (`/admin/attendance/conflicts`) — *Captured (`ATT-006`)*
- `PRG-01` **Programs List** (`/programs`) — *Captured (`PRG-001`)*
- `PRG-02` **Unified Ethiopian Calendar** (`/programs/calendar`) — *Captured (`PRG-002`)*
- `PRG-03` **Program Categories Admin** (`/admin/program-categories`) — *Captured (`PRG-003`)*
- `PRG-04` **Programs Admin** (`/admin/programs`) — *Captured (`PRG-004`)*
- `PRG-05` **Program Editor** (`/admin/programs/edit/:id`) — *Captured (`PRG-005`)*
- `WED-01` **Wedding Mezmur Services** (`/admin/weddings`) — *Captured (`WED-001`)*

## 7. Finance, Inventory & Property (`FIN`, `INV`)
- `FIN-01` **My Payments & Receipts** (`/settings/payments`) — *Captured (`FIN-001`)*
- `FIN-02` **My Borrowings** (`/settings/borrowings`) — *Captured (`FIN-002`)*
- `FIN-03` **Admin Contributions Analytics** (`/admin/payments`) — *Captured (`FIN-003`)*
- `FIN-04` **Admin Receipt Review** (`/admin/receipt-review`) — *Captured (`FIN-004`)*
- `FIN-05` **Admin Fines Ledger** (`/admin/fines`) — *Captured (`FIN-005`)*
- `INV-01`..`INV-09`: **Inventory Dashboard**, **Items**, **Tracked Assets**, **Stock Movements**, **Borrowings Admin**, **Issue Borrowing**, **Bulk Borrowing**, **Property Requests**, **Direct Borrowing Policy** — *All 9 captured and verified (`INV-001`–`INV-009`)*

## 8. Communication, Notifications, Reports & System Admin (`COM`, `NTF`, `RPT`, `ADM`, `SYS`)
- `COM-01` **Chat List** (`/settings/chat`) — *Captured (`COM-001`)*
- `COM-02` **Department Chat Room** (`/settings/chat/:id`) — *Captured (`COM-002`)*
- `COM-03` **Admin Chat Supervision** (`/admin/chat`) — *Captured (`COM-003`)*
- `NTF-01` **Notifications Inbox** (`/notifications`) — *Captured (`NTF-001`)*
- `NTF-02` **Send Notification** (`/admin/notify`) — *Captured (`NTF-002`)*
- `NTF-03` **Notification Health** (`/admin/notification-health`) — *Captured (`NTF-003`)*
- `RPT-01`..`RPT-03`: **Reports**, **Audit Logs**, **Activity Logs** — *All 3 captured (`RPT-001`–`RPT-003`)*
- `ADM-01`..`ADM-06`: **Admin Home**, **Holiday Selections**, **Ads Admin**, **Pages Admin**, **Guidance Admin**, **Page Editor** — *All 6 captured (`ADM-001`–`ADM-006`)*
- `SYS-01`..`SYS-04`: **System Settings**, **App Releases**, **Diagnostics** *(loading state)*, **Media Migration** — *Captured (`SYS-001`–`SYS-004`)*

## 9. Settings, Account, Projects, Sinksar & Support (`SET`, `ACC`, `OTH`, `SNK`, `HLP`)
- `SET-01`..`SET-06`: **Settings Main**, **Notification Settings**, **Download Settings**, **Preferred Categories**, **Reminders**, **About** — *All captured (`SET-001`–`SET-006`)*
- `ACC-01` **My Data & QR Card** (`/settings/me`) — *Blocked by `FLAG_SECURE`*
- `ACC-02` **Profile Edit** (`/settings/profile`) — *Blocked by `FLAG_SECURE`*
- `ACC-03` **Change PIN** (`/settings/password`) — *Captured (`ACC-003`)*
- `ACC-04` **Active Sessions** (`/settings/sessions`) — *Captured (`ACC-004`)*
- `OTH-01`..`OTH-03`: **Projects Home**, **My Tasks**, **Project Approvals** — *Captured (`OTH-001`–`OTH-003`)*
- `SNK-01`: **Daily Sinksar Reader** (`/sinksar`) — *Captured (`SNK-001`, `SNK-002`)*
- `HLP-01`..`HLP-03`: **Contextual Help**, **Guidance Center**, **Report a Problem** — *Captured (`HLP-001`–`HLP-003`)*
