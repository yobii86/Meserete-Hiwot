import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../core/l10n/l10n.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../models/activity.dart';
import '../../models/admin.dart';
import '../../models/content.dart';
import '../../models/json.dart';
import '../../repositories/providers.dart';
import '../../widgets/dialogs.dart';
import '../../widgets/ethiopian_date_picker.dart';

/// Another report offered in the same export sheet/menu (one download button per page).
class ExtraReport {
  const ExtraReport({
    required this.kind,
    required this.label,
    this.filters,
    this.formats = const ['pdf', 'xlsx', 'csv'],
  });
  final String kind;
  final String label;
  final Json Function()? filters;
  final List<String> formats;
}

/// Export button that opens a context-specific filter & preview sheet before generating the report,
/// ensuring the administrator sees active criteria and matching record counts before downloading.
class ReportExportButton extends ConsumerWidget {
  const ReportExportButton({
    super.key,
    required this.kind,
    this.filters,
    this.formats = const ['pdf', 'xlsx', 'csv'],
    this.label,
    this.extra = const [],
    this.showFilterSheet = true,
  });

  final String? label;
  final List<ExtraReport> extra;
  final String kind;
  final Json Function()? filters;
  final List<String> formats;
  final bool showFilterSheet;

  static Future<void> runExport(
    BuildContext context,
    WidgetRef ref,
    String kind,
    String format,
    Json queryMap,
  ) async {
    final l = context.l10n;
    final query = <String, String>{'format': format};
    for (final e in queryMap.entries) {
      if (e.value != null && '${e.value}'.trim().isNotEmpty) {
        query[e.key] = '${e.value}'.trim();
      }
    }
    final path = Uri(path: '/reports/export/$kind', queryParameters: query).toString();
    final bytes = await runWithProgress(context, () => ref.read(adminRepositoryProvider).exportReport(path));
    if (bytes == null) return;
    final ext = format == 'xlsx' ? 'xlsx' : format;
    final name = '$kind-${DateTime.now().millisecondsSinceEpoch}.$ext';
    final mime = switch (format) {
      'pdf' => 'application/pdf',
      'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      _ => 'text/csv',
    };
    try {
      if (kIsWeb) {
        await SharePlus.instance.share(
          ShareParams(
            files: [XFile.fromData(Uint8List.fromList(bytes), mimeType: mime, name: name)],
            subject: name,
          ),
        );
      } else {
        final f = File(p.join((await getTemporaryDirectory()).path, name));
        await f.writeAsBytes(bytes, flush: true);
        await SharePlus.instance.share(ShareParams(files: [XFile(f.path, mimeType: mime)], subject: name));
      }
      if (context.mounted) showSnack(context, l.exportReady);
    } catch (e) {
      if (context.mounted) showSnack(context, '${l.export}: $e');
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = context.l10n;
    if (!showFilterSheet) {
      return PopupMenuButton<String>(
        key: ValueKey('export-$kind'),
        tooltip: l.export,
        icon: const Icon(Icons.file_download_outlined),
        onSelected: (f) => runExport(context, ref, kind, f, filters?.call() ?? const {}),
        itemBuilder: (_) => [
          if (formats.contains('pdf')) PopupMenuItem(value: 'pdf', child: ListTile(leading: const Icon(Icons.picture_as_pdf_outlined), title: Text(l.exportPdf))),
          if (formats.contains('xlsx')) PopupMenuItem(value: 'xlsx', child: ListTile(leading: const Icon(Icons.grid_on_rounded), title: Text(l.exportExcel))),
          if (formats.contains('csv')) PopupMenuItem(value: 'csv', child: ListTile(leading: const Icon(Icons.table_rows_outlined), title: Text(l.exportCsv))),
        ],
      );
    }

    return IconButton(
      key: ValueKey('export-$kind'),
      tooltip: l.export,
      icon: const Icon(Icons.file_download_outlined),
      onPressed: () => showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        useSafeArea: true,
        builder: (ctx) => Padding(
          padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(ctx).bottom),
          child: ReportExportSheet(
            primary: ExtraReport(
              kind: kind,
              label: label ?? _defaultTitle(kind, l.isEn),
              filters: filters,
              formats: formats,
            ),
            extra: extra,
          ),
        ),
      ),
    );
  }
}

String _defaultTitle(String kind, bool isEn) => switch (kind) {
      'users' => isEn ? 'Members Report' : 'የአባላት ሪፖርት',
      'mezmurs' => isEn ? 'Mezmurs Usage Report' : 'የመዝሙራት ሪፖርት',
      'attendance' => isEn ? 'Attendance Report' : 'የመገኘት ሪፖርት',
      'programs' => isEn ? 'Programs Report' : 'የፕሮግራሞች ሪፖርት',
      'borrowings' => isEn ? 'Borrowings Report' : 'የውሰት ሪፖርት',
      'inventory' => isEn ? 'Inventory Report' : 'የንብረት ክምችት ሪፖርት',
      'inventory-transactions' => isEn ? 'Stock Movements Report' : 'የክምችት እንቅስቃሴ ሪፖርት',
      'inventory-fines' => isEn ? 'Inventory Fines Report' : 'የቅጣት ሪፖርት',
      'notifications' => isEn ? 'Notifications Report' : 'የማሳወቂያዎች ሪፖርት',
      'admin-activity' => isEn ? 'Admin Activity Report' : 'የአስተዳዳሪ እንቅስቃሴ ሪፖርት',
      'audit-logs' => isEn ? 'Audit Logs Report' : 'የኦዲት መዝገብ ሪፖርት',
      'activity-logs' => isEn ? 'Activity Logs Report' : 'የእንቅስቃሴ መዝገብ ሪፖርት',
      'contributions' => isEn ? 'Contributions Report' : 'የወርሃዊ መዋጮ ሪፖርት',
      'selection' => isEn ? 'Selection Results Report' : 'የምርጫ ውጤት ሪፖርት',
      'mezmur-selection' => isEn ? 'Mezmur Selection Report' : 'የመዝሙር ምርጫ ሪፖርት',
      'projects' => isEn ? 'Projects & Tasks Report' : 'የፕሮጀክቶች ሪፖርት',
      'education' => isEn ? 'Education & Exam Report' : 'የትምህርት እና ፈተና ሪፖርት',
      'education-marks' => isEn ? 'Student Marks Report' : 'የተማሪዎች ውጤት ሪፖርት',
      'education-scores' => isEn ? 'Academic & Engagement Scores' : 'የትምህርት ነጥብ ሪፖርት',
      'education-activity' => isEn ? 'Education Activity Report' : 'የትምህርት እንቅስቃሴ ሪፖርት',
      'education-exam' => isEn ? 'Exam Attempts Report' : 'የፈተና ሙከራዎች ሪፖርት',
      'library-inventory' => isEn ? 'Library Inventory Report' : 'የቤተ-መጻሕፍት ንብረት ሪፖርት',
      'library-loans' => isEn ? 'Library Loans Report' : 'የቤተ-መጻሕፍት ውሰት ሪፖርት',
      'library-overdue' => isEn ? 'Overdue Library Loans' : 'ጊዜ ያለፈባቸው መጻሕፍት ሪፖርት',
      _ => isEn ? 'Export Report' : 'ሪፖርት ወደ ውጭ ላክ',
    };

/// Context-specific filter, live preview, and format export sheet.
class ReportExportSheet extends ConsumerStatefulWidget {
  const ReportExportSheet({super.key, required this.primary, this.extra = const []});
  final ExtraReport primary;
  final List<ExtraReport> extra;

  @override
  ConsumerState<ReportExportSheet> createState() => _ReportExportSheetState();
}

class _ReportExportSheetState extends ConsumerState<ReportExportSheet> {
  late List<ExtraReport> _reports;
  int _selectedIdx = 0;

  // Context-locked IDs passed from page (e.g. selection_id, quiz_id) preserved on clear
  final Map<String, dynamic> _locked = {};
  final Map<String, dynamic> _filters = {};
  final _qCtrl = TextEditingController();
  final _periodCtrl = TextEditingController();
  final _actionCtrl = TextEditingController();

  // Reference data
  List<Json> _departments = const [];
  List<RoleModel> _roles = const [];
  List<Program> _programs = const [];
  List<Json> _classes = const [];
  List<CategoryNode> _categories = const [];
  bool _loadingRefs = false;

  // Live preview
  bool _loadingPreview = false;
  Json? _preview;
  String? _previewError;

  ExtraReport get _active => _reports[_selectedIdx];
  String get _kind => _active.kind;

  @override
  void initState() {
    super.initState();
    _reports = [widget.primary, ...widget.extra];
    _initFromReport(_active);
    _loadReferenceData();
    _fetchPreview();
  }

  @override
  void dispose() {
    _qCtrl.dispose();
    _periodCtrl.dispose();
    _actionCtrl.dispose();
    super.dispose();
  }

  void _initFromReport(ExtraReport r) {
    _filters.clear();
    _locked.clear();
    final initial = r.filters?.call() ?? const <String, dynamic>{};
    for (final e in initial.entries) {
      if (e.value == null || '${e.value}'.trim().isEmpty) continue;
      if (e.key == 'selection_id' || e.key == 'quiz_id') {
        _locked[e.key] = e.value;
      } else {
        _filters[e.key] = e.value;
      }
    }
    _qCtrl.text = '${_filters['q'] ?? _filters['student'] ?? ''}';
    _periodCtrl.text = '${_filters['period'] ?? ''}';
    _actionCtrl.text = '${_filters['action'] ?? ''}';
  }

  Future<void> _loadReferenceData() async {
    setState(() => _loadingRefs = true);
    final adminRepo = ref.read(adminRepositoryProvider);
    final eduRepo = ref.read(eduRepositoryProvider);
    final orgRepo = ref.read(orgRepositoryProvider);
    try {
      final futures = <Future<void>>[
        if (_needsDepartment(_kind))
          orgRepo.departments().then((d) => _departments = d).catchError((_) => <Json>[]),
        if (_kind == 'users')
          adminRepo.roles().then((r) => _roles = r).catchError((_) => <RoleModel>[]),
        if (_kind == 'attendance')
          adminRepo.programs().then((p) => _programs = p.items).catchError((_) => <Program>[]),
        if (_kind.startsWith('education') || _kind == 'attendance')
          eduRepo.adminClasses().then((c) => _classes = c).catchError((_) => <Json>[]),
        if (_kind == 'programs' || _kind == 'mezmurs')
          adminRepo.categoryTree().then((c) => _categories = c).catchError((_) => <CategoryNode>[]),
      ];
      await Future.wait(futures);
    } finally {
      if (mounted) setState(() => _loadingRefs = false);
    }
  }

  Json _buildQueryMap() {
    final out = <String, dynamic>{..._locked, ..._filters};
    final qText = _qCtrl.text.trim();
    if (qText.isNotEmpty) {
      if (_kind.startsWith('education')) {
        out['student'] = qText;
      } else {
        out['q'] = qText;
      }
    } else {
      out.remove('q');
      out.remove('student');
    }
    if (_kind == 'contributions') {
      final pText = _periodCtrl.text.trim();
      if (pText.isNotEmpty) out['period'] = pText;
    }
    if (_kind == 'audit-logs' || _kind == 'activity-logs' || _kind == 'admin-activity') {
      final aText = _actionCtrl.text.trim();
      if (aText.isNotEmpty) {
        out['action'] = aText;
      } else {
        out.remove('action');
      }
    }
    out.removeWhere((_, v) => v == null || '$v'.trim().isEmpty);
    return out;
  }

  Future<void> _fetchPreview() async {
    setState(() {
      _loadingPreview = true;
      _previewError = null;
    });
    try {
      final res = await ref.read(adminRepositoryProvider).previewReport(_kind, filter: _buildQueryMap());
      if (mounted) {
        setState(() {
          _preview = res;
          _loadingPreview = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _previewError = '$e';
          _loadingPreview = false;
        });
      }
    }
  }

  void _clearFilters() {
    setState(() {
      _filters.clear();
      _qCtrl.clear();
      _periodCtrl.clear();
      _actionCtrl.clear();
    });
    _fetchPreview();
  }

  bool _needsDateRange(String k) => !{
        'contributions',
        'selection',
        'mezmur-selection',
        'education-marks',
        'education-scores',
        'education-activity',
        'education-exam',
        'library-inventory',
      }.contains(k);

  bool _needsDepartment(String k) => {
        'users',
        'mezmurs',
        'attendance',
        'programs',
        'borrowings',
        'inventory',
        'inventory-transactions',
        'inventory-fines',
        'contributions',
        'selection',
        'mezmur-selection',
        'projects',
        'education-marks',
        'library-loans',
        'library-overdue',
      }.contains(k);

  Future<void> _pickDate(String key) async {
    final current = DateTime.tryParse('${_filters[key] ?? ''}');
    final picked = await showEthiopianDatePicker(
      context: context,
      initialDate: current ?? DateTime.now(),
      firstDate: DateTime(2015),
      lastDate: DateTime(2035),
    );
    if (picked == null) return;
    setState(() {
      _filters[key] = picked.toIso8601String().substring(0, 10);
    });
    _fetchPreview();
  }

  String _activeCriteriaText(bool isEn) {
    final q = _buildQueryMap();
    final parts = <String>[];
    if (q['department_id'] != null) {
      final dep = _departments.where((d) => '${d['id']}' == '${q['department_id']}').firstOrNull;
      parts.add('${isEn ? 'Dept' : 'ክፍል'}: ${dep?['name'] ?? q['department_id']}');
    }
    if (q['role_id'] != null) {
      final r = _roles.where((x) => '${x.id}' == '${q['role_id']}').firstOrNull;
      parts.add('${isEn ? 'Role' : 'ሚና'}: ${r?.name ?? q['role_id']}');
    }
    if (q['program_id'] != null) {
      final p = _programs.where((x) => '${x.id}' == '${q['program_id']}').firstOrNull;
      parts.add('${isEn ? 'Program' : 'ፕሮግራም'}: ${p?.title ?? q['program_id']}');
    }
    if (q['class_id'] != null) {
      final c = _classes.where((x) => '${x['id']}' == '${q['class_id']}').firstOrNull;
      parts.add('${isEn ? 'Class' : 'ክፍል'}: ${c?['name'] ?? q['class_id']}');
    }
    if (q['status'] != null) parts.add('${isEn ? 'Status' : 'ሁኔታ'}: ${q['status']}');
    if (q['stock_status'] != null) parts.add('${isEn ? 'Stock' : 'ክምችት'}: ${q['stock_status']}');
    if (q['result'] != null) parts.add('${isEn ? 'Result' : 'ውጤት'}: ${q['result']}');
    if (q['module'] != null) parts.add('${isEn ? 'Module' : 'ክፍል'}: ${q['module']}');
    if (q['period'] != null) parts.add('${isEn ? 'Period' : 'ወር'}: ${q['period']}');
    if (q['from'] != null || q['to'] != null) {
      parts.add('${isEn ? 'Date' : 'ቀን'}: ${q['from'] ?? '…'} – ${q['to'] ?? '…'}');
    }
    if (q['q'] != null || q['student'] != null) {
      parts.add('${isEn ? 'Search' : 'ፍለጋ'}: "${q['q'] ?? q['student']}"');
    }
    if (parts.isEmpty) {
      return isEn ? 'All records (default dataset — no filters applied)' : 'ሁሉም መዝገቦች (ማጣሪያ አልተመረጠም)';
    }
    return parts.join(' | ');
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final isEn = l.isEn;
    final p = context.palette;
    final fmts = _active.formats;
    final matching = _preview?['matching_records'];

    return ConstrainedBox(
      constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(context).height * 0.88),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 14, 12, 8),
            child: Row(
              children: [
                const Icon(Icons.tune_rounded, color: AppColors.maroon),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(isEn ? 'Filter & Export Report' : 'ሪፖርት አጣራ እና አውርድ', style: context.serif(18, weight: FontWeight.w700)),
                      Text(_active.label, style: context.sans(12, color: p.muted)),
                    ],
                  ),
                ),
                IconButton(icon: const Icon(Icons.close_rounded), onPressed: () => Navigator.of(context).pop()),
              ],
            ),
          ),
          if (_reports.length > 1)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: SegmentedButton<int>(
                showSelectedIcon: false,
                segments: [for (var i = 0; i < _reports.length; i++) ButtonSegment(value: i, label: Text(_reports[i].label, overflow: TextOverflow.ellipsis))],
                selected: {_selectedIdx},
                onSelectionChanged: (s) {
                  setState(() {
                    _selectedIdx = s.first;
                    _initFromReport(_active);
                  });
                  _loadReferenceData();
                  _fetchPreview();
                },
              ),
            ),
          // Active filters & live preview banner
          Container(
            width: double.infinity,
            margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: p.fill,
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: p.border),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(Icons.fact_check_outlined, size: 16, color: AppColors.maroon),
                    const SizedBox(width: 6),
                    Expanded(
                      child: _loadingPreview
                          ? Text(isEn ? 'Checking matching records…' : 'መዝገቦችን በመፈተሽ ላይ…', style: context.sans(12, weight: FontWeight.w600))
                          : _previewError != null
                              ? Text(isEn ? 'Preview unavailable' : 'ቅድመ-እይታ አልተገኘም', style: context.sans(12, color: AppColors.danger))
                              : Text(
                                  isEn ? 'Matching records: ${matching ?? 0}' : 'ተዛማጅ መዝገቦች: ${matching ?? 0}',
                                  style: context.sans(13, weight: FontWeight.w700, color: AppColors.maroon),
                                ),
                    ),
                    if (_loadingRefs || _loadingPreview)
                      const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2)),
                  ],
                ),
                const SizedBox(height: 4),
                Text(_activeCriteriaText(isEn), style: context.sans(11.5, color: p.muted)),
              ],
            ),
          ),
          Flexible(
            child: ListView(
              shrinkWrap: true,
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
              children: [
                // Search box
                TextField(
                  controller: _qCtrl,
                  decoration: InputDecoration(
                    labelText: isEn ? 'Search (name, ID, code, keyword)' : 'ፈልግ (ስም፣ መለያ፣ ቃል)',
                    prefixIcon: const Icon(Icons.search_rounded),
                    isDense: true,
                  ),
                  onSubmitted: (_) => _fetchPreview(),
                ),
                const SizedBox(height: 10),
                // Date range
                if (_needsDateRange(_kind))
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            icon: const Icon(Icons.calendar_today_outlined, size: 16),
                            label: Text(_filters['from'] != null ? '${isEn ? 'From' : 'ከ'}: ${_filters['from']}' : (isEn ? 'Start Date' : 'መጀመሪያ ቀን')),
                            onPressed: () => _pickDate('from'),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: OutlinedButton.icon(
                            icon: const Icon(Icons.calendar_today_outlined, size: 16),
                            label: Text(_filters['to'] != null ? '${isEn ? 'To' : 'እስከ'}: ${_filters['to']}' : (isEn ? 'End Date' : 'መጨረሻ ቀን')),
                            onPressed: () => _pickDate('to'),
                          ),
                        ),
                      ],
                    ),
                  ),
                // Period (contributions)
                if (_kind == 'contributions')
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: TextField(
                      controller: _periodCtrl,
                      decoration: InputDecoration(
                        labelText: isEn ? 'Ethiopian Period (YYYY-MM)' : 'የኢትዮጵያ ወር (YYYY-MM)',
                        hintText: '2019-03',
                        isDense: true,
                      ),
                      onSubmitted: (_) => _fetchPreview(),
                    ),
                  ),
                // Department dropdown
                if (_needsDepartment(_kind) && _departments.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: DropdownButtonFormField<int?>(
                      initialValue: int.tryParse('${_filters['department_id'] ?? ''}'),
                      decoration: InputDecoration(labelText: isEn ? 'Department' : 'ክፍል', isDense: true),
                      items: [
                        DropdownMenuItem<int?>(value: null, child: Text(l.all)),
                        for (final d in _departments)
                          DropdownMenuItem<int?>(value: int.tryParse('${d['id']}'), child: Text('${d['name'] ?? d['title'] ?? d['id']}')),
                      ],
                      onChanged: (v) {
                        setState(() => v == null ? _filters.remove('department_id') : _filters['department_id'] = v);
                        _fetchPreview();
                      },
                    ),
                  ),
                // Role dropdown (users)
                if (_kind == 'users' && _roles.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: DropdownButtonFormField<int?>(
                      initialValue: int.tryParse('${_filters['role_id'] ?? ''}'),
                      decoration: InputDecoration(labelText: isEn ? 'Role' : 'ሚና', isDense: true),
                      items: [
                        DropdownMenuItem<int?>(value: null, child: Text(l.all)),
                        for (final r in _roles) DropdownMenuItem<int?>(value: r.id, child: Text(r.name)),
                      ],
                      onChanged: (v) {
                        setState(() => v == null ? _filters.remove('role_id') : _filters['role_id'] = v);
                        _fetchPreview();
                      },
                    ),
                  ),
                // Program dropdown (attendance)
                if (_kind == 'attendance' && _programs.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: DropdownButtonFormField<int?>(
                      initialValue: int.tryParse('${_filters['program_id'] ?? ''}'),
                      decoration: InputDecoration(labelText: isEn ? 'Program' : 'ፕሮግራም', isDense: true),
                      items: [
                        DropdownMenuItem<int?>(value: null, child: Text(l.all)),
                        for (final pr in _programs) DropdownMenuItem<int?>(value: pr.id, child: Text(pr.title, overflow: TextOverflow.ellipsis)),
                      ],
                      onChanged: (v) {
                        setState(() => v == null ? _filters.remove('program_id') : _filters['program_id'] = v);
                        _fetchPreview();
                      },
                    ),
                  ),
                // Class dropdown (education / attendance)
                if ((_kind.startsWith('education') || _kind == 'attendance') && _classes.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: DropdownButtonFormField<int?>(
                      initialValue: int.tryParse('${_filters['class_id'] ?? ''}'),
                      decoration: InputDecoration(labelText: isEn ? 'Class' : 'ክፍል (ትምህርት)', isDense: true),
                      items: [
                        DropdownMenuItem<int?>(value: null, child: Text(l.all)),
                        for (final c in _classes) DropdownMenuItem<int?>(value: int.tryParse('${c['id']}'), child: Text('${c['name']}')),
                      ],
                      onChanged: (v) {
                        setState(() => v == null ? _filters.remove('class_id') : _filters['class_id'] = v);
                        _fetchPreview();
                      },
                    ),
                  ),
                // Category dropdown (programs / mezmurs)
                if ((_kind == 'programs' || _kind == 'mezmurs') && _categories.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: DropdownButtonFormField<int?>(
                      initialValue: int.tryParse('${_filters['category_id'] ?? ''}'),
                      decoration: InputDecoration(labelText: isEn ? 'Category' : 'ምድብ', isDense: true),
                      items: [
                        DropdownMenuItem<int?>(value: null, child: Text(l.all)),
                        for (final c in _categories) DropdownMenuItem<int?>(value: c.id, child: Text(c.name)),
                      ],
                      onChanged: (v) {
                        setState(() => v == null ? _filters.remove('category_id') : _filters['category_id'] = v);
                        _fetchPreview();
                      },
                    ),
                  ),
                // Context-specific status / enum dropdowns
                ..._buildContextDropdowns(isEn, l),
                // Action text filter for logs
                if (_kind == 'audit-logs' || _kind == 'activity-logs' || _kind == 'admin-activity')
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: TextField(
                      controller: _actionCtrl,
                      decoration: InputDecoration(labelText: isEn ? 'Action' : 'ድርጊት', isDense: true),
                      onSubmitted: (_) => _fetchPreview(),
                    ),
                  ),
              ],
            ),
          ),
          const Divider(height: 1),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 14),
            child: Column(
              children: [
                Row(
                  children: [
                    TextButton.icon(
                      icon: const Icon(Icons.clear_all_rounded, size: 18),
                      label: Text(isEn ? 'Clear Filters' : 'ማጣሪያ አጽዳ'),
                      onPressed: _clearFilters,
                    ),
                    const Spacer(),
                    OutlinedButton.icon(
                      icon: const Icon(Icons.refresh_rounded, size: 18),
                      label: Text(isEn ? 'Apply Filters' : 'ማጣሪያ ተግብር'),
                      onPressed: _fetchPreview,
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    if (fmts.contains('pdf'))
                      Expanded(
                        child: FilledButton.icon(
                          icon: const Icon(Icons.picture_as_pdf_outlined, size: 18),
                          label: const Text('PDF'),
                          onPressed: () => _doExport('pdf'),
                        ),
                      ),
                    if (fmts.contains('pdf') && fmts.contains('xlsx')) const SizedBox(width: 8),
                    if (fmts.contains('xlsx'))
                      Expanded(
                        child: OutlinedButton.icon(
                          icon: const Icon(Icons.grid_on_rounded, size: 18),
                          label: const Text('Excel'),
                          onPressed: () => _doExport('xlsx'),
                        ),
                      ),
                    if (fmts.contains('csv')) ...[
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          icon: const Icon(Icons.table_rows_outlined, size: 18),
                          label: const Text('CSV'),
                          onPressed: () => _doExport('csv'),
                        ),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _doExport(String format) async {
    final query = _buildQueryMap();
    Navigator.of(context).pop();
    await ReportExportButton.runExport(context, ref, _kind, format, query);
  }

  List<Widget> _buildContextDropdowns(bool isEn, AppLocalizations l) {
    Widget dd(String key, String label, List<(String, String)> options) => Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: DropdownButtonFormField<String?>(
            initialValue: _filters[key]?.toString(),
            decoration: InputDecoration(labelText: label, isDense: true),
            items: [
              DropdownMenuItem<String?>(value: null, child: Text(l.all)),
              for (final o in options) DropdownMenuItem<String?>(value: o.$1, child: Text(o.$2)),
            ],
            onChanged: (v) {
              setState(() => v == null ? _filters.remove(key) : _filters[key] = v);
              _fetchPreview();
            },
          ),
        );

    return switch (_kind) {
      'users' => [
          dd('status', isEn ? 'Account Status' : 'የመለያ ሁኔታ', [
            ('active', isEn ? 'Active' : 'ንቁ'),
            ('pending', isEn ? 'Pending' : 'በመጠባበቅ ላይ'),
            ('suspended', isEn ? 'Suspended' : 'የታገደ'),
          ]),
          dd('member_group', isEn ? 'Member Group' : 'የአባል ቡድን', [
            ('children', isEn ? 'Children' : 'ሕፃናት'),
            ('youth', isEn ? 'Youth' : 'ወጣቶች'),
            ('adult', isEn ? 'Adult' : 'አዋቂዎች'),
          ]),
          dd('gender', isEn ? 'Gender' : 'ጾታ', [
            ('male', isEn ? 'Male' : 'ወንድ'),
            ('female', isEn ? 'Female' : 'ሴት'),
          ]),
        ],
      'attendance' => [
          dd('status', isEn ? 'Attendance Status' : 'የመገኘት ሁኔታ', [
            ('present', isEn ? 'Present' : 'ተገኝቷል'),
            ('excused', isEn ? 'Excused' : 'በፈቃድ'),
            ('absent', isEn ? 'Absent' : 'ቀሪ'),
          ]),
          dd('via', isEn ? 'Attendance Type' : 'የመገኘት ዓይነት', [
            ('qr', 'QR'),
            ('manual', isEn ? 'Manual' : 'በእጅ'),
          ]),
          dd('member_group', isEn ? 'Member Group' : 'የአባል ቡድን', [
            ('children', isEn ? 'Children' : 'ሕፃናት'),
            ('youth', isEn ? 'Youth' : 'ወጣቶች'),
            ('adult', isEn ? 'Adult' : 'አዋቂዎች'),
          ]),
        ],
      'programs' => [
          dd('status', isEn ? 'Program Status' : 'የፕሮግራም ሁኔታ', [
            ('published', isEn ? 'Published' : 'የታተመ'),
            ('draft', isEn ? 'Draft' : 'ረቂቅ'),
            ('archived', isEn ? 'Archived' : 'የተቀመጠ'),
          ]),
        ],
      'borrowings' => [
          dd('status', isEn ? 'Borrowing Status' : 'የውሰት ሁኔታ', [
            ('active', isEn ? 'Active' : 'ንቁ'),
            ('partially_returned', isEn ? 'Partially Returned' : 'በከፊል የተመለሰ'),
            ('returned', isEn ? 'Returned' : 'የተመለሰ'),
            ('cancelled', isEn ? 'Cancelled' : 'የተሰረዘ'),
          ]),
        ],
      'inventory' => [
          dd('status', isEn ? 'Item Status' : 'የዕቃ ሁኔታ', [
            ('active', isEn ? 'Active' : 'ንቁ'),
            ('inactive', isEn ? 'Inactive' : 'ቦዘኔ'),
            ('archived', isEn ? 'Archived' : 'የተቀመጠ'),
          ]),
          dd('stock_status', isEn ? 'Stock Status' : 'የክምችት ሁኔታ', [
            ('low_stock', isEn ? 'Low Stock' : 'ዝቅተኛ ክምችት'),
            ('available', isEn ? 'Available' : 'ይገኛል'),
            ('out_of_stock', isEn ? 'Out of Stock' : 'አልቋል'),
          ]),
        ],
      'inventory-transactions' => [
          dd('movement_type', isEn ? 'Movement Type' : 'የእንቅስቃሴ ዓይነት', [
            ('purchase', isEn ? 'Purchase' : 'ግዢ'),
            ('donation', isEn ? 'Donation' : 'ልገሳ'),
            ('receipt', isEn ? 'Receipt' : 'ገቢ'),
            ('consume', isEn ? 'Consume' : 'ወጪ'),
            ('damage', isEn ? 'Damage' : 'ጉዳት'),
            ('loss', isEn ? 'Loss' : 'መጥፋት'),
            ('adjustment', isEn ? 'Adjustment' : 'ማስተካከያ'),
          ]),
        ],
      'inventory-fines' => [
          dd('status', isEn ? 'Fine Status' : 'የቅጣት ሁኔታ', [
            ('outstanding', isEn ? 'Outstanding' : 'ያልተከፈለ'),
            ('paid', isEn ? 'Paid' : 'የተከፈለ'),
            ('waived', isEn ? 'Waived' : 'የተተወ'),
            ('disputed', isEn ? 'Disputed' : 'ክርክር ያለበት'),
          ]),
          dd('fine_type', isEn ? 'Fine Type' : 'የቅጣት ዓይነት', [
            ('overdue', isEn ? 'Overdue' : 'ጊዜ ያለፈበት'),
            ('damage', isEn ? 'Damage' : 'ጉዳት'),
            ('loss', isEn ? 'Loss' : 'መጥፋት'),
          ]),
        ],
      'contributions' => [
          dd('status', isEn ? 'Payment Status' : 'የክፍያ ሁኔታ', [
            ('paid', isEn ? 'Paid' : 'የተከፈለ'),
            ('unpaid', isEn ? 'Unpaid' : 'ያልተከፈለ'),
          ]),
          dd('member_type', isEn ? 'Member Type' : 'የአባል ዓይነት', [
            ('student', isEn ? 'Student' : 'ተማሪ'),
            ('worker', isEn ? 'Worker' : 'ሠራተኛ'),
          ]),
        ],
      'selection' => [
          dd('result', isEn ? 'Selection Result' : 'የምርጫ ውጤት', [
            ('qualified', isEn ? 'Qualified' : 'ብቁ'),
            ('not_qualified', isEn ? 'Not Qualified' : 'ያልበቃ'),
          ]),
        ],
      'mezmur-selection' => [
          dd('result', isEn ? 'Result Status' : 'የውጤት ሁኔታ', [
            ('pass', isEn ? 'Pass' : 'አልፏል'),
            ('fail', isEn ? 'Fail' : 'አላለፈም'),
          ]),
          dd('participation', isEn ? 'Attendance Qualification' : 'የመዝሙር ተሳትፎ', [
            ('participated', isEn ? 'Participated' : 'ተሳትፏል'),
            ('not_participated', isEn ? 'Not Participated' : 'አልተሳተፈም'),
            ('pending', isEn ? 'Pending' : 'በመጠባበቅ ላይ'),
          ]),
        ],
      'audit-logs' || 'activity-logs' => [
          dd('module', isEn ? 'Module' : 'ክፍል', [
            ('education', isEn ? 'Education' : 'ትምህርት'),
            ('mezmur', isEn ? 'Mezmur' : 'መዝሙር'),
            ('attendance', isEn ? 'Attendance' : 'መገኘት'),
            ('programs', isEn ? 'Programs' : 'ፕሮግራሞች'),
            ('library', isEn ? 'Library' : 'ቤተ-መጻሕፍት'),
            ('selection', isEn ? 'Selection' : 'ምርጫ'),
            ('finance', isEn ? 'Finance' : 'ፋይናንስ'),
            ('system', isEn ? 'System' : 'ሲስተም'),
          ]),
        ],
      'library-inventory' => [
          dd('status', isEn ? 'Copy Status' : 'የቅጂ ሁኔታ', [
            ('available', isEn ? 'Available' : 'ይገኛል'),
            ('on_loan', isEn ? 'On Loan' : 'በውሰት'),
            ('lost', isEn ? 'Lost' : 'የጠፋ'),
            ('withdrawn', isEn ? 'Withdrawn' : 'የተሰረዘ'),
          ]),
          dd('condition', isEn ? 'Condition' : 'ሁኔታ', [
            ('good', isEn ? 'Good' : 'ጥሩ'),
            ('fair', isEn ? 'Fair' : 'መካከለኛ'),
            ('poor', isEn ? 'Poor' : 'ደካማ'),
            ('damaged', isEn ? 'Damaged' : 'የተጎዳ'),
          ]),
        ],
      'library-loans' => [
          dd('status', isEn ? 'Loan Status' : 'የውሰት ሁኔታ', [
            ('active', isEn ? 'Active' : 'ንቁ'),
            ('returned', isEn ? 'Returned' : 'የተመለሰ'),
            ('overdue', isEn ? 'Overdue' : 'ጊዜ ያለፈበት'),
          ]),
        ],
      'education' || 'education-marks' => [
          dd('mark_status', isEn ? 'Mark Status' : 'የውጤት ሁኔታ', [
            ('draft', isEn ? 'Draft' : 'ረቂቅ'),
            ('submitted', isEn ? 'Submitted' : 'የቀረበ'),
            ('approved', isEn ? 'Approved' : 'የጸደቀ'),
            ('published', isEn ? 'Published' : 'የታተመ'),
          ]),
        ],
      'education-exam' => [
          dd('status', isEn ? 'Attempt Status' : 'የሙከራ ሁኔታ', [
            ('graded', isEn ? 'Graded' : 'የተመዘገበ'),
            ('submitted', isEn ? 'Submitted' : 'የቀረበ'),
            ('in_progress', isEn ? 'In Progress' : 'በሂደት ላይ'),
          ]),
        ],
      'projects' => [
          dd('project_status', isEn ? 'Project Status' : 'የፕሮጀክት ሁኔታ', [
            ('active', isEn ? 'Active' : 'ንቁ'),
            ('completed', isEn ? 'Completed' : 'የተጠናቀቀ'),
            ('on_hold', isEn ? 'On Hold' : 'የቆመ'),
          ]),
          dd('budget_status', isEn ? 'Budget Status' : 'የበጀት ሁኔታ', [
            ('within', isEn ? 'Within Budget' : 'በበጀት ውስጥ'),
            ('over', isEn ? 'Over Budget' : 'ከበጀት በላይ'),
          ]),
        ],
      _ => const [],
    };
  }
}
