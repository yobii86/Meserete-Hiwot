# MESERETE HIWOT — CONTEXT-AWARE AMHARIC LOCALIZATION GLOSSARY

**Project:** Meserete Hiwot Sunday School Super-App (`Mezmur Zemseretee Hiwot`)  
**Scope:** Flutter Mobile/Web (`app_am.arb`, `error_text.dart`, `guidance_catalog.dart`, feature screens) & Laravel Backend (`resources/am.json`)  
**Style Standard:** Everyday, clear, respectful Ethiopian Amharic used in modern Ethiopian digital services; accurate Ethiopian Orthodox Sunday School terminology; action-specific button labels.

---

## 1. Core Action & Button Glossary

| English source | Current Amharic | Recommended Amharic | Context | Action | Reason |
|---|---|---|---|---|---|
| Save | አስቀምጥ | አስቀምጥ | Forms & settings | Saves changes locally/server without publishing | Natural, standard Ethiopian app term |
| Cancel (dialog/form) | ይቅር | ተወው | Modal dialogs & edit forms | Aborts current edit/dialog without saving | Everyday spoken Amharic; `ይቅር` sounds passive, whereas `ሰርዝ` is reserved for cancelling a submitted request |
| Cancel request / registration | ጥያቄውን ሰርዝ / ምዝገባ ሰርዝ | ጥያቄውን ሰርዝ / ምዝገባውን ሰርዝ | Permission/borrowing/program requests | Cancels an already-submitted request | Clearly distinguishes aborting a request from discarding a form (`ተወው`) |
| Submit (assignment/form) | አስረክብ / አስገባ | አስረክብ (assignment) / አስገባ (form) | Student assignments vs. general forms | Sends completed work or form | `አስረክብ` fits homework/assignments; `አስገባ` fits form submission |
| Submit for review (marks) | ለማጽደቅ አቅርብ | ለማጽደቅ ላክ | Teacher marks entry | Sends entered marks to Education Admin for approval | Clearer action verb (`ላክ`) for ordinary teachers |
| Publish (marks / lessons / results) | አትም / ታትሟል / ህትመት | ይፋ አድርግ / ይፋ ሆኗል / ይፋ ማድረጊያ | Marks Review, Lesson Editor, Quizzes | Makes marks/lessons visible to students | **`አትም` literally means "print" on paper**; `ይፋ አድርግ` accurately means "release/publish to users" |
| Apply (filter) | ተግብር | አሳይ / አጣራ | Search & list filter sheets | Applies selected filters to list | `ተግብር` ("implement/enforce") is overly formal for a filter button |
| Apply (program/rule) | ተግብር | ተግብር / አመልክት | Rules & program registration | Applies rule or registers | Preserves context distinction |
| Reset (button) | ዳግም ተጀምሯል | ዳግም አስጀምር | Device/filter reset button | Triggers a reset action | **Fixed tense bug**: `ዳግም ተጀምሯል` was past tense ("was reset") instead of imperative |
| Done (button) | ተጠናቋል / ተሠርቷል | ጨርስ | Action button finishing a flow | Completes current step/screen | `ተጠናቋል` is a status badge ("Completed"); `ጨርስ` is the button action |
| Edit | አስተካክል / አርትዕ | አስተካክል | All edit buttons (`itemCategoryEdit` etc.) | Opens edit form | Replaces stiff formal `አርትዕ` with consistent `አስተካክል` |
| Edit Profile | መገለጫ አስተካክል | የግል መረጃ አስተካክል | Member account settings | Edits personal member details | `የግል መረጃ` is immediately understood by all Ethiopian users |
| Sign out / Logout | ውጣ | ውጣ | Account menu button | Signs out of current session | Short, clear imperative |
| Signed out (activity log) | ወጣ | ከመተግበሪያው ወጣ | Activity log entry | Records past sign-out event | Bare `ወጣ` lacks context in an activity feed |
| Confirm | አረጋግጥ | አረጋግጥ | Confirmation dialogs | Confirms irreversible or important action | Clear and standard |
| Continue | ቀጥል | ቀጥል | Multi-step onboarding/quiz | Advances to next step | Natural and clear |
| Back | ተመለስ | ተመለስ | Navigation & wizards | Returns to previous screen | Natural and clear |
| Download | አውርድ | አውርድ | Mezmurs, books, PDFs, APK | Downloads file to device | Clear and standard |
| Remove download | ውርድ አስወገደ / የወረደውን አጥፋ | የወረደውን አጥፋ | Offline downloads management | Deletes downloaded file from device | `ውርድ` is unnatural Amharic |
| Search | ፈልግ | ፈልግ | Search bars | Searches catalog/list | Clear and standard |
| Delete | ሰርዝ | ሰርዝ | Destructive delete confirmation | Permanently deletes record | Consistent across modules |

---

## 2. Disambiguated Domain Terms (Task 4)

| English source | Current Amharic | Recommended Amharic | Context | Action | Reason |
|---|---|---|---|---|---|
| Attendance (general/tracking) | አቴንዳንስ | ክትትል (dashboard/summary) / መገኘት (status/marking) | Attendance Dashboard, Programs, Guidance | Viewing attendance history or taking attendance | Eliminates English transliteration `አቴንዳንስ` in favor of natural Amharic |
| Select (borrower) | ተበዳሪ ምረጥ | ተዋሽ ምረጥ | Library book circulation | Picks member borrowing a book | `ተበዳሪ` means financial borrower; `ተዋሽ` is used everywhere else in Library |
| Select (choir/service) | እንደ «{type}» ምረጥ | ለ«{type}» ምረጥ | Mezmur Selection | Assigns choir service category | Reads naturally in Amharic |
| Mark (academic score) | ውጤት / ነጥብ | ውጤት (overall) / ነጥብ (points) | Education Marks & Quizzes | Entering or viewing numeric grades | Distinguishes course result (`ውጤት`) from points (`ነጥብ`) |
| Mark (completed) | እንዳጠናቀቅሁ ምልክት አድርግ | አጠናቅቄያለሁ | Lesson detail screen | Marks a lesson complete | Shorter, natural action button |
| Result (exam vs selection vs search) | ውጤት | የፈተና ውጤት / የምርጫ ውጤት / የተገኘው | Quizzes, Selections, Search | Viewing outcomes in each module | Prevents confusion between exam grades and choir selection |

---

## 3. Transliteration & Literalism Cleanup

| English source | Current Amharic | Recommended Amharic | Context | Action | Reason |
|---|---|---|---|---|---|
| Administration management | የአስተዳደር አስተዳደር | አጠቃላይ አስተዳደር | Admin Home section | Opens top-level admin tools | Fixes awkward duplicate word (`የአስተዳደር አስተዳደር`) |
| Dashboard | ዳሽቦርድ | መከታተያ / ዋና መቆጣጠሪያ | Attendance & Admin dashboards | Opens overview screen | Natural Amharic instead of transliteration |
| Admin Panel | የአስተዳዳሪ ፓነል / የትምህርት አስተዳደር ፓነል | የአስተዳዳሪ ማዕከል / የትምህርት አስተዳደር ማዕከል | Admin Home & Edu Admin | Opens admin hub | `ማዕከል` is natural and familiar |
| System | ሲስተም | ሥርዓት | Settings, System Login, `am.json` | System-level settings/sender | Replaces English transliteration `ሲስተም` |
| Reports & Audit | ሪፖርትና ኦዲት | ሪፖርትና ምርመራ | Admin Home section | Opens reports and audit logs | `ምርመራ` is clearer than transliterated `ኦዲት` |
| Offline | ከመስመር ውጭ | ያለ ኢንተርኔት | Offline banners, sync, downloads | Indicates no internet connection | Everyday Ethiopian phrasing; avoids literal "off the line" |
| Add to favorites | ወደ ተወዳጆች አክል | ወደ ተወዳጆች ጨምር | Library book detail | Bookmarks a book | Standardizes with `addFavorite` (`ጨምር`) |
| Results entry | የውጤት መግቢያ | ውጤት ማስገቢያ | Education Admin | Opens mark entry screen | `መግቢያ` sounds like "login/entrance"; `ማስገቢያ` means "entry form" |
