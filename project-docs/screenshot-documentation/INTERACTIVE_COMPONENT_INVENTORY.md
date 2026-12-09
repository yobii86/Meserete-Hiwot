# Interactive Component Inventory

Catalog of modal dialogs, bottom sheets, tabs, pickers, and embedded sub-views discovered across `mobile/mobile/lib/` (`262` widget/screen/dialog/sheet classes, `268` navigation/modal call sites).

## 1. Global & Shared Components
- **`AppNavigationDrawer`** (`app/shell.dart`): Slide-over end drawer with user header, module links, conditional `Admin panel` link, Settings, About, and Dark/Light theme switch.
- **`ContextualHelpSheet`** (`features/guidance/contextual_help_sheet.dart`): Modal bottom sheet opened via `?` button (`HLP-001`), showing guided tour trigger and step-by-step usage cards.
- **`SyncStatusSheet`** (`widgets/sync_status_sheet.dart`): Offline/pending sync queue status sheet opened from the top bar sync indicator.
- **`EthiopianDatePicker`** (`widgets/ethiopian_date_picker.dart`): Custom Ethiopian calendar date picker dialog used in Programs, Attendance, Payments, and Sinksar.
- **`_ProfessionPickerSheet`** (`widgets/profession_selector.dart`): Searchable profession selector bottom sheet used in member forms.
- **`_ScannerScreen`** (`widgets/qr.dart`): Camera QR scanner screen used in Attendance (`Take Attendance`), Library Circulation (`Copy code`), and Member Card lookup.
- **`FilePreviewScreen`** (`widgets/file_preview.dart`): Embedded previewer for text, audio (`_AudioPreview`), video (`_VideoPreview`), and images.
- **`WebpDocumentPage` / `BookReaderScreen` / `EduMagazinePdfReaderScreen`**: In-app PDF and WebP document viewers.

## 2. Member & Mezmur Interactive Components
- **`LrcSheet`** (`core/utils/lrc.dart`) & **`LrcMakerScreen`** (`features/admin/lrc_maker.dart`): Synchronized LRC lyrics sheet and admin LRC timestamp editor.
- **`_PlayerOptionsSheet`** (`features/player/player_parts.dart`): Playback speed, sleep timer, and audio options bottom sheet.
- **`SubmitContributionReceiptSheet`** (`features/contributions/submit_receipt_dialog.dart`): Modal bottom sheet on `MyPaymentsScreen` (`FIN-001`) for uploading monthly contribution payment receipts.
- **`ReportExportSheet`** (`features/admin/report_export.dart`): Export format picker (PDF / Excel / CSV) and share sheet on Reports, Users, Attendance, and Payments.

## 3. Education & Library Interactive Components
- **`_SubmitSheet`** (`features/edu/edu_screens.dart`): Assignment/homework submission bottom sheet.
- **`_ScoreSheetScreen`** & **`_SubmissionsScreen`** (`features/edu/edu_screens.dart`): Embedded teacher grading and submission review sub-screens inside `EduCourseScreen` (`EDU-015`).
- **`EduMarksExportSheet`** & **`EduCourseTeachersSheet`** (`features/edu/edu_academics.dart`): Course teacher assignment and marks export sheets.
- **`_NewQuizModal`** & **`_QuestionBanksSheet`** (`features/edu/learn/quizzes_admin.dart`): Quiz creation modal and question bank selector sheet (`EADM-011`).
- **`EduMagazineEditorSheet`** & **`EduMagazineQuizEditorDialog`** (`features/edu/learn/magazine_admin.dart`): Magazine issue editor and linked quiz dialog (`EADM-012`).
- **`DigitalBookEditorSheet`** (`features/edu/learn/digital_book_editor_sheet.dart`) & **`PhysicalBookEditorSheet`** (`features/library/physical_book_editor_sheet.dart`): Digital PDF and physical book editors (`EADM-010`).
- **`_PhysicalCopiesManagerSheet`** (`features/edu/admin/edu_book_catalog_screen.dart`): Manage individual physical copy barcodes/conditions.
- **`_LoanDetailSheet`** (`features/library/my_borrowed_books_screen.dart`) & **`_PhysicalBookPickerDialog`** (`features/library/circulation_screen.dart`).

## 4. Administration & Inventory Interactive Components
- **`_MemberFilterSheet`** (`features/admin/member_filters.dart`): Multi-criteria member filter sheet (group, status, department, spiritual level) on `UsersAdminScreen` (`MEM-001`).
- **`_FindMemberSheet`** & **`AttendanceVerifySheet`** (`features/admin/attendance_take.dart`): Manual member lookup and QR verification sheets during attendance taking.
- **`_AttendanceRecordDetailSheet`** (`features/admin/extra_admin.dart`): Detailed audit view of an attendance record.
- **`ItemEditorSheet`**, **`_ItemCategoriesConfigSheet`**, **`_LibraryCategoriesConfigSheet`**, **`_ReturnSheet`** (`features/admin/library_admin.dart`): Inventory item CRUD, category config, and item return with condition/fine assessment.
- **`_LinkTargetSheet`** (`features/admin/content_admin.dart`) & **`_RecordingPreview`**: Deep-link target picker for ads/notifications and audio previewer.
- **`_PublishSheet`** (`features/admin/extra_admin.dart`): APK release upload and publish sheet (`SYS-002`).
- **`_ReportDetailDialog`** (`features/admin/diagnostics_admin_screen.dart`): Diagnostic stacktrace & device metadata dialog (`SYS-003`).
- **`TargetUiKeySelectorDialog`** (`features/guidance/admin_guidance_screen.dart`): Visual UI key picker for guided tours (`ADM-005`).
- **`_FilterSheet`** (`features/projects/reports_screen.dart`): Project report filter sheet.
