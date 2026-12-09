# AMHARIC LOCALIZATION COMPLETE INLINE & ARB AUDIT

**Project:** Meserete Hiwot Sunday School Super-App (`Mezmur Zemseretee Hiwot`)  
**Scope:** Complete inventory of `app_en.arb`, `app_am.arb`, `error_text.dart`, `guidance_catalog.dart`, `laravel/resources/am.json`, and all `1,886` inline `isEn ?` expressions across `72` Flutter Dart files.  
**Audit Date:** 2026-12-05  

---

## 1. Quantitative Tracking Summary

| Category | Count | Notes |
|---|---|---|
| Total ARB keys (`app_en.arb` / `app_am.arb`) | **2,715** | 0 missing keys, 0 extra keys |
| ARB keys improved | **63** | Buttons, tenses, disambiguated actions, transliterations, offline phrasing |
| Laravel `resources/am.json` keys | **279** | **3** updated (`system.name`, `edu.marks.published.*`) |
| Total inline `isEn ?` expressions found | **1,886** | Across **72** `.dart` files outside `lib/l10n/` |
| — Non-literal / data-selector / widget ternaries excluded | **40** | e.g., bilingual DB field selectors (`name_en` vs `name`) and widget branches |
| — User-facing literal bilingual string pairs | **1,846** | Scanned against `AMHARIC_LOCALIZATION_GLOSSARY.md` |
| — Flagged inline pairs containing target unnatural terms | **62** | Evaluated individually by screen & action context |
| — Inline expressions corrected (this pass) | **28** | Across **13** feature files (plus **3** in `edu_admin_panel.dart`, **1** in `error_text.dart`, and `guidance_catalog.dart`) |
| — Flagged pairs intentionally preserved (context-valid) | **34** | e.g., `Physical` book = `ህትመት` (`books_screen.dart`, `library_admin.dart`, `physical_book_editor_sheet.dart`) and `PDF` (`ፒዲኤፍ`) |
| — Non-flagged literal inline pairs verified consistent | **1,784** | Already using natural Amharic (`አስቀምጥ`, `አጽድቅ`, `ውድቅ አድርግ`, `ተመለስ`, etc.) |
| Strings requiring human linguistic approval | **All updated & sensitive domain strings** | Tracked in `AMHARIC_HUMAN_REVIEW_SHEET.md` |

---

## 2. Top Inline `isEn ?` Files Audited

| Count | File |
|---|---|
| 106 | `features/guidance/admin_guidance_screen.dart` |
| 97 | `features/edu/learn/magazine_admin.dart` |
| 89 | `features/admin/contribution_details_screen.dart` |
| 87 | `features/admin/attendance_management_screen.dart` |
| 82 | `features/edu/learn/quizzes_admin.dart` |
| 75 | `features/edu/admin/edu_attendance_dashboard_screen.dart` |
| 61 | `features/edu/admin/edu_book_catalog_screen.dart` |
| 55 | `features/edu/edu_admin_panel.dart` |
| 50 | `features/library/books_screen.dart` |
| 47 | `features/edu/learn/edu_home.dart` |
| 43 | `features/admin/programs_admin.dart` |
| 42 | `features/library/my_borrowed_books_screen.dart` |
| 41 | `features/sinksar/sinksar_screen.dart` |
| 40 | `features/admin/inventory_dashboard_screen.dart` |
| 40 | `features/settings/reminders_screen.dart` |

---

## 3. Inline Corrections Applied (13 Feature Files + Guidance/Error)

- `features/admin/admin_home.dart` (2): `የንብረት ዳሽቦርድ` → `የንብረት መከታተያ`; `የተማሪዎች ክትትል ዳሽቦርድ` → `የተማሪዎች ክትትል መከታተያ`.
- `features/admin/attendance_management_screen.dart` (4): `አቴንዳንስ ውሰድ` → `መገኘት መዝግብ`; `ፈጣን አቴንዳንስ መመዝገቢያ` → `ፈጣን መገኘት መመዝገቢያ`; `አቴንዳንስ የሚወስዱበትን...` → `መገኘት የሚመዘግቡበትን...`.
- `features/admin/programs_admin.dart` (5): `አቴንዳንስ መመዝገብ ተዘግቷል` → `መገኘት መመዝገብ ተዘግቷል`.
- `features/edu/admin/admin_grades_screen.dart` (2): `ክፍሉን አርትዕ` → `ክፍሉን አስተካክል`; `የክፍል ደረጃውን አርትዕ` → `የክፍል ደረጃውን አስተካክል`.
- `features/edu/admin/edu_attendance_dashboard_screen.dart` (1): `የትምህርት ክትትል ዳሽቦርድ` → `የትምህርት ክትትል መከታተያ`.
- `features/edu/learn/magazine_admin.dart` (7): `እትሙን አትም` → `እትሙን ይፋ አድርግ`; `ከህትመት አንሳ` → `ከተማሪዎች ሰውር`; `ታትሟል` → `ይፋ ሆኗል`; `'አትም'` → `'ይፋ አድርግ'`.
- `features/edu/learn/quizzes_admin.dart` (1): `'አርትዕ'` → `'አስተካክል'`.
- `features/edu/learn/units_lessons_admin.dart` (1): `ምዕራፉን አርትዕ` → `ምዕራፉን አስተካክል`.
- `features/guidance/admin_guidance_screen.dart` (1): `መመሪያው በተሳካ ሁኔታ ታትሟል` → `መመሪያው በተሳካ ሁኔታ ይፋ ሆኗል`.
- `features/guidance/contextual_help_sheet.dart` (1): `'አቴንዳንስ'` → `'ክትትል'`.
- `features/guidance/guidance_center_screen.dart` (1): `ከመስመር ውጭ` → `ያለ ኢንተርኔት`.
- `features/programs/alarm_screen.dart` (1): `ከመስመር ውጭ` → `ያለ ኢንተርኔት`.
- `widgets/sync_indicator.dart` (1): `ከመስመር ውጭ (ያለ ኢንተርኔት)` → `ያለ ኢንተርኔት ሁነታ`.
