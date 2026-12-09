# Mezmur Zemseretee Hiwot — Complete Software Documentation

**Application:** መሠረተ ሕይወት (Meserete Hiwot Sunday School Super-App / Mezmur Zelideta)  
**Last Updated:** 2026-11-26  
**Verified Version:** `1.5.3+38` (`mobile/mobile/pubspec.yaml`)  
**Tech Stack:** Laravel 12 (`PHP 8.3.29`) · Flutter `3.44.1` (`Dart 3.12.1`) · MySQL/MariaDB (`165` unique tables, `51` migrations) · SQLite v6 offline store

---

## Documentation Index

| # | Document | Audience | Summary |
|---|---|---|---|
| **01** | [Software Requirements Specification](01_SOFTWARE_REQUIREMENTS_SPECIFICATION.md) | All stakeholders, analysts, developers | Purpose, user types/roles, structured `FR-*`/`NFR-*` requirements, business rules, and module policies |
| **02** | [System Architecture](02_SYSTEM_ARCHITECTURE.md) | Architects, developers | Overall architecture, Flutter-to-Laravel communication, auth flow, offline sync, jobs, and native integrations (with Mermaid diagrams) |
| **03** | [Functional Module Documentation](03_FUNCTIONAL_MODULE_DOCUMENTATION.md) | Developers, QA, product owners | Full 15-point specification of every module (Auth, Members, RBAC, Mezmur, Offline, Programs, Attendance, Education, Library, Seleda, Sinksar, Property, Contributions, Projects, Choir, Comms, Reports) |
| **04** | [Database Documentation](04_DATABASE_DOCUMENTATION.md) | Backend & DB engineers | Recalculated **165** unique MySQL tables (`76 + 90 - 1`), ER diagrams, **51** migrations, AES-256-GCM encryption, and SQLite v6 offline schema |
| **05** | [API Documentation](05_API_DOCUMENTATION.md) | Backend & mobile developers | **767** Laravel routes (**753** API, **14** web), middleware, exact `{success, code, message, data, errors, meta}` envelopes, and module endpoints |
| **06** | [End-User Manual](06_USER_MANUAL.md) | Members, students, teachers | Step-by-step instructions for registration, Hub, Mezmur playback/offline, programs, attendance, Education, library, Seleda, and settings |
| **07** | [Administrator Manual](07_ADMINISTRATOR_MANUAL.md) | Admins, HR, Finance, Librarians, Education staff | Guide to all 10 admin groups, role restrictions, attendance hub, Education management, library circulation, broadcasts, and 16 exports |
| **08** | [Developer Guide](08_DEVELOPER_GUIDE.md) | Engineers | Environment setup, directory structure, coding conventions, testing, debugging, and build instructions |
| **09** | [Testing and Quality Assurance](09_TESTING_AND_QUALITY.md) | QA, release engineers | Verified 2026-11-26 test results (`320` Flutter pass; `227/231` Laravel Unit pass), historical test context, and known failures |
| **10** | [Deployment and Operations](10_DEPLOYMENT_AND_OPERATIONS.md) | DevOps, system administrators | Hosting topology, environment setup, Android/Web/iOS builds, migrations, jobs, monitoring, backups, and rollback |
| **11** | [System Security and Access Control](11_SECURITY_AND_ACCESS_CONTROL.md) | Security, architects, admins | PIN/JWT/session security, complete **78**-key RBAC catalog, `ModuleGate`, `MZ-Seal` encryption, offline sealing, and security risks |
| **12** | [Technical Reference and Configuration](12_TECHNICAL_REFERENCE.md) | Engineers, maintainers | Exact versions, dependencies, config files, env var names, 37 route files, 139 `app/Mz/` files, Kotlin widgets/alarms, commands, and jobs |
| **Matrix** | [Feature Implementation Matrix](FEATURE_IMPLEMENTATION_MATRIX.md) | All stakeholders, QA | 11-column traceability matrix mapping features across Flutter screens, APIs, services, DB tables, tests, and verified status |
| **Report** | [Documentation Completion Report](DOCUMENTATION_COMPLETION_REPORT.md) | Project owner, reviewers | Comprehensive completion report, coverage metrics, validation checks, and read-only confirmation |
