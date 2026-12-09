import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mezmur_zelideta/core/l10n/l10n.dart';
import 'package:mezmur_zelideta/core/network/api_client.dart';
import 'package:mezmur_zelideta/features/admin/report_export.dart';
import 'package:mezmur_zelideta/models/activity.dart';
import 'package:mezmur_zelideta/models/admin.dart';
import 'package:mezmur_zelideta/models/content.dart';
import 'package:mezmur_zelideta/models/json.dart';
import 'package:mezmur_zelideta/repositories/admin_repository.dart';
import 'package:mezmur_zelideta/repositories/providers.dart';
import 'package:mezmur_zelideta/repositories/superapp_repositories.dart';

class _FakeAdminRepo implements AdminRepository {
  final List<Json> previewCalls = [];

  @override
  Future<Json> previewReport(String kind, {Json filter = const {}}) async {
    previewCalls.add({'kind': kind, 'filter': Map<String, dynamic>.from(filter)});
    if (filter['status'] == 'absent') {
      return {'kind': kind, 'matching_records': 3, 'summary': [], 'filters': filter};
    }
    return {'kind': kind, 'matching_records': 12, 'summary': [], 'filters': filter};
  }

  @override
  Future<List<RoleModel>> roles() async => [];

  @override
  Future<Paged<Program>> programs({String? q, String? status, int page = 1}) async =>
      const Paged(items: [], page: 1, pages: 1, total: 0);

  @override
  Future<List<CategoryNode>> categoryTree() async => [];

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _FakeEduRepo implements EduRepository {
  @override
  Future<List<Json>> adminClasses({String? status, int? academicYearId}) async => [];

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _FakeOrgRepo implements OrgRepository {
  @override
  Future<List<Json>> departments() async => [
        {'id': 5, 'name': 'Choir'},
        {'id': 6, 'name': 'Education'},
      ];

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  testWidgets('ReportExportButton opens filter sheet, shows active filters & preview count, and supports clear', (tester) async {
    final fakeAdmin = _FakeAdminRepo();
    final fakeEdu = _FakeEduRepo();
    final fakeOrg = _FakeOrgRepo();

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          adminRepositoryProvider.overrideWithValue(fakeAdmin),
          eduRepositoryProvider.overrideWithValue(fakeEdu),
          orgRepositoryProvider.overrideWithValue(fakeOrg),
        ],
        child: MaterialApp(
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          locale: const Locale('en'),
          home: Scaffold(
            appBar: AppBar(
              actions: [
                ReportExportButton(
                  kind: 'attendance',
                  filters: () => {'department_id': 5, 'status': 'present'},
                ),
              ],
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.byKey(const ValueKey('export-attendance')));
    await tester.pumpAndSettle();

    expect(find.text('Filter & Export Report'), findsOneWidget);
    expect(find.text('Matching records: 12'), findsOneWidget);
    expect(find.textContaining('Dept: Choir'), findsOneWidget);
    expect(find.textContaining('Status: present'), findsOneWidget);
    expect(find.text('PDF'), findsOneWidget);
    expect(find.text('Excel'), findsOneWidget);
    expect(find.text('CSV'), findsOneWidget);

    await tester.tap(find.text('Clear Filters'));
    await tester.pumpAndSettle();

    expect(find.textContaining('All records'), findsOneWidget);
    expect(fakeAdmin.previewCalls.last['filter'], isEmpty);
  });
}
