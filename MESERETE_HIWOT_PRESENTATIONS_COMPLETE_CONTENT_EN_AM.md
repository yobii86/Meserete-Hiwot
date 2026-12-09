# Meserete Hiwot Super-App — Complete Presentation Text & Content Report (English & Amharic)

This report contains the complete, verbatim slide-by-slide text, headings, bullets, captions, footers, and speaker notes extracted directly from both official presentations:

1. `MESERETE_HIWOT_OFFICIAL_PRESENTATION.pptx` (English Version — 13 Slides)
2. `MESERETE_HIWOT_AMHARIC_OFFICIAL_PRESENTATION.pptx` (Amharic Version — 24 Slides)

---

## Part 1: English Official Presentation (13 Slides)
- **File:** `MESERETE_HIWOT_OFFICIAL_PRESENTATION.pptx`
- **Total Slides:** 13
- **Dimensions:** 10.00 × 5.625 in (16:9)

### Slide 1

**Slide Content:**
- Official Institutional Presentation
- Version 1.5.3 • Stage 1 Launch
- በስመ አብ ወወልድ ወመንፈስ ቅዱስ አሐዱ አምላክ አሜን!
- መሠረተ ሕይወት
- Meserete Hiwot
- Sunday School Super-App
- Debre Enqu St. Lideta Lemaryam Church
- Ethiopian Orthodox Tewahedo Church
- መሠረተ ሕይወት ሰንበት ትምህርት ቤት • Est. 1986 E.C.

---

### Slide 2

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Organizational Identity & Vision
- 1
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- መሠረተ ሕይወት — Institutional Identity
- Heritage: Founded in 1986 E.C. at Debre Enqu St. Lideta Lemaryam Church (EOTC).
- Mission: Nurturing spiritual growth, Orthodox hymns (Mezmur), and Sunday School service.
- Digital Identity: Built specifically for our church's structure—not a generic off-the-shelf education app.
- 02
- Vision & Purpose of the Super-App
- Preserve & Share: Safeguard sacred Mezmurs, lyrics, audio, and daily Sinksar commemorations offline.
- Unify Operations: Connect members, 7 departments, attendance, and property under one platform.
- Accountable Stewardship: Equip church leadership with audited reports, role-based access, and transparent records.

---

### Slide 3

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Why an Integrated Digital Platform?
- 2
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 03
- From Fragmented Records to One Unified Church Ecosystem
- The Challenge: Paper attendance rosters, scattered audio files, and disconnected spreadsheets slowed coordination.
- The Solution: One Flutter client (Android & Web PWA) powered by a Laravel REST API (753 API routes, 128 DB tables).
- Offline-First: SQLite local storage & background sync ensure worship and attendance work even without internet.
- 1. Worship & Mezmur
- Categories, LRC lyrics,
- background audio & offline
- 2. Members & Attendance
- QR ID, 7 departments,
- programs & alarms
- 3. Governance & Assets
- 78 RBAC permissions,
- inventory & 16 exports

---

### Slide 4

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Members, Departments & Permissions
- 3
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Member Profiles & Digital QR Identity
- Encrypted Profiles: Column-level encryption for sensitive member data, groups, and professions.
- Digital QR ID Card: Auto-generated Member ID with group prefix and offline QR card caching.
- Change Approvals: Members request profile updates; admins review and approve with full history.
- 02
- 7 Departments & 78 Granular Permissions
- Department Structure: 7 Sunday School departments with dedicated department admins & participation scores.
- Role-Based Access: 78 RBAC permissions, role tiers, and direct user grants/revocations.
- Bulk Onboarding: CSV/Excel bulk import for members, Mezmurs, and categories.
- Member Settings & Profile

---

### Slide 5

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Mezmur Library, Audio & Offline Access
- 4
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Sacred Mezmur Ecosystem — Online & Offline
- Library & Discovery: Hierarchical categories, search, Category of the Day, YouTube playback & public share links.
- Lyrics & Audio: Font-scaled & time-synced LRC lyrics (with admin LRC maker); background audio, queue, shuffle & sleep timer.
- Favorites & Offline: One-tap favorites and offline downloads (lyrics always; optional audio/cover in SQLite).
- Mezmur Home & Categories
- Category Tracklist & Downloads
- Branded Sign-In Experience

---

### Slide 6

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Attendance, Programs & Activities
- 5
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Ethiopian Calendar & Program Scheduling
- 13-Month Calendar: JDN-based Ethiopian calendar with recurring schedules & feast days.
- Program Alarms: Full-screen Android alarms & local reminders before sessions.
- Conflict Prevention: Overlap checks and occurrence overrides for special programs.
- 02
- Verified Attendance & Offline Capture
- Assigned Taker: HR assigns a single taker per occurrence; opens 15 min before start.
- QR & Digital Signature: QR scan or manual roster with mandatory signature & excuse requests.
- Offline Sync: Capture attendance offline and submit for HR conflict review.
- Verified Attendance Session Flow

---

### Slide 7

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Administration, Comms & Coordination
- 6
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Multi-Channel Internal Communication
- Notification Center: 8 in-app topics backed by FCM push, SMTP email, and Telegram bot linking.
- Targeted Broadcasts: Send announcements by role, group, or department with delivery health tracking.
- Guided Onboarding: Built-in interactive tours and bilingual guidance manuals (2,715 UI keys).
- 02
- Department Coordination & Church Life
- Projects & Chat: Department tasks, budgets, expenses, recognitions, and group/private chat.
- Choir & Holidays: 5-component holiday Mezmur selection, reviews, and wedding choir eligibility.
- Daily Sinksar: Ethiopian Orthodox Synaxarium commemorations, audio narration & Android widgets.
- Live Admin Control Center

---

### Slide 8

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Sunday School Education (Stage 2)
- 7
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Implemented in Source (248 /edu API Routes)
- Structured Curriculum: Academic years, terms, Grades 1–12 canonical structure & exclusive enrollment.
- Lessons & Assessments: Subjects, units, lessons, quizzes with attempt limits, assignments & marks hub.
- Seleda Magazine: Digital Sunday School magazine and direct course materials.
- 02
- Stage 1 Policy vs. Stage 2 Launch (Transparent Status)
- Stage 1 Direction: Education UX is intentionally hidden in Stage 1 to focus on core worship & attendance.
- Stage 2 Activation: Will enable full student/teacher academic workflows after Stage 1 stabilization.
- Planned Additions: Course pass/fail outcomes, online retake exam UI & printable PDF certificates.
- Education Lesson UI (Stage 2)

---

### Slide 9

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Church Property & Inventory
- 8
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Books Library & General Items Separation
- Independent Book Library: Dedicated books table, LIB-xxx copy circulation & encrypted digital book vault.
- General Inventory: Tracks church equipment and supplies separately with borrowing & return policies.
- Offline Borrowing: Supports offline borrowing/return sync for field inventory management.
- 02
- Department Requests & Pre-Launch Audit
- Department Requests: Structured request, review, approval, issue, and return workflow.
- P0–P3 Audit Complete: Comprehensive inventory/fine audit & P0–P3 remediation ready for sign-off.
- Next Enhancements: Quantity vs. individual asset tracking (GI/GA codes) & fine payment ledger.
- Property Request & Issue Workflow

---

### Slide 10

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Reports, Security & Data Integrity
- 9
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Audited Reporting & Accountability
- 16 Export Kinds: PDF, XLSX & CSV exports across members, attendance, borrowings & departments.
- Full Audit Trail: Immutable audit logs and activity logs for all administrative actions.
- Filtered Integrity: Role-scoped and filter-verified reporting for leadership oversight.
- 02
- Enterprise-Grade Security & Encryption
- Auth & Device Trust: PIN lockout (5 tries → 15m), rotating refresh tokens & single trusted member device.
- At-Rest & App Lock: Column-level DB encryption, biometric lock & Android FLAG_SECURE protection.
- Sealed Offline Queue: AES-256-GCM sealed sync queue preserves pending actions safely.
- Verified System Architecture

---

### Slide 11

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Mobile & Web Platform Experience
- 10
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Unified Flutter Experience Across Android & Web
- Cross-Platform: Single Flutter codebase powering Android APK (com.mezmur.zelideta) and Web PWA (CanvasKit).
- Bilingual & Accessible: 2,715 Amharic/English localization keys, light & dark themes, and font scaling.
- Release Transparency: Android & Web active; iOS project configured in source (build/release pending verification).
- Mobile Sign-In
- Admin Control Center
- Client-Server & Sync Topology

---

### Slide 12

**Slide Content:**
- መሠረተ ሕይወት
- Super-App • v1.5.3
- Benefits & Official Launch Vision
- 11
- Debre Enqu St. Lideta Lemaryam Church • EOTC
- 01
- Tangible Benefits for Every Church Stakeholder
- Members: Offline Mezmur lyrics/audio, digital QR ID, program alarms & daily Sinksar.
- Teachers & Dept. Leads: Clear schedules, verified attendance, project/chat tools & Stage 2 curriculum.
- Church Leadership: 78-permission governance, 16 audited reports & transparent property stewardship.
- 02
- Stage 1 Official Launch & Future Development Roadmap
- Stage 1 Launch (Now): Auth, Members, Mezmur, Offline Pack, Programs/Attendance & Admin Comms (320 Flutter tests passing).
- Stage 2 (Planned): Activate Education UX, printable certificates & online retake exams.
- Infrastructure Roadmap: Automated cron job scheduling (mz:jobs), CI/CD backups & verified iOS release.

---

### Slide 13

**Slide Content:**
- ወስብሐት ለእግዚአብሔር
- መሠረተ ሕይወት ሰንበት ትምህርት ቤት • ደብረ ዕንቁ ቅድስት ልደታ ለማርያም ቤተ ክርስቲያን

---

## Part 2: Amharic Official Presentation (24 Slides)
- **File:** `MESERETE_HIWOT_AMHARIC_OFFICIAL_PRESENTATION.pptx`
- **Total Slides:** 24
- **Dimensions:** 10.00 × 5.625 in (16:9)

### Slide 1

**Slide Content:**
- ተቋማዊ የምረቃ ገለጻ
- ሥሪት 1.5.3 • 1986 ዓ.ም.
- በስመ አብ ወወልድ ወመንፈስ ቅዱስ አሐዱ አምላክ አሜን!
- መሠረተ ሕይወት
- የእሑድ ትምህርት ቤት ዲጂታል ሱፐር አፕ
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን
- የኢትዮጵያ ኦርቶዶክስ ተዋሕዶ ቤተክርስቲያን
- መሠረተ ሕይወት ሰንበት ትምህርት ቤት • ተመሠረተ 1986 ዓ.ም.

**Speaker Notes:**
> በስመ አብ ወወልድ ወመንፈስ ቅዱስ አሐዱ አምላክ አሜን። ክቡራን የቤተክርስቲያን አባቶች፣ የሰንበት ትምህርት ቤት አመራሮች፣ መምህራን፣ አገልጋዮችና ምዕመናን፤ ዛሬ የደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን መሠረተ ሕይወት ሰንበት ትምህርት ቤት የዲጂታል ሱፐር አፕ (መሠረተ ሕይወት) ተቋማዊ መድረክን በይፋ እናቀርብላችኋለን።

---

### Slide 2

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የፕሮጀክቱ መግቢያ
- 2
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- መሠረተ ሕይወት ዲጂታል ሱፐር አፕ ምንድን ነው?
- ተቋማዊ መድረክ፦ ለደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን መሠረተ ሕይወት ሰንበት ትምህርት ቤት በተለይ የተዘጋጀ የተቀናጀ መተግበሪያ ነው።
- ሁለገብ አገልግሎት፦ መዝሙርን፣ የእሑድ ትምህርትን፣ የአባላት መዝገብን፣ ፕሮግራሞችን፣ መገኘትን፣ ንብረትንና ቤተ መጻሕፍትን በአንድ ሥርዓት ያገናኛል።
- ተደራሽነት፦ በሞባይል (አንድሮይድ) እና በድረ-ገጽ (ዌብ) በአማርኛና በእንግሊዝኛ ቋንቋዎች እንዲሠራ ተደርጎ የተገነባ ነው።
- 02
- ለምን ተዘጋጀ? — የሚፈታው ተቋማዊ ፍላጎት
- የቤተክርስቲያን ልዩ ሥርዓት፦ የሰንበት ትምህርት ቤቱን መንፈሳዊ ትምህርት፣ የኢትዮጵያ 13 ወራት የዘመን አቆጣጠርና የክፍላት አወቃቀር ያከበረ ነው።
- ከተራ የትምህርት መተግበሪያ ልዩነቱ፦ ለትምህርት ብቻ ሳይሆን ለዝማሬ፣ ለስንክሳር፣ ለክፍላት ቅንጅትና ለንብረት ቁጥጥር ሙሉ ድጋፍ ይሰጣል።
- የመረጃ ቀጣይነት፦ የአገልጋዮች መቀያየር ቢኖርም የሰንበት ትምህርት ቤቱ ታሪክና መዝገብ በአስተማማኝ መልኩ እንዲጠበቅ ያደርጋል።

**Speaker Notes:**
> ይህ መተግበሪያ ከውጭ የተገዛ ወይም ለሌላ ተቋም የተሠራ አይደለም። የመሠረተ ሕይወት ሰንበት ትምህርት ቤትን እውነተኛ የአገልግሎት ፍላጎት፣ የ13 ወራት ቀመር፣ ስንክሳር፣ መዝሙርና የመምሪያዎችን አሠራር መሠረት አድርጎ የተገነባ ተቋማዊ ሥርዓት ነው።

---

### Slide 3

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- ራዕይ፣ ተልዕኮና ዓላማ
- 3
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- ራዕይና ተልዕኮ — መንፈሳዊ አገልግሎትን በቴክኖሎጂ ማጠናከር
- ራዕይ፦ የቤተክርስቲያናችንን መንፈሳዊ ቅርስ፣ ትምህርትና አስተዳደር በዘመናዊ፣ ግልጽና ተጠያቂነት ባለው ዲጂታል ሥርዓት ማስተሳሰር።
- ተልዕኮ፦ ምዕመናንና ተማሪዎች መዝሙርንና ትምህርተ ሃይማኖትን በቀላሉ እንዲያገኙ ማድረግ፤ አመራሩም በትክክለኛ መረጃ እንዲወስን ማገዝ።
- 1. ቅርስን መጠበቅ
- የመዝሙር ግጥሞችን፣ የድምፅ ቅጂዎችንና የትምህርት መጻሕፍትን ሳይጠፉ ለትውልድ ማቆየት።
- 2. አገልግሎትን ማቀናጀት
- አባላትን፣ መምህራንን፣ መምሪያዎችንና ፕሮግራሞችን በአንድ የጋራ መድረክ ማገናኘት።
- 3. ተጠያቂነትን ማጎልበት
- በግልጽ ፈቃድ፣ በንብረት ቁጥጥርና በተረጋገጡ ሪፖርቶች መልካም አስተዳደርን ማስፈን።

**Speaker Notes:**
> የረዥም ጊዜ ራዕያችን ቴክኖሎጂን ለመንፈሳዊ አገልግሎት አጋዥ ማድረግ ነው። ቅርስን በመጠበቅ፣ ክፍላትን በማቀናጀትና በአስተዳደር ውስጥ ግልጽነትን በማምጣት ለቤተክርስቲያን ዘላቂ እሴት እንፈጥራለን።

---

### Slide 4

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የዲጂታል ለውጥ አስፈላጊነት
- 4
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- ያለ ዲጂታል ሥርዓት የሚያጋጥሙ ነባራዊ ተግዳሮቶች
- የተበታተኑ መዝገቦች፦ የአባላት ዝርዝር፣ የመገኘት ቁጥጥርና የንብረት መረጃ በወረቀትና በተለያዩ ፋይሎች መያዙ ለመጥፋት ያጋልጣል።
- የግንኙነት ክፍተት፦ የፕሮግራም ለውጦችና መመሪያዎች ለሁሉም አባላት በወቅቱና በተደራጀ መንገድ አለመድረሳቸው።
- የውሳኔ አሰጣጥ መዘግየት፦ የተማሪዎችን ውጤት፣ የመገኘት ታሪክና የንብረት ሁኔታ አጠቃሎ ሪፖርት ለማውጣት ከፍተኛ ጊዜ መውሰዱ።
- 02
- የተቀናጀ ዲጂታል መድረክ የሚያመጣው ለውጥ
- አንድ የተማከለ የመረጃ ቋት፦ ሁሉም መረጃ በአንድ ቦታ ስለሚቀመጥ መደጋገምንና የመረጃ መዛባትን ያስቀራል።
- ከኢንተርኔት ውጭ መሥራት፦ በቤተክርስቲያን ግቢ ኢንተርኔት ቢቋረጥ እንኳ መዝሙር ማንበብና መገኘት መመዝገብ ይቻላል፤ ሲመለስ ይላካል።
- ፈጣን ሪፖርትና ግልጽነት፦ አመራሩ በአንድ ጠቅታ ትክክለኛ ሪፖርቶችን በፒዲኤፍና በኤክሴል አውጥቶ መመልከት ይችላል።

**Speaker Notes:**
> ወረቀትና የተበታተኑ ፋይሎች ለአገልግሎታችን ፈተና ሆነው ቆይተዋል። ይህ መድረክ የመረጃ መጥፋትን በማስቀረት፣ ከኢንተርኔት ውጭም እንዲሠራ በመደረጉ በእውነተኛ የቤተክርስቲያን ሁኔታ ውስጥ ተግባራዊ ለውጥ ያመጣል።

---

### Slide 5

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የአባላት አስተዳደር
- 5
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የአባላት ምዝገባ፣ መለያና የመረጃ ጥበቃ
- ችግሩና መፍትሔው፦ የአባላት መረጃ መበታተንን ለመቅረፍ እያንዳንዱ አባል በምድብ ቅድመ-ቅጥያ የተደገፈ ልዩ መለያ ቁጥርና ዲጂታል የQR መታወቂያ ካርድ ይኖረዋል።
- የግል መረጃ ምስጠራ፦ የአባላት ስልክ፣ አድራሻና የግል መረጃዎች በመረጃ ቋት ውስጥ በልዩ ምስጠራ (Column Encryption) ተጠብቀው ይቀመጣሉ።
- 02
- የመምሪያ ትስስር፣ የሙያ ዝርዝርና የመረጃ ማሻሻያ
- የመምሪያና የቡድን ትስስር፦ አባላት ከተመደቡባቸው የዕድሜ/የአገልግሎት ቡድኖች፣ መምሪያዎችና የሙያ ዘርፎች ጋር በግልጽ ይተሳሰራሉ።
- ቁጥጥር የሚደረግበት ማሻሻያ፦ አባላት የመረጃ ለውጥ ሲጠይቁ የሰው ኃይል ክፍል አረጋግጦ ያጸድቃል፤ የለውጥ ታሪኩም በሙሉ ይመዘገባል።
- ተጠቃሚዎች፦ አባላት ትክክለኛ መታወቂያ ያገኛሉ፤ አመራሩም በመምሪያና በቡድን የተደራጀ መዝገብ ያገኛል።
- የአባል መገለጫና ቅንብሮች ገጽ

**Speaker Notes:**
> በአባላት አስተዳደር ውስጥ እያንዳንዱ አባል በስልክ ወይም በኢሜይል ተመዝግቦ፣ ልዩ የአባልነት ቁጥርና ዲጂታል QR መታወቂያ ያገኛል። ይህ መታወቂያ ከኢንተርኔት ውጭም በስልኩ ላይ ስለሚቀመጥ በመገኘት ቁጥጥርና በቤተ መጻሕፍት አገልግሎት ይረዳል።

---

### Slide 6

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የተጠቃሚዎች ሚናና ፈቃድ አስተዳደር
- 6
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- 78 የተዘረዘሩ የአሠራር ፈቃዶች (RBAC)
- ችግሩና መፍትሔው፦ በአንድ ሥርዓት ውስጥ ሁሉም ሰው ሁሉንም መረጃ ማየት የለበትም። መድረኩ 78 የተለያዩ የሥራ ፈቃዶችን በየደረጃው ይቆጣጠራል።
- የሚና ደረጃዎች፦ ከተራ አባል እስከ መምሪያ አስተዳዳሪ፣ ከመምህር እስከ ከፍተኛ አመራር (Super Admin) ድረስ ግልጽ የሥልጣን ወሰን ተዘርግቷል።
- 02
- ቀጥታ ፈቃድ፣ ክልከላና የተግባር ተጠያቂነት
- ተለዋዋጭ የፈቃድ አሰጣጥ፦ ለአንድ አገልጋይ ከሚናው በተጨማሪ ልዩ ፈቃድ መስጠት ወይም የተወሰነ ተግባርን መገደብ ይቻላል።
- የተግባር መዝገብ (Audit Log)፦ ማንኛውም አስተዳደራዊ ለውጥ (ፈቃድ መስጠት፣ መረጃ ማሻሻል፣ ማጽደቅ) ከነሰዓቱና ከነአድራጊው ይመዘገባል።
- ተቋማዊ እሴት፦ የቤተክርስቲያን ሚስጥራዊነትን ይጠብቃል፤ በአገልጋዮች መካከል ግልጽ ተጠያቂነትን ያሰፍናል።
- የአስተዳደር ማዕከል (Admin Dashboard)

**Speaker Notes:**
> በ78 የተዘረዘሩ ፈቃዶች አማካኝነት እያንዳንዱ አስተዳዳሪ፣ መምህር፣ የንብረት ኃላፊ ወይም የሰው ኃይል ባለሙያ የራሱን ሥራ ብቻ እንዲያከናውን ተደርጓል። ማን ምን እንደሠራ በAudit Log ስለሚመዘገብ ተቋማዊ ኃላፊነትን ያጠናክራል።

---

### Slide 7

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የመዝሙር አገልግሎት
- 7
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የተደራጀ የመዝሙር ቤተ-መዛግብት — በመስመር ላይና ከኢንተርኔት ውጭ
- ምድቦችና ንዑስ ምድቦች፦ መዝሙራት በበዓላት፣ በቅዱሳንና በርዕሰ ጉዳዮች በተዋረድ ተመድበው በቀላሉ ይፈለጋሉ፤ የዕለቱ ምድብም ይቀርባል።
- ግጥምና የድምፅ ቅጂ፦ የመዝሙር ግጥም በፊደል መጠን ማስተካከያና ከድምፅ ጋር የተቀናጀ (LRC) ሆኖ ይቀርባል፤ የድምፅ ማጫወቻ ከበስተጀርባ ይሠራል።
- ተወዳጆችና ከመስመር ውጭ፦ አባላት የሚወዷቸውን መዝሙሮች ለይተው ማስቀመጥና ግጥሙን (በምርጫም ድምፁን) በማውረድ ያለ ኢንተርኔት መጠቀም ይችላሉ።
- የመዝሙር መነሻና ምድቦች
- የምድብ ዝርዝርና ማውረጃ
- የመግቢያ ገጽ

**Speaker Notes:**
> የመዝሙር አገልግሎት የሰንበት ትምህርት ቤታችን ዋና መንፈሳዊ ምግብ ነው። አባላት ትክክለኛ ግጥምና ዜማ እንዲያገኙ፣ የድምፅ ቅጂውን በስልካቸው አውርደው ያለ ኢንተርኔት እንዲያጠኑና በዩቲዩብ ወይም በማጋሪያ ሊንክ እንዲጠቀሙ ያስችላል።

---

### Slide 8

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የመዝሙርና የጥበባት አገልግሎት
- 8
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የበዓላት መዝሙር ምርጫና የዝማሬ ዝግጅት
- ችግሩና መፍትሔው፦ ለታላላቅ በዓላት የሚዘመሩ መዝሙሮችን የመምረጥና የማጽደቅ ሂደትን ከግምት ወደ የተደራጀ የ5-ክፍል መስፈርት ያሸጋግራል።
- የግምገማና የማጽደቅ ሂደት፦ መዝሙራት ተመዝነው፣ በክፍሉ ተገምግመው፣ የፈተና ውጤት ተካቶባቸውና ጸድቀው ለአባላት ይታተማሉ።
- 02
- የመዘምራን ብቁነት፣ የጋብቻ አገልግሎትና ይዘት
- የዕለት ተዕለት የመዘምራን ክትትል፦ የዘማሪያንን የአገልግሎት ብቁነትና የሠርግ መዝሙር አገልግሎት ምዝገባን በሥርዓት ያስተዳድራል።
- የLRC ማዘጋጃና ይዘት አስተዳደር፦ የክፍሉ አገልጋዮች የመዝሙር ግጥምን ከድምፅ ሰዓት ጋር (LRC) አቀናጅተው በረቂቅ አዘጋጅተው ማተም ይችላሉ።
- ተቋማዊ እሴት፦ የመዝሙርና ጥበባት ክፍል ሥራን በፍትሐዊነት፣ በጥራትና በሥርዓት እንዲመራ ያግዛል።
- የበዓላት መዝሙር ምርጫ ሂደት

**Speaker Notes:**
> መድረኩ ለመዝሙርና ጥበባት ክፍል የበዓላት መዝሙር ምርጫ ሥርዓትን፣ የዘማሪያን ብቁነት ክትትልን፣ የሠርግ መዝሙር አገልግሎትን እና የድምፅ-ግጥም (LRC) ማዘጋጃ መሣሪያን አካትቶ ይዟል።

---

### Slide 9

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የእሑድ ትምህርት አስተዳደር (1/2)
- 9
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የትምህርት ዘመን፣ ክፍሎችና ሥርዓተ ትምህርት
- ችግሩና መፍትሔው፦ የሰንበት ትምህርት ቤቱን ከ1ኛ እስከ 12ኛ ክፍል ያለውን ትምህርት፣ የትምህርት ዘመንና መንፈቀ-ዓመት በአንድ ዲጂታል መዋቅር ያደራጃል።
- የይዘት ተዋረድ፦ ትምህርቶች በምድብ → በትምህርት ዓይነት → በምዕራፍ → በትምህርት ክፍል ተደራጅተው ከድምፅና ከPDF ማስታወሻ ጋር ይቀርባሉ።
- 02
- የተማሪዎች ምዝገባና መምህራን ድጋፍ
- የክፍል ምደባና መምህራን፦ ተማሪዎች በአንድ የትምህርት ዘመን በአንድ ክፍል ብቻ እንዲመዘገቡ ቁጥጥር ያደርጋል፤ ለመምህራን የክፍል መርሐ-ግብር ይሰጣል።
- የሰሌዳ መጽሔትና ቅሬታ፦ የሰንበት ትምህርት ቤቱን የሰሌዳ መጽሔት፣ የተማሪዎች ጥያቄዎችንና የአስተዳደር መልዕክቶችን ያካትታል።
- የአሁኑ ሁኔታ (በግልጽ)፦ የትምህርት ክፍሉ በ248 የAPI መስመሮች በኮድ ተገንብቷል፤ ነገር ግን ሙሉ የተጠቃሚ አገልግሎት ለመስጠት የመጨረሻ ዝግጅት ላይ ነው።
- የትምህርት ንባብና ማስታወሻ ገጽ

**Speaker Notes:**
> የእሑድ ትምህርት አስተዳደር ከ1ኛ እስከ 12ኛ ክፍል ያለውን ሥርዓተ ትምህርት፣ ትምህርታዊ ጽሑፎችንና መምህራንን ያገናኛል። በኮድ ደረጃ ሰፊ ግንባታ የተከናወነለት ቢሆንም በአጠቃቀም ደረጃ ቀስ በቀስ የሚከፈት መሆኑን በግልጽ እናሳውቃለን።

---

### Slide 10

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የእሑድ ትምህርት አስተዳደር (2/2)
- 10
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የቤት ሥራ፣ ፈተናዎችና የውጤት አመዘጋገብ
- የቤት ሥራና ፈተና፦ መምህራን የቤት ሥራና የፈተና ሙከራ ገደብ ያላቸውን ጥያቄዎች (Quizzes) ማዘጋጀትና ማረም ይችላሉ።
- የውጤት ማዕከል (Marks Hub)፦ የፈተናና የክፍል ሥራ ውጤቶች በተደራጀ የማጽደቅ ሂደት (Workflow) ተመዝግበው ይቀመጣሉ።
- 02
- የትምህርት ሪፖርትና ያልተጠናቀቁ ክፍሎች
- የሂደት ክትትል፦ የተማሪዎችን የንባብ፣ የፈተናና የውጤት እድገት በየመንፈቀ-ዓመቱ መከታተል ያስችላል።
- ገና ያልተጠናቀቁ (በግልጽ)፦ የማለፊያ ነጥብ መወሰኛ፣ የድጋሚ ፈተና (Retake) ገጽ እና የሚታተም የምስክር ወረቀት (Certificate) በቀጣይ የሚጠናቀቁ ናቸው።
- ተጠቃሚዎች፦ መምህራን፣ ተማሪዎችና የትምህርት ክፍል አስተዳዳሪዎች።
- የውጤት አመዘጋገብና ማጽደቅ ሂደት

**Speaker Notes:**
> የቤት ሥራና የውጤት መመዝገቢያ ክፍሎች በመሠረቱ የተገነቡ ሲሆን፣ የሚታተም የምስክር ወረቀትና የድጋሚ ፈተና ገጽ በአመራር ውሳኔ መሠረት በቀጣይ የሚጠናቀቁ መሆናቸውን በታማኝነት እንገልጻለን።

---

### Slide 11

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የፕሮግራምና የክንውን አስተዳደር
- 11
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- በኢትዮጵያ 13 ወራት ቀመር የተገነባ መርሐ-ግብር
- ተለዋዋጭ የፕሮግራም ዝግጅት፦ አንድ ጊዜ የሚካሄዱ፣ ሳምንታዊ፣ ወርሐዊ፣ በወር ሁለት ጊዜ የሚደረጉ ወይም የበዓላት ፕሮግራሞችን በቀላሉ መፍጠር ይቻላል።
- የግጭት መከላከያና ማስተካከያ፦ ሁለት ፕሮግራሞች በተመሳሳይ ሰዓት እንዳይጋጩ ያረጋግጣል፤ የአንድ ቀን ፕሮግራምንም ለብቻ ማስተካከል (Override) ያስችላል።
- ለማን ይጠቅማል?፦ የፕሮግራም ክፍል፣ መምሪያዎችና ሁሉም የሰንበት ትምህርት ቤት አባላት ትክክለኛ መርሐ-ግብር እንዲያውቁ ይረዳል።
- 02
- ሙሉ-ስክሪን የስልክ ማንቂያ (Alarm) እና ማሳሰቢያዎች
- ችግሩና መፍትሔው፦ አባላት ፕሮግራምን በመርሳት እንዳይቀሩ መተግበሪያው ከፕሮግራሙ በፊት በአንድሮይድ ስልክ ላይ ሙሉ-ስክሪን ማንቂያና ማሳሰቢያ ይልካል።
- የግል ፕሮግራም መከታተያ፦ እያንዳንዱ አባል መጪ ፕሮግራሞችን፣ ያለፉትንና የራሱን የተሳትፎ ሁኔታ በቀላሉ መመልከት ይችላል።
- ተቋማዊ እሴት፦ በሰዓት መገኘትን ያበረታታል፤ የክንውኖችን ሥርዓታዊነት ከፍ ያደርጋል።

**Speaker Notes:**
> የፕሮግራም ክፍሉ በ13 ወራት የኢትዮጵያ ቀን መቁጠሪያ መሠረት ሳምንታዊና የበዓል ፕሮግራሞችን ያዘጋጃል። አባላት ሰዓት እንዳያሳልፉም ሙሉ-ስክሪን ማንቂያ በስልካቸው ላይ እንዲደርሳቸው ተደርጓል።

---

### Slide 12

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የተሳትፎና የመገኘት መዝገብ
- 12
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የተረጋገጠ የመገኘት ቁጥጥር (Attendance)
- ችግሩና መፍትሔው፦ የወረቀት ስም ጥሪ ስህተትንና መዘግየትን ለመቅረፍ የሰው ኃይል ክፍል ለእያንዳንዱ ፕሮግራም አንድ ተጠሪ መዝጋቢ ይመድባል።
- QR እና ዲጂታል ፊርማ፦ መዝጋቢው ፕሮግራሙ ከመጀመሩ 15 ደቂቃ በፊት ከፍቶ በQR ካርድ ወይም በስም ዝርዝር ከአስገዳጅ ዲጂታል ፊርማ ጋር ይመዘግባል።
- 02
- የፈቃድ ጥያቄ፣ ከመስመር ውጭ መመዝገብና ግጭት
- የመቅረት ፈቃድ ጥያቄ፦ አባላት በወር/በሩብ ዓመት ገደብ ውስጥ የይቅርታ/ፈቃድ ጥያቄ ማቅረብና አስተዳደሩም ማጽደቅ ይችላል።
- ከኢንተርኔት ውጭና የHR ማጣሪያ፦ ኢንተርኔት ባይኖርም መገኘት ተመዝግቦ ይቆያል፤ ሲላክ ግጭት ካለ በሰው ኃይል ክፍል ይጣራል።
- ተቋማዊ እሴት፦ ትክክለኛ የተሳትፎ ታሪክን፣ ግልጽ ሪፖርትንና በአገልግሎት ላይ ተጠያቂነትን ይፈጥራል።
- የተረጋገጠ የመገኘት ምዝገባ ሂደት

**Speaker Notes:**
> የመገኘት መዝገብ በQR ስካንና በዲጂታል ፊርማ የተደገፈ ነው። ኢንተርኔት በሌለበትም በመዝጋቢው ስልክ ተይዞ በኋላ ወደ ዋናው ቋት ሲላክ ግጭት እንዳይኖር በሰው ኃይል ክፍል ይገመገማል።

---

### Slide 13

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የመምሪያዎችና ድርጅታዊ ቅንጅት
- 13
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- 7 መምሪያዎች፣ አመራሮችና የሥራ ቅንጅት
- የተደራጀ የመምሪያ መዋቅር፦ የሰንበት ትምህርት ቤቱ 7 መምሪያዎች የራሳቸው ኃላፊዎች፣ አባላት፣ ወርሐዊ የተሳትፎ ነጥብና የንብረት መለያ አላቸው።
- ችግሩና መፍትሔው፦ መምሪያዎች ተነጣጥለው ከመሥራት ይልቅ ተግባራቸውን፣ መርሐ-ግብራቸውንና የሰው ኃይላቸውን በአንድ መድረክ እንዲያቀናጁ ያደርጋል።
- 02
- የፕሮጀክት አስተዳደር፣ በጀትና የክፍል ውይይት
- ፕሮጀክቶችና በጀት፦ መምሪያዎች ፕሮጀክቶችን፣ ተግባራትን፣ የበጀት ጥያቄዎችንና ወጪዎችን በሥርዓት መምራትና መመዝገብ ይችላሉ።
- የመምሪያ ውይይትና ምስጋና፦ የቡድንና የግል ውይይት (Chat)፣ የአገልጋዮች እውቅና/ምስጋና (Recognitions) በመድረኩ ተካቷል።
- ማሳሰቢያ፦ ሁሉም መምሪያዎች በአሁኑ ጊዜ ሙሉ በሙሉ እየተጠቀሙበት አይደለም፤ መድረኩ ግን ለመምሪያ ቅንጅት ዝግጁ ሆኖ ተገንብቷል።
- የመምሪያ ፕሮጀክትና በጀት ሂደት

**Speaker Notes:**
> 7ቱ የሰንበት ትምህርት ቤቱ መምሪያዎች በፕሮጀክት፣ በበጀትና በውስጥ ውይይት እንዲቀናጁ ተገንብቷል። ሆኖም ሁሉም መምሪያዎች ገና ወደ ሙሉ የምርት አጠቃቀም ስላልገቡ በደረጃ የሚተገበር ይሆናል።

---

### Slide 14

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የውስጥ ግንኙነትና ማሳወቂያ
- 14
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- ሁለገብ የመልዕክት ማሰራጫ (Notifications & Broadcasts)
- 8 የማሳወቂያ ርዕሶች፦ በመተግበሪያው ውስጥ በ8 የተለያዩ የአገልግሎት ዘርፎች የተመደበ የማሳወቂያ ማዕከል (Notification Center) አለው።
- በርካታ የማድረሻ መንገዶች፦ የስልክ Push ማሳወቂያ (FCM)፣ ኢሜይል (SMTP) እና ከቴሌግራም ቦት ጋር የተሳሰረ መልዕክትን ይደግፋል።
- የታለመ መልዕክት (Targeting)፦ አመራሩ መልዕክቶችን ለሁሉም፣ ለተወሰነ መምሪያ፣ ለቡድን ወይም ለሚና ብቻ መርጦ መላክ ይችላል።
- 02
- የአሰራር ጤንነት ክትትል፣ መመሪያዎችና ስንክሳር
- የመልዕክት አድራሻ ጤንነት፦ የተላኩ ማሳወቂያዎች በትክክል መድረሳቸውን አስተዳዳሪዎች በልዩ መከታተያ ገጽ ማረጋገጥ ይችላሉ።
- የተጠቃሚ መመሪያና ጉብኝት፦ አዲስ ተጠቃሚዎች መተግበሪያውን በቀላሉ እንዲለምዱ በአማርኛ የተዘጋጀ የውስጥ ጉብኝት (Guided Tours) አካቷል።
- ዕለታዊ ስንክሳር፦ የዕለቱን የኢትዮጵያ ኦርቶዶክስ ተዋሕዶ ስንክሳር ንባብ፣ የድምፅ ትረካና የስልክ መነሻ ገጽ (Widget) ያቀርባል።

**Speaker Notes:**
> የውስጥ ግንኙነት ከመደበኛ ማስታወቂያ ባለፈ በPush፣ በኢሜይልና በቴሌግራም የተደገፈ ነው። በተጨማሪም ዕለታዊ ስንክሳርና ለአዲስ አባላት መተግበሪያውን የሚያስተዋውቅ Guided Tour አለው።

---

### Slide 15

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የንብረትና የእቃ አስተዳደር
- 15
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- አጠቃላይ የቤተክርስቲያን ንብረት vs የመጻሕፍት ቤተ-መጻሕፍት
- ግልጽ መለያየት፦ አጠቃላይ የቤተክርስቲያን እቃዎችና ንብረቶች (ፕሮጀክተር፣ ማይክሮፎን፣ ወንበር፣ የጽሕፈት መሣሪያ) ከመጻሕፍት ዝውውር ሙሉ በሙሉ ተለይተዋል።
- የውሰትና የመምሪያ ጥያቄ፦ አባላትና መምሪያዎች የንብረት ውሰት/ጥያቄ፣ ግምገማ፣ ማጽደቅ፣ መስጠትና መመለስ ሂደትን ያከናውናሉ።
- 02
- የቅድመ-ምርት ኦዲትና ቀጣይ ማሻሻያዎች (በግልጽ)
- የንብረት ክትትል ዓይነቶች፦ በብዛት የሚቆጠሩ እቃዎችን (Quantity) እና በተናጠል የሚቆጠሩ ንብረቶችን (Individual Assets) ለመለየት P0–P3 ኦዲትና ማሻሻያ ተሠርቷል።
- ያልተጠናቀቁ/በቀጣይ የሚጸድቁ፦ የቅጣት ክፍያ መዝገብ፣ የጉዳት ክፍያ እና አንዳንድ የንብረት ዝውውር ማሻሻያዎች የአስተዳደር ማጽደቅና የምርት ማረጋገጫ ይጠብቃሉ።
- የመምሪያ ንብረት ጥያቄና ውሰት ሂደት

**Speaker Notes:**
> አጠቃላይ የቤተክርስቲያን ንብረት አስተዳደር ከቤተ መጻሕፍት መጻሕፍት ዝውውር ተለይቶ ይሠራል። በዚህ ዘርፍ የP0–P3 ዝርዝር ኦዲትና ማሻሻያ የተከናወነ ሲሆን፣ ወደ ሙሉ የምርት አጠቃቀም ከመግባቱ በፊት የአስተዳደር ማጽደቅና ተጨማሪ ማጣራት ይጠብቃል።

---

### Slide 16

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የቤተ መጻሕፍትና የመጻሕፍት ዝውውር
- 16
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የመጻሕፍት ምዝገባና የእያንዳንዱ ቅጂ መለያ
- ችግሩና መፍትሔው፦ መጻሕፍት በተውሶ ሲወጡ መጥፋታቸውን ለመከላከል መጻሕፍት በራሳቸው ቋት (books) ተመዝግበው ለእያንዳንዱ ቅጂ ልዩ መለያ (LIB-xxx) ይሰጠዋል።
- ዲጂታል የመጻሕፍት ካዝና፦ ከአካላዊ ቅጂዎች በተጨማሪ ዲጂታል መጻሕፍት በምስጠራ (Encrypted Book Vault) ተጠብቀው በመተግበሪያው ውስጥ እንዲነበቡ ያደርጋል።
- 02
- ውሰት፣ መመለስ፣ የቅጂ ታሪክና ቅጣት
- ሙሉ የዝውውር ታሪክ፦ አንድ መጽሐፍ መቼ፣ ለማን፣ በምን ሁኔታ እንደተሰጠና እንደተመለሰ በተናጠል ቅጂ (Copy History) ይመዘገባል።
- የመመለሻ ቀንና ቅጣት፦ የመመለሻ ቀን ሲያልፍ ማሳሰቢያ ይላካል፤ በፖሊሲው መሠረት የዘገየ ቅጣት ይሰላል፤ ግጭት ካለም ይመዘገባል።
- ተቋማዊ እሴት፦ የቤተክርስቲያንን ውድ መንፈሳዊ መጻሕፍት ከመጥፋት ይታደጋል፤ አገልግሎቱን ለአባላት ቀላል ያደርጋል።
- የቤተ መጻሕፍት መጻሕፍት ዝውውር ሂደት

**Speaker Notes:**
> ቤተ መጻሕፍቱ ከአጠቃላይ ንብረት ተለይቶ እያንዳንዱ የመጽሐፍ ቅጂ በLIB-xxx መለያ ቁጥር እንዲቆጠር ተደርጓል። አካላዊ ውሰትንም ሆነ የተመሰጠረ ዲጂታል መጻሕፍት ንባብን በአንድ ላይ ያስተናግዳል።

---

### Slide 17

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የሪፖርትና የመረጃ ትንተና
- 17
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- 16 የተረጋገጡ የሪፖርት ዓይነቶች (PDF / XLSX / CSV)
- ችግሩና መፍትሔው፦ በእጅ የሚዘጋጁ ሪፖርቶች ጊዜ የሚወስዱና ለስህተት የተጋለጡ ናቸው። መድረኩ 16 ዓይነት ሪፖርቶችን በቀጥታ ያወጣል።
- የሚሸፍናቸው ዘርፎች፦ የአባላት ዝርዝር፣ የመገኘትና የመቅረት ሪፖርት፣ የመዝሙርና የፕሮግራም ሪፖርት፣ የመምሪያዎች፣ የንብረት ውሰትና የትምህርት ሪፖርቶችን ያካትታል።
- በማጣሪያ የተረጋገጠ ትክክለኛነት፦ በሚፈለገው ቀን፣ መምሪያ ወይም ሁኔታ ተጣርቶ የሚወጣው ሪፖርት ትክክለኛነት ተፈትሿል።
- 02
- ለውሳኔ አሰጣጥ የሚረዳ መረጃና የተግባር ክትትል
- የአመራር ዳሽቦርድ፦ ጠቅላላ አባላት፣ ንቁ ተሳታፊዎች፣ መጪ ፕሮግራሞችና ያልተመለሱ ውሰቶች በአንድ እይታ ይታያሉ።
- የሪፖርት አውጪ መዝገብ፦ ማንኛውም ሪፖርት ሲወጣ (Export) በኦዲት መዝገብ ውስጥ ስለሚቀመጥ የመረጃ ደህንነትን ያረጋግጣል።
- ተጠቃሚዎች፦ የቤተክርስቲያን ሰበካ ጉባኤ፣ የሰንበት ትምህርት ቤት አመራርና የመምሪያ ኃላፊዎች።

**Speaker Notes:**
> በመድረኩ ውስጥ 16 ዓይነት የሪፖርት ማውጫዎች በPDF፣ በExcel እና በCSV ተዘጋጅተዋል። በተጨማሪም ሁሉም የሪፖርት ማውጣት ተግባራት በAudit Log ስለሚመዘገቡ መረጃው ኃላፊነት በተሞላበት ሁኔታ ጥቅም ላይ ይውላል።

---

### Slide 18

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የሞባይልና የድረ-ገጽ አገልግሎት
- 18
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- በአንድ የFlutter ኮድ የተገነባ የአንድሮይድና የድረ-ገጽ ተሞክሮ
- አንድሮይድ መተግበሪያ (APK)፦ ለአባላትና ለመዝጋቢዎች ከስልክ ማንቂያ፣ ከQR ስካንና ከመስመር ውጭ SQLite ማከማቻ ጋር (com.mezmur.zelideta) ይሠራል።
- የድረ-ገጽ መድረክ (Web PWA)፦ አስተዳዳሪዎችና መምህራን በኮምፒውተር አሳሽ (Browser) ገብተው መረጃና ሪፖርት እንዲያስተዳድሩ ያስችላል።
- ቋንቋና ግልጽነት፦ 2,715 የአማርኛና የእንግሊዝኛ ትርጉም ቁልፎች አሉት። የiOS ስሪት በኮድ ቢዋቀርም ገና አልተገነባም/አልተረጋገጠም።
- የአባላት የሞባይል ገጽ
- የአስተዳደር ማዕከል
- የትምህርት ክፍል ገጽ

**Speaker Notes:**
> መተግበሪያው በአንድ የFlutter መሠረት ለአንድሮይድ ስልኮችና ለድረ-ገጽ (Web PWA) ተዘጋጅቷል። 2,715 የአማርኛና የእንግሊዝኛ የቃላት ቁልፎች ያሉት ሲሆን፣ የiOS ስሪት ገና በምርት ያልተገነባ መሆኑን በግልጽ እናሳውቃለን።

---

### Slide 19

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የመረጃ ደህንነትና ጥበቃ
- 19
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የተረጋገጠ መግቢያ፣ የመሣሪያ ቁጥጥርና ምስጠራ
- የመግቢያ ጥበቃ፦ በስልክ/ኢሜይልና በPIN ይገባል፤ 5 ጊዜ በተሳሳተ ቁጥር ለ15 ደቂቃ ይቆልፋል፤ PIN በቴሌግራም ወይም በኢሜይል ይቀየራል።
- የመሣሪያ እምነት፦ መደበኛ አባል በአንድ የታመነ ስልክ ብቻ እንዲገባ ሲደረግ፣ አስተዳዳሪዎች የመግቢያ ክፍለ-ጊዜዎችን (Sessions) ማየትና መሰረዝ ይችላሉ።
- 02
- የመረጃ ምስጠራ፣ ባዮሜትሪክና የተጠያቂነት መዝገብ
- የስልክና የቋት ጥበቃ፦ በአንድሮይድ ላይ የጣት አሻራ መቆለፊያ፣ የስክሪን ፎቶ መከላከያ (FLAG_SECURE) እና የAES-256-GCM የተመሰጠረ የSync ወረፋ ይጠቀማል።
- የተግባር ታማኝነት (በግልጽ)፦ የመረጃ ደህንነትን ለማጠናከር በርካታ የጥበቃ ንብርብሮች ቢገነቡም፣ ቀጣይነት ያለው ክትትልና የሰርቨር ዝመና ሁሌም ያስፈልጋል።
- ከመስመር ውጭ የመረጃ ማመሳሰልና ደህንነት

**Speaker Notes:**
> ደህንነትን በተመለከተ PIN መቆለፊያ፣ የመሣሪያ ቁጥጥር፣ የመረጃ ቋት ምስጠራ፣ ባዮሜትሪክና AES-256-GCM የመስመር ውጭ ጥበቃ ተካተዋል። ሆኖም ምንም ሥርዓት ያለ ቀጣይነት ያለው ክትትል 100% አይባልምና የአስተዳደር ጥንቃቄ አብሮ ይቀጥላል።

---

### Slide 20

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የቴክኖሎጂ አወቃቀር
- 20
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- የተረጋገጠ የሥርዓት መዋቅር (System Architecture)
- የተጠቃሚ መተግበሪያዎች፦ አንድ የFlutter መተግበሪያ ለአንድሮይድ፣ ለድረ-ገጽ (PWA) እና ለስልክ SQLite ማከማቻ።
- የኋላ አገልጋይ (Laravel 12 API)፦ 753 የAPI መስመሮች፣ ሚድልዌር (Rate Limit, JWT, RBAC ፈቃድ) እና የአገልግሎት ንብርብር።
- የመረጃ ቋትና ማከማቻ፦ 128 የMariaDB/MySQL ሰንጠረዦች ከምስጠራ ንብርብርና ከግል ፋይል ማከማቻ ጋር።
- ውጫዊ አገልግሎቶች፦ Firebase (Push)፣ SMTP (ኢሜይል) እና Telegram Bot API።
- የመሠረተ ሕይወት ሱፐር አፕ የቴክኖሎጂ አወቃቀር

**Speaker Notes:**
> በዚህ የተረጋገጠ የቴክኖሎጂ ሥዕል ላይ እንደሚታየው መተግበሪያው በFlutter የፊት ገጽ፣ በLaravel 12 የኋላ አገልጋይ (753 የAPI መስመሮች)፣ በ128 የMariaDB ሰንጠረዦችና በውጫዊ የመልዕክት አገልግሎቶች የተዋቀረ ነው።

---

### Slide 21

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- ለቤተክርስቲያን የሚያስገኘው ጥቅም
- 21
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- ለቤተክርስቲያን አመራርና ካህናት
- ግልጽ የአባላትና የንብረት መረጃ፣ የተረጋገጡ ሪፖርቶችና የሥራ ሂደት ክትትል።
- 02
- ለሰንበት ትምህርት ቤት አመራር
- 78 የፈቃድ ደረጃዎች፣ የተቀናጀ ፕሮግራምና ፈጣን የውሳኔ ድጋፍ።
- 03
- ለመምህራን
- የተደራጀ ሥርዓተ ትምህርት፣ የመርሐ-ግብር ግልጽነትና የውጤት መመዝገቢያ።
- 04
- ለተማሪዎች
- ትምህርቶች፣ ማስታወሻዎች፣ ፈተናዎችና የዕድገት ክትትል በአንድ ቦታ።
- 05
- ለመምሪያ ኃላፊዎች
- የፕሮጀክት፣ የበጀት፣ የውይይትና የመዝሙር ምርጫ ቅንጅት።
- 06
- ለምዕመናንና ለአባላት
- መዝሙር ከነግጥምና ድምፁ ያለ ኢንተርኔት፣ ዲጂታል QR መታወቂያ፣ ማንቂያና ስንክሳር።

**Speaker Notes:**
> ይህ መድረክ ለአንድ ወገን ብቻ ሳይሆን ለሁሉም የቤተክርስቲያን አካላት—ለካህናትና አመራር፣ ለመምህራን፣ ለተማሪዎች፣ ለመምሪያ ኃላፊዎችና ለእያንዳንዱ አባል ተጨባጭ ጥቅም ይሰጣል።

---

### Slide 22

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የአስተዳደር ግልጽነትና ተጠያቂነት
- 22
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- ግልጽነትን የሚያጠናክሩ ሦስት የአሠራር ምሰሶዎች
- 1. የተደራጀ መዝገብ፦ መገኘት፣ የአባላት ለውጥ፣ የመጻሕፍት ውሰትና የንብረት ዝውውር ያለ ክፍተት ይመዘገባል።
- 2. የተወሰነ ፈቃድ፦ እያንዳንዱ ኃላፊ በተሰጠው ፈቃድ ልክ ብቻ ስለሚሠራ ኃላፊነትን መቀላቀል ይጠፋል።
- 3. የተመዘገበ ታሪክ (Audit Trail)፦ በሥርዓቱ ውስጥ የሚከናወኑ አስተዳደራዊ ተግባራት ለምርመራና ለኦዲት በሚመች መልኩ ይቀመጣሉ።
- 02
- በመተማመን ላይ የተመሠረተ መንፈሳዊ አመራር
- የመምሪያዎች እኩል ዕይታ፦ ሁሉም መምሪያዎች በተመሳሳይ ደረጃ ሪፖርት ስለሚያቀርቡ በአመራሩ ዘንድ ግልጽ መተማመን ይፈጥራል።
- መልካም አስተዳደር፦ የቤተክርስቲያንን ሀብት፣ መጻሕፍትና የሰው ኃይል በታማኝነትና በጥበብ ለማስተዳደር ጠንካራ መሣሪያ ይሆናል።

**Speaker Notes:**
> ግልጽነትና ተጠያቂነት በቃል ብቻ ሳይሆን በሥርዓት ይገነባል። የተደራጀ መዝገብ፣ የተገደበ የሥራ ፈቃድና የኦዲት ታሪክ በመምሪያዎችና በአመራሩ መካከል መተማመንን ያጠናክራሉ።

---

### Slide 23

**Slide Content:**
- መሠረተ ሕይወት
- ዲጂታል ሱፐር አፕ
- የወደፊት እይታና ቀጣይ ልማት
- 23
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- 01
- በአሁኑ ጊዜ የተጠናቀቁ እና በሙከራ የተረጋገጡ
- ዋና አገልግሎቶች፦ የአባላት ምዝገባና መገለጫ፣ የመዝሙር ቤተ-መዛግብት፣ ከመስመር ውጭ አጠቃቀም፣ ፕሮግራምና መገኘት፣ የአስተዳደር መልዕክቶችና 16 ሪፖርቶች።
- የቴክኒክ ማረጋገጫ፦ በFlutter መተግበሪያ ላይ 320 አውቶማቲክ ሙከራዎች ያለ ስህተት አልፈዋል፤ የጀርባ ሥርዓቱም በየክፍሉ ተገንብቷል።
- 02
- በቀጣይ የሚጠናቀቁና ወደ ምርት የሚገቡ ሥራዎች (በግልጽ)
- የትምህርት ክፍል ማጠናቀቂያ፦ የእሑድ ትምህርት ገጾችን ሙሉ በሙሉ መክፈት፣ የማለፊያ ውጤት ሥርዓት፣ የድጋሚ ፈተና ገጽና የሚታተም የምስክር ወረቀት።
- የንብረትና የቤተ መጻሕፍት ማጣሪያ፦ የP0–P3 ንብረት ማሻሻያዎችን በምርት ሰርቨር ላይ ማጽደቅና የቅጣት ክፍያ መዝገብን ማጠናቀቅ።
- መሠረተ-ልማትና iOS፦ አውቶማቲክ የሰርቨር ሥራዎች (Cron)፣ ከሰርቨር ውጭ መጠባበቂያ (Backup) እና የiOS ስሪትን መገንባትና ማረጋገጥ።

**Speaker Notes:**
> ለወደፊት የምንሠራቸውን ሥራዎች ካሁኑ ለይተን እናቀርባለን። በአሁኑ ጊዜ የተጠናቀቁት ዋና ዋና አገልግሎቶች ሲሆኑ፣ የትምህርት ክፍሉን ሙሉ በሙሉ መክፈት፣ የምስክር ወረቀት ማተሚያ፣ የiOS ግንባታና የአውቶማቲክ Backup ሥርዓት ቀጣይ የልማት ግቦቻችን ናቸው።

---

### Slide 24

**Slide Content:**
- ★
- የመደምደሚያ መልዕክት — አንድነት፣ ዕውቀትና ተጠያቂ አገልግሎት
- ዲጂታል ሽግግር ለመንፈሳዊ ፍሬ፦ ቴክኖሎጂ መሣሪያ ነው፤ ዓላማችን ግን የሰንበት ትምህርት ቤታችንን አንድነት፣ የመዝሙርና የትምህርት ቅርስን እና ታማኝ አገልግሎትን ማጠናከር ነው።
- የጋራ ባለቤትነት፦ በካህናት፣ በአመራር፣ በመምህራንና በምዕመናን የጋራ ትብብር መሠረተ ሕይወት ዲጂታል ሱፐር አፕ ለትውልድ የሚተላለፍ ሕያው ሥራ ይሆናል።
- ወስብሐት ለእግዚአብሔር
- ወለወላዲቱ ድንግል ወለመስቀሉ ክቡር • መሠረተ ሕይወት ሰንበት ትምህርት ቤት
- ደብረ እንቁ ቅድስት ልደታ ለማርያም ቤተክርስቲያን

**Speaker Notes:**
> በመደምደሚያው ላይ ይህ ዲጂታል ሥርዓት የሁላችንም የጋራ ሀብት መሆኑን እናስታውሳለን። በመተባበር፣ በጸሎትና በኃላፊነት ስሜት ተጠቅመን ለቤተክርስቲያናችንና ለመጪው ትውልድ እናቆየው። ወስብሐት ለእግዚአብሔር!

---
