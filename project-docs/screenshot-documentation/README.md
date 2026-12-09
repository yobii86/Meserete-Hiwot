# Meserete Hiwot Super-App — Physical Android Screenshot Documentation Library

**Application:** Mezmur Zemseretee Hiwot (`com.mezmur.zelideta`)  
**App Version:** `1.5.3` (Build `43`)  
**Backend:** `https://app.hersolan.pro`  
**Capture Date:** 2026-12-08  
**Device:** Samsung Galaxy S22 (`SM-S901U`, Android 16 / SDK 36, `1080×2340`)

---

## Directory Contents

| File / Folder | Purpose |
|---|---|
| `README.md` | Overview and navigation guide for this documentation library |
| `DEVICE_INFORMATION.md` | Physical Android device, OS, ADB, and app environment details |
| `APPLICATION_PAGE_INVENTORY.md` | Complete page inventory (discovered routes, Amharic/English titles, components, actions) |
| `SCREENSHOT_MANIFEST.csv` | Machine-readable mapping of every captured screenshot to its route, role, and state |
| `PAGE_ACCESS_MATRIX.md` | Role-based page accessibility matrix across Guest, Member, Student, Teacher, and Admin roles |
| `SCREENSHOT_CAPTURE_REPORT.md` | Summary of capture coverage, `FLAG_SECURE` findings, logcat checks, and outstanding items |
| `USER_GUIDANCE_PREPARATION_REPORT.md` | Readiness assessment for authoring the bilingual (Amharic & English) user manual |
| `01_AUTHENTICATION/` – `20_OTHER_FEATURES/` | Module-organized full-resolution (`1080×2340`) PNG screenshots from the physical phone |

## Current Coverage Summary

- **53 verified physical-device screenshots** captured under the authenticated **Member / Student / Teacher** account (`Ayele Mamo`, ID `መ/ሕ/ወ/033`) in **Dark Theme** and **Amharic** locale.
- **2 Member screens** (`/settings/me`, `/settings/profile`) are wrapped in `SecureScreen` (`FLAG_SECURE`), which intentionally blocks `adb screencap` (OS returns a black frame).
- **Admin, Super Admin, and Signed-Out Auth screens** are inventoried from source code (`router.dart`, `admin_routes.dart`, `admin_home.dart`) and await an authorized Admin test account or approval to sign out.
