import 'dart:io';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:mezmur_zelideta/core/network/api_client.dart';
import 'package:mezmur_zelideta/core/storage/secure_store.dart';
import 'package:mezmur_zelideta/core/theme/app_theme.dart';
import 'package:mezmur_zelideta/features/admin/admin_home.dart';
import 'package:mezmur_zelideta/features/auth/session.dart';
import 'package:mezmur_zelideta/features/edu/edu_academic_calendar.dart';
import 'package:mezmur_zelideta/features/edu/edu_admin_panel.dart';
import 'package:mezmur_zelideta/features/edu/edu_results_screens.dart';
import 'package:mezmur_zelideta/features/guidance/guidance_center_screen.dart';
import 'package:mezmur_zelideta/l10n/app_localizations.dart';
import 'package:mezmur_zelideta/models/user.dart';
import 'package:mezmur_zelideta/repositories/admin_repository.dart';
import 'package:mezmur_zelideta/repositories/guidance_repository.dart';
import 'package:mezmur_zelideta/repositories/providers.dart';
import 'package:mezmur_zelideta/repositories/superapp_repositories.dart';

import 'fakes.dart';

const _qaAdmin = AppUser(
  id: 89,
  fullName: 'QA Super Admin',
  phone: '+251999000001',
  accountType: 'admin',
  roleSlug: 'super_admin',
  roleName: 'Super Administrator',
  roleLevel: 100,
  permissions: {
    'users.view', 'users.create', 'users.update', 'users.reset_device',
    'mezmurs.create', 'mezmurs.update', 'programs.manage', 'attendance.manage',
    'education.manage', 'education.classes', 'education.curriculum', 'education.marks',
    'education.certify', 'education.reports', 'selection.configure', 'selection.review',
    'library.circulate', 'reports.export', 'guidance.manage', 'settings.manage',
  },
);

class _AdminSession extends SessionController {
  @override
  SessionState build() => const SignedIn(_qaAdmin);
}

Future<ApiClient> _api() async {
  FlutterSecureStorage.setMockInitialValues({'access_token': 't', 'refresh_token': 'r', 'token_scope': 'app', 'device_id': 'qa-admin'});
  final store = SecureStore();
  await store.load();
  final adapter = FakeAdapter((req) {
    final p = req.path;
    if (p.contains('/admin/dashboard')) {
      return (status: 200, body: ok({
        'members': 412,
        'active_classes': 12,
        'pending_registrations': 4,
        'open_borrowings': 9,
      }));
    }
    if (p.contains('/admin/permissions/summary')) {
      return (status: 200, body: ok({'pending_requests': 2, 'pending_corrections': 1}));
    }
    if (p.contains('/edu/admin/academic-years')) {
      return (status: 200, body: ok([
        {'id': 1, 'name': '2019 ዓ.ም (2026/27)', 'eth_year': 2019, 'is_current': true, 'status': 'active', 'terms_count': 2},
      ]));
    }
    if (p.contains('/edu/admin/levels')) {
      return (status: 200, body: ok([
        {'id': 1, 'name': '7ኛ ክፍል', 'name_en': 'Grade 7', 'grade_number': 7},
        {'id': 2, 'name': '8ኛ ክፍል', 'name_en': 'Grade 8', 'grade_number': 8},
      ]));
    }
    if (p.contains('/edu/certificates') || p.contains('/edu/my-certificates')) {
      return (status: 200, body: ok([
        {'id': 1, 'course_name': 'ነገረ ሃይማኖት (Theology)', 'user_name': 'QA Student', 'status': 'valid', 'number': 'MH-2019-001', 'verify_code': 'VER-9921'},
      ]));
    }
    if (p.contains('/edu/retakes')) {
      return (status: 200, body: ok([
        {'id': 1, 'course_name': 'መጽሐፍ ቅዱስ ጥናት', 'user_name': 'QA Student', 'status': 'pending', 'note': 'Medical absence on final exam'},
      ]));
    }
    if (p.contains('/guidance/tours/progress')) {
      return (status: 200, body: ok({'completed_tours': ['welcome_tour']}));
    }
    if (p.contains('/guidance')) {
      return (status: 200, body: ok([]));
    }
    return (status: 200, body: ok([]));
  });
  return ApiClient(store, dio: Dio(BaseOptions(baseUrl: 'http://test/api/v1'))..httpClientAdapter = adapter);
}

Widget _wrap(Widget child, ApiClient api, SharedPreferences prefs) => ProviderScope(
      overrides: [
        currentUserProvider.overrideWithValue(_qaAdmin),
        sessionProvider.overrideWith(_AdminSession.new),
        adminRepositoryProvider.overrideWithValue(AdminRepository(api)),
        eduRepositoryProvider.overrideWithValue(EduRepository(api)),
        guidanceRepositoryProvider.overrideWithValue(GuidanceRepository(api, prefs)),
      ],
      child: MaterialApp(
        debugShowCheckedModeBanner: false,
        theme: AppTheme.light(),
        locale: const Locale('am'),
        supportedLocales: AppLocalizations.supportedLocales,
        localizationsDelegates: const [
          AppLocalizations.delegate,
          GlobalMaterialLocalizations.delegate,
          GlobalWidgetsLocalizations.delegate,
          GlobalCupertinoLocalizations.delegate,
        ],
        home: child,
      ),
    );

void main() {
  setUpAll(() async {
    TestWidgetsFlutterBinding.ensureInitialized();
    Future<void> loadFont(String family, List<String> paths) async {
      final loader = FontLoader(family);
      for (final p in paths) {
        final bytes = File(p).readAsBytesSync();
        loader.addFont(Future.value(ByteData.sublistView(bytes)));
      }
      await loader.load();
    }
    await loadFont('NotoSansEthiopic', [
      'assets/fonts/NotoSansEthiopic-400.ttf',
      'assets/fonts/NotoSansEthiopic-500.ttf',
      'assets/fonts/NotoSansEthiopic-600.ttf',
      'assets/fonts/NotoSansEthiopic-700.ttf',
    ]);
    await loadFont('NotoSerifEthiopic', [
      'assets/fonts/NotoSerifEthiopic-500.ttf',
      'assets/fonts/NotoSerifEthiopic-600.ttf',
      'assets/fonts/NotoSerifEthiopic-700.ttf',
    ]);
  });

  testWidgets('Render Admin Manual Screenshots', (tester) async {

    tester.view.physicalSize = const Size(1080, 2280);
    tester.view.devicePixelRatio = 2.5;
    addTearDown(tester.view.reset);

    final api = await _api();
    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();

    final screens = <(String, Widget)>[
      ('../../project-docs/deliverables/USER_MANUAL_SCREENSHOTS/admin_dashboard.png', const AdminHomeScreen()),
      ('../../project-docs/deliverables/USER_MANUAL_SCREENSHOTS/admin_education_management.png', const EduAdminPanelScreen()),
      ('../../project-docs/deliverables/USER_MANUAL_SCREENSHOTS/admin_guidance_manuals.png', const GuidanceCenterScreen()),
      ('../../project-docs/deliverables/USER_MANUAL_SCREENSHOTS/admin_certificates.png', const EduCertificatesScreen()),
      ('../../project-docs/deliverables/USER_MANUAL_SCREENSHOTS/admin_retakes.png', const EduRetakesScreen()),
      ('../../project-docs/deliverables/USER_MANUAL_SCREENSHOTS/admin_academic_calendar.png', const EduAcademicCalendarScreen()),
    ];

    for (final (path, widget) in screens) {
      await tester.pumpWidget(_wrap(widget, api, prefs));
      await tester.pumpAndSettle();
      await expectLater(find.byType(MaterialApp), matchesGoldenFile(path));
    }
  });
}
