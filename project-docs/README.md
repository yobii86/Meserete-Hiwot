# Mezmur Zemseretee Hiwot — Project Documentation Hub

**Application:** መሠረተ ሕይወት (Meserete Hiwot Sunday School Super-App / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Source Version:** `1.5.3+38` (`mobile/mobile/pubspec.yaml`, commit `dd2dcb3` + uncommitted `2026-11-25` working-tree changes)  
**Purpose:** Central navigation hub for the complete software documentation package and historical project records.

---

## Complete Software Documentation Package (Recommended)

Start here for the comprehensive, current documentation of the entire application as implemented in `1.5.3+38` (including all active modules: Members, RBAC, Mezmur, Offline/Sync, Programs, Attendance, Education, Library, Seleda Magazine, Sinksar, Property, Contributions, Projects, Choir, Communications, and Admin Tools):

- **[Complete Software Documentation Index](software-documentation/README.md)**
  - [01 — Software Requirements Specification](software-documentation/01_SOFTWARE_REQUIREMENTS_SPECIFICATION.md)
  - [02 — System Architecture](software-documentation/02_SYSTEM_ARCHITECTURE.md)
  - [03 — Complete Functional Module Documentation](software-documentation/03_FUNCTIONAL_MODULE_DOCUMENTATION.md)
  - [04 — Database Documentation](software-documentation/04_DATABASE_DOCUMENTATION.md)
  - [05 — API Documentation](software-documentation/05_API_DOCUMENTATION.md)
  - [06 — End-User Manual](software-documentation/06_USER_MANUAL.md)
  - [07 — Administrator Manual](software-documentation/07_ADMINISTRATOR_MANUAL.md)
  - [08 — Developer Guide](software-documentation/08_DEVELOPER_GUIDE.md)
  - [09 — Testing and Quality Assurance](software-documentation/09_TESTING_AND_QUALITY.md)
  - [10 — Deployment and Operations](software-documentation/10_DEPLOYMENT_AND_OPERATIONS.md)
  - [11 — System Security and Access Control](software-documentation/11_SECURITY_AND_ACCESS_CONTROL.md)
  - [12 — Technical Reference and Configuration](software-documentation/12_TECHNICAL_REFERENCE.md)
  - [Feature Implementation Matrix](software-documentation/FEATURE_IMPLEMENTATION_MATRIX.md)
  - [Documentation Completion Report](software-documentation/DOCUMENTATION_COMPLETION_REPORT.md)

---

## Verified Snapshot Metrics (2026-11-26)

- **Backend:** Laravel `^12.0` on PHP `8.3.29` · **767** routes (**753** API across 37 files, **14** web/non-API; **248** `/edu` API routes) · **78** RBAC permissions · **51** migrations (**165** unique application tables: `76 + 90 - 1`) · **16** export kinds.
- **Mobile/Web:** Flutter `3.44.1` / Dart `3.12.1` (`1.5.3+38`) · SQLite v6 offline store (7 tables) · **2,715** Amharic/English localization keys.
- **Tests:** Flutter (`320 passed, 12 skipped, 0 failed`) · Laravel Unit under `512M` (`231 tests: 227 passed, 3 failures, 1 error`; default `128M` hits fatal OOM in PDF HTML parsing).

---

## Historical & Deliverables Archive (Preserved)

- `project-docs/deliverables/` — Synchronized deliverables (`.docx`, `.pdf`, `.xlsx`, `.pptx`, `.svg`) and historical baseline reports.
- `project-docs/complete-project-investigation/` — November 11, 2026 investigation reports (historical).
- `project-docs/implementation/` — November 2026 implementation & deployment snapshots (historical).
- [DOCUMENTATION_FILE_INVENTORY.md](DOCUMENTATION_FILE_INVENTORY.md) — Complete 140-file repository documentation inventory.
- [DOCUMENTATION_FILE_SYNCHRONIZATION_REPORT.md](DOCUMENTATION_FILE_SYNCHRONIZATION_REPORT.md) — Multi-format synchronization & validation report.
- [DOCUMENTATION_UPDATE_REPORT.md](DOCUMENTATION_UPDATE_REPORT.md) — November 26 reconciliation log.
- [../MEMORY.md](../MEMORY.md) — Chronological implementation log (Moves 1–43).
