import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../app/router.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../models/guidance.dart';
import '../../models/user.dart';
import '../../repositories/guidance_repository.dart';
import '../auth/session.dart';
import 'target_ui_keys.dart';

/// Predefined UI target keys that screens attach to for spotlight walkthroughs.
class TourKeys {
  static final hubCardEdu = GlobalKey(debugLabel: 'tour_hub_edu');
  static final hubCardMezmur = GlobalKey(debugLabel: 'tour_hub_mezmur');
  static final hubHeader = GlobalKey(debugLabel: 'tour_hub_header');
  static final hubHelpBtn = GlobalKey(debugLabel: 'tour_hub_help_btn');
  static final topBarEduSearch = GlobalKey(debugLabel: 'tour_topbar_edu_search');
  static final topBarNotifications = GlobalKey(debugLabel: 'tour_topbar_notifications');
  static final homeSearch = GlobalKey(debugLabel: 'tour_home_search');
  static final homeCategories = GlobalKey(debugLabel: 'tour_home_categories');
  static final programAlarm = GlobalKey(debugLabel: 'tour_program_alarm');
  static final programsCalendarBtn = GlobalKey(debugLabel: 'tour_programs_calendar');
  static final memberCard = GlobalKey(debugLabel: 'tour_member_card');
  static final adminUsers = GlobalKey(debugLabel: 'tour_admin_users');
  static final adminAttendance = GlobalKey(debugLabel: 'tour_admin_attendance');
  static final adminNotify = GlobalKey(debugLabel: 'tour_admin_notify');
  static final adminReports = GlobalKey(debugLabel: 'tour_admin_reports');

  static final hubSettings = GlobalKey(debugLabel: 'tour_hub_settings');
  static final mezmurPlay = GlobalKey(debugLabel: 'tour_mezmur_play');
  static final programsFilterKey = GlobalKey(debugLabel: 'tour_programs_filter');
  static final programsAttendanceKey = GlobalKey(debugLabel: 'tour_programs_att');
  static final libraryFavoritesTab = GlobalKey(debugLabel: 'tour_lib_fav');
  static final libraryDownloadsTab = GlobalKey(debugLabel: 'tour_lib_down');

  // Education & Library Books & Sinksar interactive button keys
  static final eduHeader = GlobalKey(debugLabel: 'tour_edu_header');
  static final eduLearnHeader = GlobalKey(debugLabel: 'tour_edu_learn_header');
  static final eduClassesHeader = GlobalKey(debugLabel: 'tour_edu_classes_header');
  static final eduProgressHeader = GlobalKey(debugLabel: 'tour_edu_progress_header');
  static final eduAdminHeader = GlobalKey(debugLabel: 'tour_edu_admin_header');
  static final eduAdminBtn = GlobalKey(debugLabel: 'tour_edu_admin_btn');
  static final eduNavHome = GlobalKey(debugLabel: 'tour_edu_nav_home');
  static final eduNavClasses = GlobalKey(debugLabel: 'tour_edu_nav_classes');
  static final eduNavLibrary = GlobalKey(debugLabel: 'tour_edu_nav_library');
  static final eduNavProgress = GlobalKey(debugLabel: 'tour_edu_nav_progress');
  static final eduNavSettings = GlobalKey(debugLabel: 'tour_edu_nav_settings');
  static final eduAssignmentsBtn = GlobalKey(debugLabel: 'tour_edu_assignments_btn');
  static final eduJourneyBtn = GlobalKey(debugLabel: 'tour_edu_journey_btn');
  static final libraryBooksTabs = GlobalKey(debugLabel: 'tour_lib_books_tabs');
  static final myBorrowedBooksTabs = GlobalKey(debugLabel: 'tour_my_borrowed_books_tabs');
  static final sinksarHeader = GlobalKey(debugLabel: 'tour_sinksar_header');
  static final sinksarTodayBtn = GlobalKey(debugLabel: 'tour_sinksar_today_btn');

  static GlobalKey get hubEduCard => hubCardEdu;
  static GlobalKey get hubMezmurCard => hubCardMezmur;
  static GlobalKey get hubSettingsCard => hubSettings;
  static GlobalKey get mezmurSearchBar => homeSearch;
  static GlobalKey get mezmurPlayButton => mezmurPlay;
  static GlobalKey get programsFilter => programsFilterKey;
  static GlobalKey get programsAttendanceBtn => programsAttendanceKey;

  /// Connects string keys from [TargetUiKeyRegistry] (configured in Admin Guidance) to live [GlobalKey]s.
  static final Map<String, GlobalKey> registry = {
    'shared.home.guidance.banner': hubHelpBtn,
    'shared.home.module_selector.education': hubCardEdu,
    'shared.home.module_selector.mezmur': hubCardMezmur,
    'shared.topbar.search': homeSearch,
    'shared.topbar.notifications': topBarNotifications,
    'shared.settings.user_card': memberCard,
    'mezmur.home.search_bar': homeSearch,
    'mezmur.home.categories_chip': homeCategories,
    'mezmur.library.downloads_tab': libraryDownloadsTab,
    'mezmur.programs.alarm_toggle': programAlarm,
    'education.home.learn.shortcut': eduNavClasses,
    'education.home.books.shortcut': eduNavLibrary,
    'education.home.progress.shortcut': eduNavProgress,
    'education.home.header': eduNavHome,
    'admin.users': adminUsers,
    'admin.attendance': adminAttendance,
    'admin.notify': adminNotify,
    'admin.reports': adminReports,
  };

  /// Resolve either a [TargetUiKeyRegistry] string key or a route key to its live [GlobalKey].
  static GlobalKey? resolveKey(String? keyId) {
    if (keyId == null || keyId.isEmpty) return null;
    return registry[keyId] ?? moduleKeys[keyId];
  }

  /// Dynamic route key registry for admin cards to support exact spotlight and auto-scroll.
  static final Map<String, GlobalKey> moduleKeys = {
    '/admin/users': adminUsers,
    '/admin/member-ids': GlobalKey(debugLabel: 'tour_mid'),
    '/admin/member-groups': GlobalKey(debugLabel: 'tour_mg'),
    '/admin/change-requests': GlobalKey(debugLabel: 'tour_cr'),
    '/admin/payments': GlobalKey(debugLabel: 'tour_pay'),
    '/admin/attendance': adminAttendance,
    '/admin/fines': GlobalKey(debugLabel: 'tour_fines'),
    '/admin/notify': adminNotify,
    '/admin/notification-health': GlobalKey(debugLabel: 'tour_nh'),
    '/admin/departments': GlobalKey(debugLabel: 'tour_dept'),
    '/admin/chat': GlobalKey(debugLabel: 'tour_chat'),
    '/admin/items': GlobalKey(debugLabel: 'tour_items'),
    '/admin/borrowings': GlobalKey(debugLabel: 'tour_borrow'),
    '/admin/property-requests': GlobalKey(debugLabel: 'tour_pr'),
    '/edu/courses': GlobalKey(debugLabel: 'tour_courses'),
    '/admin/library-requests': GlobalKey(debugLabel: 'tour_lib_req'),
    '/edu/manage': GlobalKey(debugLabel: 'tour_edu_manage'),
    '/edu/content': GlobalKey(debugLabel: 'tour_edu_content'),
    '/edu/registrations': GlobalKey(debugLabel: 'tour_edu_reg'),
    '/edu/admin/attendance': GlobalKey(debugLabel: 'tour_edu_att'),
    '/edu/admin/scores': GlobalKey(debugLabel: 'tour_edu_scores'),
    '/admin/selections': GlobalKey(debugLabel: 'tour_selections'),
    '/admin/categories': GlobalKey(debugLabel: 'tour_categories'),
    '/admin/mezmurs': GlobalKey(debugLabel: 'tour_mezmurs'),
    '/admin/import': GlobalKey(debugLabel: 'tour_import'),
    '/admin/program-categories': GlobalKey(debugLabel: 'tour_prog_cat'),
    '/admin/programs': GlobalKey(debugLabel: 'tour_programs'),
    '/admin/ads': GlobalKey(debugLabel: 'tour_ads'),
    '/admin/pages': GlobalKey(debugLabel: 'tour_pages'),
    '/projects': GlobalKey(debugLabel: 'tour_projects'),
    '/projects/my-tasks': GlobalKey(debugLabel: 'tour_my_tasks'),
    '/projects/approvals': GlobalKey(debugLabel: 'tour_approvals'),
    '/admin/admins': GlobalKey(debugLabel: 'tour_admins'),
    '/admin/roles': GlobalKey(debugLabel: 'tour_roles'),
    '/admin/settings': GlobalKey(debugLabel: 'tour_settings'),
    '/admin/releases': GlobalKey(debugLabel: 'tour_releases'),
    '/admin/guidance': GlobalKey(debugLabel: 'tour_guidance'),
    '/admin/reports': adminReports,
    '/admin/audit': GlobalKey(debugLabel: 'tour_audit'),
    '/admin/activity': GlobalKey(debugLabel: 'tour_activity'),
    '/admin/diagnostics': GlobalKey(debugLabel: 'tour_diagnostics'),
    '/admin/media-migration': GlobalKey(debugLabel: 'tour_media_migration'),
  };
}

/// One step in an interactive tour with route navigation, bilingual text, and permission/module gating.
class InteractiveTourStep {
  const InteractiveTourStep({
    required this.title,
    required this.description,
    this.titleEn,
    this.descriptionEn,
    this.tip,
    this.tipEn,
    this.targetKey,
    this.targetKeyId,
    this.targetRoute,
    this.requiredPermission,
    this.requiredPermissions,
    this.requiredModule,
    this.alignment = Alignment.center,
  });

  final String title;
  final String description;
  final String? titleEn;
  final String? descriptionEn;
  final String? tip;
  final String? tipEn;
  final GlobalKey? targetKey;
  final String? targetKeyId;
  final String? targetRoute;
  final String? requiredPermission;
  final List<String>? requiredPermissions;
  final String? requiredModule; // 'mezmur', 'education', or null
  final Alignment alignment;

  GlobalKey? get resolvedTargetKey => targetKey ?? TourKeys.resolveKey(targetKeyId);

  String titleFor(String lang) {
    if (lang == 'en') {
      if (titleEn != null && titleEn!.isNotEmpty) return titleEn!;
      final match = RegExp(r'\(([^)]+)\)').firstMatch(title);
      if (match != null && match.group(1)!.trim().isNotEmpty) {
        return match.group(1)!.trim();
      }
      return title;
    }
    if (title.contains('(')) {
      final am = title.split('(').first.trim();
      if (am.isNotEmpty) return am;
    }
    return title;
  }

  String descriptionFor(String lang) {
    if (lang == 'en' && descriptionEn != null && descriptionEn!.isNotEmpty) {
      return descriptionEn!;
    }
    return description;
  }

  String? tipFor(String lang) {
    if (lang == 'en' && tipEn != null && tipEn!.isNotEmpty) {
      return tipEn;
    }
    return tip;
  }

  bool isVisibleTo(AppUser? user) {
    if (user == null) {
      return requiredPermission == null && (requiredPermissions == null || requiredPermissions!.isEmpty);
    }
    if (requiredModule == 'education' && !user.moduleAccess.education) return false;
    if (requiredModule == 'mezmur' && !user.moduleAccess.mezmur) return false;
    if (requiredPermission != null && !user.can(requiredPermission!)) return false;
    if (requiredPermissions != null && requiredPermissions!.isNotEmpty && !user.canAny(requiredPermissions!)) {
      return false;
    }
    return true;
  }
}

/// Metadata for listing tours in the Guidance Center.
class TourMetadata {
  const TourMetadata({
    required this.id,
    required this.titleAm,
    required this.titleEn,
    required this.descAm,
    required this.descEn,
    required this.route,
    required this.icon,
    this.version = 1,
    this.requiredModule,
    this.requiredPermission,
    this.adminOnly = false,
  });

  final String id;
  final String titleAm;
  final String titleEn;
  final String descAm;
  final String descEn;
  final String route;
  final IconData icon;
  final int version;
  final String? requiredModule;
  final String? requiredPermission;
  final bool adminOnly;

  bool isAvailableTo(AppUser? user) {
    if (adminOnly && !(user?.isAdmin ?? false)) return false;
    if (requiredModule == 'education' && !(user?.moduleAccess.education ?? true)) return false;
    if (requiredModule == 'mezmur' && !(user?.moduleAccess.mezmur ?? true)) return false;
    if (requiredPermission != null && !(user?.can(requiredPermission!) ?? false)) return false;
    return true;
  }
}

/// Catalog of interactive tours and their versions.
class TourCatalog {
  static const List<TourMetadata> metadata = [
    TourMetadata(
      id: 'welcome_tour',
      titleAm: 'የመተግበሪያው መግቢያ',
      titleEn: 'App Welcome Tour',
      descAm: 'የመሠረተ ሕይወት መተግበሪያ ዋና ገጽታዎች እና አሰሳ።',
      descEn: 'Walkthrough of core features, modules, and navigation.',
      route: '/hub',
      icon: Icons.explore_rounded,
      version: 2,
    ),
    TourMetadata(
      id: 'edu_tour',
      titleAm: 'የትምህርት ክፍል',
      titleEn: 'Education & Learning',
      descAm: 'መነሻ፣ ተማር፣ ክፍሎች፣ የቤት ሥራዎች፣ ፈተናዎች እና እድገት።',
      descEn: 'Home, curriculum, classes, assignments, exams, and progress.',
      route: '/edu',
      icon: Icons.school_rounded,
      version: 2,
      requiredModule: 'education',
    ),
    TourMetadata(
      id: 'edu_admin_tour',
      titleAm: 'የትምህርት አስተዳደር',
      titleEn: 'Education Administration',
      descAm: 'ክፍሎች፣ ምዝገባ፣ ሥርዓተ ትምህርት እና የውጤት ግምገማ።',
      descEn: 'Manage grades, classes, enrollment, and marks review.',
      route: '/edu/admin',
      icon: Icons.admin_panel_settings_rounded,
      version: 1,
      requiredModule: 'education',
      requiredPermission: 'education.view',
      adminOnly: true,
    ),
    TourMetadata(
      id: 'mezmur_tour',
      titleAm: 'የመዝሙር ክፍል',
      titleEn: 'Mezmur & Audio',
      descAm: 'መዝሙራትን መፈለግ፣ ማዳመጥ እና ከመስመር ውጭ ማውረድ።',
      descEn: 'Search, playback, lyrics, and offline downloads.',
      route: '/home',
      icon: Icons.music_note_rounded,
      version: 2,
      requiredModule: 'mezmur',
    ),
    TourMetadata(
      id: 'library_tour',
      titleAm: 'የእኔ መዝሙራት',
      titleEn: 'My Mezmurs Library',
      descAm: 'የተወደዱ እና ወደ ስልክ የወረዱ መዝሙራት።',
      descEn: 'Manage your favorite hymns and offline downloads.',
      route: '/library',
      icon: Icons.library_music_rounded,
      version: 1,
      requiredModule: 'mezmur',
    ),
    TourMetadata(
      id: 'library_books_tour',
      titleAm: 'ቤተ-መጽሐፍት እና ውሰት',
      titleEn: 'Library Books & Borrowing',
      descAm: 'ዲጂታል መጻሕፍት (PDF)፣ የታተሙ መጻሕፍት እና የተዋሱዋቸው።',
      descEn: 'Digital PDFs, physical book requests, and active loans.',
      route: '/edu/library',
      icon: Icons.local_library_rounded,
      version: 1,
      requiredModule: 'education',
    ),
    TourMetadata(
      id: 'programs_tour',
      titleAm: 'መርሐ ግብር እና የቀን መቁጠሪያ',
      titleEn: 'Programs & Calendar',
      descAm: 'መርሐ ግብሮችን ማጣራት፣ የኢትዮጵያ ቀን መቁጠሪያ እና ማንቂያዎች።',
      descEn: 'Filter programs, view the Ethiopian calendar, and set alarms.',
      route: '/programs',
      icon: Icons.alarm_rounded,
      version: 2,
    ),
    TourMetadata(
      id: 'attendance_tour',
      titleAm: 'የአባልነት ካርድ እና አቴንዳንስ',
      titleEn: 'Member Card & Attendance',
      descAm: 'ዲጂታል QR መታወቂያ፣ የክትትል ታሪክ እና የማስተካከያ ጥያቄ።',
      descEn: 'Digital QR badge, attendance calendar, and correction requests.',
      route: '/settings/me',
      icon: Icons.qr_code_rounded,
      version: 2,
    ),
    TourMetadata(
      id: 'sinksar_tour',
      titleAm: 'ስንክሳር እና የዕለቱ በዓል',
      titleEn: 'Daily Sinksar',
      descAm: 'የዕለቱ ስንክሳር ንባብ፣ በዓላት እና የቀን መቁጠሪያ።',
      descEn: 'Daily Synaxarium readings, feasts, and Ethiopian date picker.',
      route: '/sinksar',
      icon: Icons.menu_book_rounded,
      version: 1,
    ),
    TourMetadata(
      id: 'choir_tour',
      titleAm: 'የበዓል መዘምራን መረጣ',
      titleEn: 'Choir Selection',
      descAm: 'የመረጣ መስፈርቶች እና የታተሙ ዝርዝሮች።',
      descEn: 'Check choir eligibility and published holiday rosters.',
      route: '/choir',
      icon: Icons.groups_rounded,
      version: 1,
      requiredModule: 'mezmur',
    ),
    TourMetadata(
      id: 'projects_tour',
      titleAm: 'ፕሮጀክቶች እና ተግባራት',
      titleEn: 'Projects & Tasks',
      descAm: 'የመምሪያ ፕሮጀክቶች እና የተመደቡ ተግባራት።',
      descEn: 'Track department projects and assigned tasks.',
      route: '/projects',
      icon: Icons.assignment_rounded,
      version: 1,
      requiredModule: 'mezmur',
      requiredPermission: 'projects.view',
    ),
    TourMetadata(
      id: 'admin_tour',
      titleAm: 'የአስተዳዳሪ ማዕከል',
      titleEn: 'Admin Workflows',
      descAm: 'የአባላት አስተዳደር፣ አቴንዳንስ፣ ማሳወቂያዎች እና ሪፖርቶች።',
      descEn: 'Manage members, attendance, broadcasts, and reports.',
      route: '/admin',
      icon: Icons.shield_rounded,
      version: 2,
      adminOnly: true,
    ),
  ];

  static int versionOf(String tourId) {
    for (final m in metadata) {
      if (m.id == tourId) return m.version;
    }
    return 1;
  }

  static List<TourMetadata> availableFor(AppUser? user) =>
      metadata.where((m) => m.isAvailableTo(user)).toList();

  static final Map<String, List<InteractiveTourStep>> tours = {
    'welcome_tour': [
      InteractiveTourStep(
        title: 'እንኳን ደህና መጡ!',
        titleEn: 'Welcome to the Hub!',
        description: 'የመሠረተ ሕይወት መተግበሪያ ዋና ማዕከል (Hub)። እዚህ የተፈቀዱልዎትን መንፈሳዊ አገልግሎቶች በአንድ ላይ ያገኛሉ።',
        descriptionEn: 'Your central Hub in Mezmur Zemeseretee Hiwot. Access all modules enabled for your account from here.',
        tip: 'በማንኛውም ጊዜ ይህንን ጉብኝት በቅንብሮች → የመመሪያ ማዕከል ወይም በዚህ ቁልፍ መድገም ይችላሉ።',
        tipEn: 'Tap this help button anytime or restart tours from Settings → Guidance Center.',
        targetKey: TourKeys.hubHelpBtn,
        targetKeyId: 'shared.home.guidance.banner',
        targetRoute: '/hub',
        alignment: Alignment.topCenter,
      ),
      InteractiveTourStep(
        title: 'የሰንበት ት/ቤት ትምህርት',
        titleEn: 'Education Module',
        description: 'የትምህርት ክፍሎች፣ ሥርዓተ ትምህርት፣ የቤት ሥራዎች፣ ፈተናዎች እና የትምህርት ቤተ-መጽሐፍት።',
        descriptionEn: 'Access Sunday School classes, curriculum lessons, assignments, exams, and the Education Library.',
        tip: 'ካርዱን በመጫን በቀጥታ ወደ ትምህርት ክፍል መግባት ይችላሉ።',
        tipEn: 'Tap this card to enter the Education module.',
        targetKey: TourKeys.hubCardEdu,
        targetRoute: '/hub',
        requiredModule: 'education',
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የመዝሙር ክፍል',
        titleEn: 'Mezmur Module',
        description: 'በድምጽ እና በግጥም የተዘጋጁ መዝሙራት፣ ከመስመር ውጭ ማዳመጥ እና ተወዳጅ መዝሙራት።',
        descriptionEn: 'Listen to hymns with synchronized lyrics, save favorites, and download audio for offline use.',
        tip: 'መዝሙራትን ወደ ስልክዎ አውርደው ያለ ኢንተርኔት ማዳመጥ ይችላሉ።',
        tipEn: 'Download hymns to listen anytime without internet.',
        targetKey: TourKeys.hubCardMezmur,
        targetRoute: '/hub',
        requiredModule: 'mezmur',
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'መርሐ ግብሮች እና ማንቂያዎች',
        titleEn: 'Programs & Alarms',
        description: 'ሳምንታዊ የሰንበት ት/ቤት መርሐ ግብሮች፣ የኢትዮጵያ ቀን መቁጠሪያ እና የ30 ደቂቃ ማንቂያ።',
        descriptionEn: 'View weekly programs, switch to the Ethiopian calendar, and set 30-minute advance alarms.',
        tip: 'መርሐ ግብሩን ከፍተው የ30 ደቂቃ ማንቂያ ማብራት ይችላሉ።',
        tipEn: 'Open any upcoming program to enable a 30-minute alarm.',
        targetKey: TourKeys.programsFilter,
        targetRoute: '/programs',
        alignment: Alignment.topCenter,
      ),
      InteractiveTourStep(
        title: 'የግል መታወቂያ እና ቅንብሮች',
        titleEn: 'Member Card & Settings',
        description: 'የእርስዎን የQR መታወቂያ ካርድ፣ የአቴንዳንስ ታሪክ እና ቅንብሮችን እዚህ ያገኛሉ።',
        descriptionEn: 'View your digital QR Member Card, attendance history, and app preferences.',
        tip: 'በአዳራሽ ሲገቡ ለአቴንዳንስ መዝጋቢዎች የQR ካርድዎን ያሳዩ።',
        tipEn: 'Show your QR badge to attendance takers during check-in.',
        targetKey: TourKeys.memberCard,
        targetRoute: '/settings/me',
        alignment: Alignment.center,
      ),
    ],
    'mezmur_tour': [
      InteractiveTourStep(
        title: 'የመዝሙር መፈለጊያ',
        titleEn: 'Search Hymns',
        description: 'በመዝሙር ርዕስ፣ በግጥም ቃላት ወይም በምድብ በቀላሉ ፈልገው ያግኙ።',
        descriptionEn: 'Search hymns quickly by title, lyrics, or category.',
        tip: 'በግዕዝም ሆነ በአማርኛ ፊደላት መፈለግ ይቻላል።',
        tipEn: 'Supports both Amharic and Ge\'ez script.',
        targetKey: TourKeys.homeSearch,
        targetRoute: '/home',
        requiredModule: 'mezmur',
        alignment: Alignment.topCenter,
      ),
      InteractiveTourStep(
        title: 'የመዝሙር ምድቦች',
        titleEn: 'Mezmur Categories',
        description: 'በበዓላት፣ በዘመናት እና በአርእስት የተከፋፈሉ አቃፊዎች።',
        descriptionEn: 'Browse folders organized by feasts, liturgical seasons, and themes.',
        tip: 'ለዕለቱ የተመረጡትን በ«የዛሬ መዝሙራት» ስር ያገኛሉ።',
        tipEn: 'Check Today\'s Hymns for seasonal selections.',
        targetKey: TourKeys.homeCategories,
        targetRoute: '/home/categories',
        requiredModule: 'mezmur',
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'ከመስመር ውጭ ማዳመጥ',
        titleEn: 'Offline Downloads',
        description: 'የወረዱ መዝሙራትን በ«የእኔ መዝሙራት» (የወረዱ እና የተወደዱ) ገጽ ያለ ኢንተርኔት ያዳምጡ።',
        descriptionEn: 'Play downloaded hymns offline anytime from My Mezmurs.',
        tip: 'ስልኩ ቢዘጋም ከበስተጀርባ ድምጹ ይጫወታል።',
        tipEn: 'Audio continues playing in the background when locked.',
        targetKey: TourKeys.libraryDownloadsTab,
        targetRoute: '/library',
        requiredModule: 'mezmur',
        alignment: Alignment.topCenter,
      ),
    ],
    'programs_tour': [
      InteractiveTourStep(
        title: 'መርሐ ግብሮች እና ማጣሪያ',
        titleEn: 'Filter Programs',
        description: 'መጪ፣ ያለፉ እና የእኔ መርሐ ግብሮችን በማጣሪያ ለይተው ይመልከቱ።',
        descriptionEn: 'Switch between Upcoming, Past, and My Programs.',
        tip: 'የተመደቡበት መርሐ ግብር በልዩ ምልክት ይታይዎታል።',
        tipEn: 'Programs where you are assigned a role are highlighted.',
        targetKey: TourKeys.programsFilter,
        targetRoute: '/programs',
        alignment: Alignment.topCenter,
      ),
      InteractiveTourStep(
        title: 'የተዋሐደ የኢትዮጵያ ቀን መቁጠሪያ',
        titleEn: 'Unified Ethiopian Calendar',
        description: 'ሁሉንም መርሐ ግብሮች እና በዓላት በኢትዮጵያ ዘመን አቆጣጠር ለማየት የቀን መቁጠሪያውን ይጫኑ።',
        descriptionEn: 'Tap the calendar icon to view programs and feasts on the Ethiopian calendar.',
        tip: 'ማንኛውንም መርሐ ግብር በመክፈት የ30 ደቂቃ ማንቂያ (Alarm) ማብራት ይችላሉ።',
        tipEn: 'Open any future program to toggle its 30-minute advance alarm.',
        targetKey: TourKeys.programsCalendarBtn,
        targetRoute: '/programs',
        alignment: Alignment.topCenter,
      ),
    ],
    'attendance_tour': [
      InteractiveTourStep(
        title: 'የአባልነት ዲጂታል ካርድ (QR)',
        titleEn: 'Digital Member QR Card',
        description: 'ይህ የእርስዎ የግል መታወቂያ ካርድ ነው። በአዳራሽ ሲገቡ ለክትትል መዝጋቢዎች ያሳዩ።',
        descriptionEn: 'This is your personal member badge. Show it to attendance takers when arriving.',
        tip: 'መዝጋቢዎች ኮዱን በመቃኘት መገኘትዎን በሰከንድ ውስጥ ያረጋግጣሉ።',
        tipEn: 'Scanning your QR code records your check-in immediately.',
        targetKey: TourKeys.memberCard,
        targetRoute: '/settings/me',
        alignment: Alignment.center,
      ),
      const InteractiveTourStep(
        title: 'የክትትል የቀን መቁጠሪያ',
        titleEn: 'Attendance Calendar',
        description: 'የተገኙባቸውን፣ የዘገዩባቸውን እና የቀሩባቸውን ቀናት በግልጽ ይመልከቱ።',
        descriptionEn: 'Review Present, Late, Absent, and Excused days across the calendar.',
        tip: 'ተገኝተው በስህተት ቀሪ ከተባሉ የማስተካከያ ጥያቄ (Correction Request) ማቅረብ ይችላሉ።',
        tipEn: 'Submit a Correction Request if an attendance record needs HR review.',
        targetRoute: '/settings/attendance',
        alignment: Alignment.center,
      ),
    ],
    'edu_tour': [
      InteractiveTourStep(
        title: 'ክፍሎች (Class Tab)',
        titleEn: 'Classes & Learning',
        description: 'የተመዘገቡባቸው ክፍሎች፣ ትምህርቶች፣ የቤት ሥራዎች እና ፈተናዎች በዚህ ቁልፍ ይከፈታሉ።',
        descriptionEn: 'Tap the Class button to open your enrolled classes, assignments, and exams.',
        tip: 'አዲስ ተማሪ ከሆኑ ክፍት ምዝገባ ሲኖር እዚሁ መመዝገብ ይችላሉ።',
        tipEn: 'Unenrolled students can register directly when enrollment is open.',
        targetKey: TourKeys.eduNavClasses,
        targetKeyId: 'education.home.learn.shortcut',
        targetRoute: '/edu',
        requiredModule: 'education',
        alignment: Alignment.bottomCenter,
      ),
      InteractiveTourStep(
        title: 'ቤተ-መጽሐፍት (My Library)',
        titleEn: 'Education Library',
        description: 'ዲጂታል መጻሕፍትን (PDF) ለማውረድ እና የታተሙ መጻሕፍትን ለመጠየቅ ይህንን ቁልፍ ይጫኑ።',
        descriptionEn: 'Tap My Library to download PDF books for offline reading or request physical books.',
        tip: 'የተጠየቁ መጻሕፍት ሲፈቀዱ ማሳወቂያ ይደርስዎታል።',
        tipEn: 'You receive a notification when physical book requests are approved.',
        targetKey: TourKeys.eduNavLibrary,
        targetKeyId: 'education.home.books.shortcut',
        targetRoute: '/edu',
        requiredModule: 'education',
        alignment: Alignment.bottomCenter,
      ),
      InteractiveTourStep(
        title: 'የቤት ሥራዎች እና ፈተናዎች',
        titleEn: 'Assignments & Exams',
        description: 'የቤት ሥራዎችን ለማስገባት እና የመምህር እርማት ለማየት የ«የቤት ሥራዎች» ቁልፍን ይጫኑ።',
        descriptionEn: 'Tap Assignments to submit homework, view teacher corrections, and resubmit.',
        tip: 'መምህሩ ማስተካከያ ከጠየቀ የቤት ሥራውን እንደገና ማስገባት ይችላሉ።',
        tipEn: 'You can resubmit assignments if a teacher requests revisions.',
        targetKey: TourKeys.eduAssignmentsBtn,
        targetRoute: '/edu/classes',
        requiredModule: 'education',
        alignment: Alignment.topCenter,
      ),
      InteractiveTourStep(
        title: 'እድገት እና የትምህርት ጉዞ',
        titleEn: 'Progress & Academic Journey',
        description: 'የትምህርት እድገትዎን፣ የክፍል መገኘትዎን እና የታተሙ ውጤቶችዎን ይመልከቱ።',
        descriptionEn: 'Tap the Journey button or Progress tab to inspect grades, attendance, and report cards.',
        tip: 'የፈተና ውጤቶች ከጸደቁና ከታተሙ በኋላ ይፋዊ ይሆናሉ።',
        tipEn: 'Scores appear only after admin verification and publication.',
        targetKey: TourKeys.eduJourneyBtn,
        targetKeyId: 'education.home.progress.shortcut',
        targetRoute: '/edu/progress',
        requiredModule: 'education',
        alignment: Alignment.topCenter,
      ),
    ],
    'edu_admin_tour': [
      InteractiveTourStep(
        title: 'የትምህርት አስተዳደር ማዕከል',
        titleEn: 'Education Admin Panel',
        description: 'ሥርዓተ ትምህርት፣ ቀኖናዊ ክፍሎች (1–12)፣ የተማሪዎች ምዝገባ፣ መምህራን ምደባ እና ውጤት ግምገማ።',
        descriptionEn: 'Central panel for curriculum, canonical grades, registrations, teacher assignment, and marks review.',
        tip: 'በተሰጠዎት ፈቃድ መሰረት የሚገባዎትን ክፍሎች ብቻ ያያሉ።',
        tipEn: 'Only tools permitted by your Education permissions are shown.',
        targetKey: TourKeys.eduAdminBtn,
        targetRoute: '/edu/admin',
        requiredModule: 'education',
        requiredPermission: 'education.view',
        alignment: Alignment.topCenter,
      ),
      const InteractiveTourStep(
        title: 'የውጤት ግምገማ ማዕከል (Review Center)',
        titleEn: 'Marks & Complaints Review Center',
        description: 'መምህራን ያስገቡትን ውጤት ገምግመው ማጽደቅ እና የተማሪ ቅሬታዎችን መፍታት።',
        descriptionEn: 'Review and publish teacher-submitted marks and resolve student complaints.',
        tip: 'ውጤቶች ሳይታተሙ ለተማሪዎች አይታዩም።',
        tipEn: 'Marks stay hidden from students until published.',
        targetRoute: '/edu/review',
        requiredModule: 'education',
        requiredPermission: 'education.manage',
        alignment: Alignment.center,
      ),
    ],
    'library_tour': [
      InteractiveTourStep(
        title: 'የተወደዱ መዝሙራት',
        titleEn: 'Favorite Hymns',
        description: 'በመዝሙር ዝርዝር ውስጥ የወደዷቸውን (የልብ ምልክት ያደረጓቸውን) መዝሙራት እዚህ ያገኛሉ።',
        descriptionEn: 'All hymns you marked as favorites appear in this tab.',
        tip: 'በአንድ ጠቅታ ማጫወት ይችላሉ።',
        tipEn: 'Tap any song to start playback immediately.',
        targetKey: TourKeys.libraryFavoritesTab,
        targetRoute: '/library',
        requiredModule: 'mezmur',
        alignment: Alignment.topCenter,
      ),
      InteractiveTourStep(
        title: 'የወረዱ መዝሙራት (Offline)',
        titleEn: 'Offline Downloads',
        description: 'ያወረዷቸውን መዝሙራት ያለ ኢንተርኔት እዚህ ያዳምጡ።',
        descriptionEn: 'Listen to your downloaded hymns anytime without internet.',
        tip: 'ጉዞ ላይ ከመሄድዎ በፊት አስቀድመው ያውርዷቸው።',
        tipEn: 'Download hymns ahead of time when on Wi-Fi.',
        targetKey: TourKeys.libraryDownloadsTab,
        targetRoute: '/library',
        requiredModule: 'mezmur',
        alignment: Alignment.topCenter,
      ),
    ],
    'library_books_tour': [
      InteractiveTourStep(
        title: 'ዲጂታል እና የታተሙ መጻሕፍት',
        titleEn: 'Digital & Physical Books',
        description: 'ዲጂታል መጻሕፍትን (PDF) አውርደው ያንብቡ ወይም የታተሙ መጻሕፍትን የውሰት ጥያቄ ይላኩ።',
        descriptionEn: 'Download digital PDF books for offline reading or request physical copies to borrow.',
        tip: 'የተጠየቁ መጻሕፍት በቤተ-መጽሐፍት ኃላፊ ሲጸድቁ ማሳወቂያ ይደርስዎታል።',
        tipEn: 'You will be notified when a librarian approves your request.',
        targetKey: TourKeys.libraryBooksTabs,
        targetRoute: '/edu/library',
        requiredModule: 'education',
        alignment: Alignment.topCenter,
      ),
      InteractiveTourStep(
        title: 'የተዋስኳቸው መጻሕፍት',
        titleEn: 'My Borrowed Books',
        description: 'ንቁ ውሰቶችን፣ የመመለሻ ቀናትን (Due Dates) እና የጥያቄ ሁኔታዎችን ይከታተሉ።',
        descriptionEn: 'Track active loans, due dates, overdue alerts, and request statuses.',
        tip: 'ቀኑ ከማለፉ በፊት መጽሐፉን መመለስዎን ያረጋግጡ።',
        tipEn: 'Return books before the due date to avoid overdue status.',
        targetKey: TourKeys.myBorrowedBooksTabs,
        targetRoute: '/edu/my-books',
        requiredModule: 'education',
        alignment: Alignment.topCenter,
      ),
    ],
    'sinksar_tour': [
      InteractiveTourStep(
        title: 'የዕለቱ ስንክሳር እና የኢትዮጵያ ቀን',
        titleEn: 'Daily Sinksar & Today Button',
        description: 'የዕለቱን ስንክሳር፣ ዓመታዊ/ወርሃዊ በዓላት እና የጾም ሁኔታ ይመልከቱ። ወደ ዛሬ ለመመለስ ይህንን ቁልፍ ይጫኑ።',
        descriptionEn: 'Read today\'s Synaxarium, feasts, and fasting status. Tap Today to jump back to today\'s date.',
        tip: 'የቀን መቁጠሪያውን በመጠቀም የሌሎች ቀናትን ስንክሳር ማንበብ ይችላሉ።',
        tipEn: 'Use the date picker to jump to any Ethiopian calendar date.',
        targetKey: TourKeys.sinksarTodayBtn,
        targetRoute: '/sinksar',
        alignment: Alignment.topCenter,
      ),
    ],
    'projects_tour': [
      const InteractiveTourStep(
        title: 'የመምሪያ ፕሮጀክቶች',
        titleEn: 'Department Projects',
        description: 'የመምሪያዎ እና የሰንበት ት/ቤቱ አጠቃላይ ፕሮጀክቶች፣ በጀት እና የዕድገት ደረጃ ዝርዝር።',
        descriptionEn: 'Track department projects, budgets, and milestone progress.',
        tip: 'በደረጃቸው (በሂደት ላይ፣ ያለቀ፣ የታቀደ) ተለይተው ይታያሉ።',
        tipEn: 'Filter projects by status.',
        targetRoute: '/projects',
        requiredModule: 'mezmur',
        requiredPermission: 'projects.view',
        alignment: Alignment.center,
      ),
      const InteractiveTourStep(
        title: 'የተግባራት ሰሌዳ',
        titleEn: 'My Tasks',
        description: 'ለአባላት የተከፋፈሉ ተግባራት፣ የማጠናቀቂያ ቀን እና ቅድሚያ የሚሰጣቸው ስራዎች።',
        descriptionEn: 'View tasks assigned to you, due dates, and priorities.',
        tip: 'ስራዎን ሲያጠናቅቁ ደረጃውን ወደ «ተጠናቋል» ይለውጡ።',
        tipEn: 'Update task status to Completed once done.',
        targetRoute: '/projects/my-tasks',
        requiredModule: 'mezmur',
        requiredPermission: 'projects.view',
        alignment: Alignment.center,
      ),
    ],
    'choir_tour': [
      const InteractiveTourStep(
        title: 'የመረጣ መስፈርቶች',
        titleEn: 'Choir Eligibility',
        description: 'የአቴንዳንስ ምጣኔ፣ የፈተና ውጤቶች እና የአገልግሎት ዝግጁነት መመዘኛዎች።',
        descriptionEn: 'Review attendance, exam, and service readiness criteria.',
        tip: 'ዝቅተኛውን መስፈርት የሚያሟሉ አባላት ብቻ በመረጣው ይካተታሉ።',
        tipEn: 'Members meeting all thresholds are eligible for selection.',
        targetRoute: '/choir',
        requiredModule: 'mezmur',
        alignment: Alignment.center,
      ),
      const InteractiveTourStep(
        title: 'የተመረጡ አባላት ዝርዝር',
        titleEn: 'Published Choir Roster',
        description: 'ውጤቱ በአስተዳዳሪዎች ሲጸድቅ እና ይፋ ሲደረግ የተመደቡበትን የአገልግሎት ክፍል ይመልከቱ።',
        descriptionEn: 'View your assigned service role once results are published.',
        tip: 'ቅሬታ ወይም ጥያቄ ካለዎት ለክፍሉ አስተባባሪዎች ማቅረብ ይችላሉ።',
        tipEn: 'Contact coordinators if you have questions about a roster.',
        targetRoute: '/choir',
        requiredModule: 'mezmur',
        alignment: Alignment.bottomCenter,
      ),
    ],
    'admin_tour': [
      // 1. Users
      InteractiveTourStep(
        title: 'የአባላት አስተዳደር',
        titleEn: 'User Management',
        description: 'አዳዲስ አባላትን መመዝገብ፣ መረጃ ማስተካከል፣ መታወቂያ መስጠት እና Device Reset ማከናወን።',
        descriptionEn: 'Register members, edit profiles, assign Member IDs, and reset bound devices.',
        tip: 'አባሉ ስልክ ሲቀይር «Reset Device» በማድረግ በአዲሱ ስልኩ እንዲገባ ይፍቀዱለት።',
        tipEn: 'Use Reset Device when a member switches to a new phone.',
        targetKey: TourKeys.moduleKeys['/admin/users'],
        targetRoute: '/admin',
        requiredPermissions: ['users.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የአባል መታወቂያ ቁጥር ማስተካከያ',
        titleEn: 'Member IDs',
        description: 'የአባላት መለያ ቁጥር ቅርጸት እና አውቶማቲክ ቁጥር አሰጣጥን ያዋቅሩ።',
        descriptionEn: 'Configure member ID prefixes, numbering sequences, and ID formats.',
        targetKey: TourKeys.moduleKeys['/admin/member-ids'],
        targetRoute: '/admin',
        requiredPermissions: ['member_id.configure'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የአባላት ቡድኖች',
        titleEn: 'Member Groups',
        description: 'አባላትን በቡድን፣ በክፍል ወይም በአገልግሎት ምድብ ያደራጁ።',
        descriptionEn: 'Organize members into groups for announcements, programs, and reporting.',
        targetKey: TourKeys.moduleKeys['/admin/member-groups'],
        targetRoute: '/admin',
        requiredPermissions: ['member_groups.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የመረጃ ማሻሻያ ጥያቄዎች',
        titleEn: 'Profile Change Requests',
        description: 'አባላት የላኩትን የመገለጫ መረጃ ማስተካከያ ጥያቄ ገምግመው ያጽድቁ ወይም ይመልሱ።',
        descriptionEn: 'Review and approve or reject member profile update requests.',
        targetKey: TourKeys.moduleKeys['/admin/change-requests'],
        targetRoute: '/admin',
        requiredPermissions: ['users.update'],
        alignment: Alignment.center,
      ),
      // 2. Member Services
      InteractiveTourStep(
        title: 'የአባላት ክፍያ እና መዋጮ',
        titleEn: 'Payments & Contributions',
        description: 'ወርሃዊ መዋጮዎችን፣ የደረሰኝ ማረጋገጫዎችን እና የክፍያ ታሪክን ያስተዳድሩ።',
        descriptionEn: 'Verify uploaded payment receipts and manage member contributions.',
        targetKey: TourKeys.moduleKeys['/admin/payments'],
        targetRoute: '/admin',
        requiredPermissions: ['payments.manage', 'payments.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'መርሐ ግብር እና አቴንዳንስ',
        titleEn: 'Attendance Management',
        description: 'መዝጋቢዎችን መመደብ፣ የአቴንዳንስ ማስተካከያ ጥያቄዎችን ማጽደቅ እና አቴንዳንስ መዝጋት።',
        descriptionEn: 'Assign attendance takers, approve correction requests, and close sessions.',
        tip: 'መርሐ ግብሩ ሲጠናቀቅ አቴንዳንሱ ሲዘጋ የቀሩ አባላት በራስ-ሰር ይሰላሉ።',
        tipEn: 'Closing an attendance session automatically marks absent members.',
        targetKey: TourKeys.moduleKeys['/admin/attendance'],
        targetRoute: '/admin',
        requiredPermissions: ['attendance.manage', 'attendance.view', 'attendance.correction.approve', 'attendance.configure'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የቅጣት ክፍያዎች',
        titleEn: 'Fines Management',
        description: 'ዘግይተው በሚመለሱ ንብረቶች ወይም መጻሕፍት ላይ የተጣሉ ቅጣቶችን ይከታተሉ።',
        descriptionEn: 'Track and settle overdue library or property fines.',
        targetKey: TourKeys.moduleKeys['/admin/fines'],
        targetRoute: '/admin',
        requiredPermissions: ['fines.manage', 'borrowing.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'ማሳወቂያ መላኪያ',
        titleEn: 'Send Notifications',
        description: 'ለሁሉም አባላት ወይም ለተመረጡ ቡድኖች የፑሽ ማሳወቂያ እና መልዕክት ይላኩ።',
        descriptionEn: 'Send targeted push notifications to all members or specific groups.',
        targetKey: TourKeys.moduleKeys['/admin/notify'],
        targetRoute: '/admin',
        requiredPermissions: ['notifications.send'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የማሳወቂያ ጤና መቆጣጠሪያ',
        titleEn: 'Notification Health',
        description: 'የFCM ቶከኖችን እና የማሳወቂያ መድረስ ሁኔታን (Delivery Health) ይፈትሹ።',
        descriptionEn: 'Monitor FCM delivery status and push notification diagnostics.',
        targetKey: TourKeys.moduleKeys['/admin/notification-health'],
        targetRoute: '/admin',
        requiredPermissions: ['notifications.send', 'settings.manage'],
        alignment: Alignment.center,
      ),
      // 3. Departments
      InteractiveTourStep(
        title: 'ክፍሎች እና የሰው ኃይል (HR)',
        titleEn: 'Departments & HR',
        description: 'ክፍሎችን ያደራጁ፣ ኃላፊዎችን ይመድቡ እና የአባላትን የአገልግሎት ምደባ ያስተዳድሩ።',
        descriptionEn: 'Manage departments, leadership assignments, and HR member records.',
        targetKey: TourKeys.moduleKeys['/admin/departments'],
        targetRoute: '/admin',
        requiredPermissions: ['departments.manage', 'hr.manage', 'admins.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የክፍል ውይይት ቁጥጥር',
        titleEn: 'Chat Supervision',
        description: 'የክፍል የውስጥ ውይይቶችን ይቆጣጠሩ እና የአስተዳደር ክትትል ያድርጉ።',
        descriptionEn: 'Supervise department chat channels and moderation.',
        targetKey: TourKeys.moduleKeys['/admin/chat'],
        targetRoute: '/admin',
        requiredPermissions: ['chat.supervise', 'departments.manage', 'admins.view'],
        alignment: Alignment.center,
      ),
      // 4. Properties
      InteractiveTourStep(
        title: 'ንብረቶች እና መጻሕፍት',
        titleEn: 'Items & Inventory',
        description: 'የሰንበት ት/ቤቱን ንብረቶች፣ መጻሕፍት እና የዕቃ ዝርዝር ይመዝግቡ።',
        descriptionEn: 'Register and manage books, equipment, and inventory items.',
        targetKey: TourKeys.moduleKeys['/admin/items'],
        targetRoute: '/admin',
        requiredPermissions: ['items.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የንብረት ውሰት አስተዳደር',
        titleEn: 'Borrowings & Returns',
        description: 'የተዋሱ ንብረቶችን፣ የመመለሻ ቀናትን እና መመለሱን ያረጋግጡ።',
        descriptionEn: 'Issue items, monitor due dates, and process returns.',
        targetKey: TourKeys.moduleKeys['/admin/borrowings'],
        targetRoute: '/admin',
        requiredPermissions: ['borrowing.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የንብረት ጥያቄዎች',
        titleEn: 'Property Requests',
        description: 'ከክፍሎች ወይም ከአባላት የሚቀርቡ የንብረት መጠየቂያ ቅጾችን ይገምግሙ።',
        descriptionEn: 'Review and approve internal property requisition requests.',
        targetKey: TourKeys.moduleKeys['/admin/property-requests'],
        targetRoute: '/admin',
        requiredPermissions: ['property.request', 'property.review'],
        alignment: Alignment.center,
      ),
      // 5. Education
      InteractiveTourStep(
        title: 'የትምህርት ኮርሶች',
        titleEn: 'Education Courses',
        description: 'የትምህርት ኮርሶችን እና የመርሐ ግብር ክፍለ ጊዜያትን ያስተዳድሩ።',
        descriptionEn: 'Manage education courses and academic class schedules.',
        targetKey: TourKeys.moduleKeys['/edu/courses'],
        targetRoute: '/admin',
        requiredModule: 'education',
        requiredPermissions: ['education.manage', 'education.register'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የቤተ-መጻሕፍት ውሰት ጥያቄዎች',
        titleEn: 'Library Borrow Requests',
        description: 'የተማሪዎችን እና የአባላትን የመጽሐፍ ውሰት ጥያቄዎች ያጽድቁ ወይም ይመልሱ።',
        descriptionEn: 'Approve, reject, or fulfill physical library book borrow requests.',
        targetKey: TourKeys.moduleKeys['/admin/library-requests'],
        targetRoute: '/admin',
        requiredModule: 'education',
        requiredPermissions: ['borrowing.manage', 'items.manage', 'library.circulate'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የትምህርት አስተዳደር ቅንብር',
        titleEn: 'Academic Setup',
        description: 'የትምህርት ዘመናትን፣ ተርሞችን፣ ክፍሎችን (1–12) እና መምህራንን ያዋቅሩ።',
        descriptionEn: 'Configure academic years, terms, canonical grades, sections, and teachers.',
        targetKey: TourKeys.moduleKeys['/edu/manage'],
        targetRoute: '/admin',
        requiredModule: 'education',
        requiredPermissions: ['education.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የትምህርት ይዘት አስተዳደር',
        titleEn: 'Education Content',
        description: 'የትምህርት ዓይነቶችን፣ ምዕራፎችን፣ ትምህርቶችን እና ግብዓቶችን ያስተዳድሩ።',
        descriptionEn: 'Manage subjects, curriculum units, lessons, and materials.',
        targetKey: TourKeys.moduleKeys['/edu/content'],
        targetRoute: '/admin',
        requiredModule: 'education',
        requiredPermissions: ['education.content', 'education.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የተማሪዎች ምዝገባ ማጽደቂያ',
        titleEn: 'Student Registrations',
        description: 'አዳዲስ የተማሪ ምዝገባ ጥያቄዎችን ገምግመው ወደ ክፍል ይመድቡ።',
        descriptionEn: 'Review student enrollment applications and assign classes.',
        targetKey: TourKeys.moduleKeys['/edu/registrations'],
        targetRoute: '/admin',
        requiredModule: 'education',
        requiredPermissions: ['education.register', 'education.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የትምህርት አቴንዳንስ ሪፖርት',
        titleEn: 'Education Attendance',
        description: 'በየክፍሉ የተወሰደውን የተማሪዎች አቴንዳንስ እና ሪፖርት ይከታተሉ።',
        descriptionEn: 'Inspect class-by-class student attendance records and summaries.',
        targetKey: TourKeys.moduleKeys['/edu/admin/attendance'],
        targetRoute: '/admin',
        requiredModule: 'education',
        requiredPermissions: ['education.attendance_view', 'education.manage', 'education.view', 'education.reports'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የተማሪዎች ውጤት አስተዳደር',
        titleEn: 'Education Scores',
        description: 'የተማሪዎችን የፈተናና የምዘና ውጤቶች ይገምግሙ፣ ያጽድቁ እና ያትሙ።',
        descriptionEn: 'Review, verify, and publish student assessment marks and report cards.',
        targetKey: TourKeys.moduleKeys['/edu/admin/scores'],
        targetRoute: '/admin',
        requiredModule: 'education',
        requiredPermissions: ['education.manage', 'education.reports'],
        alignment: Alignment.center,
      ),
      // 6. Mezmur
      InteractiveTourStep(
        title: 'የመዝሙር ምርጫ እና መረጣ',
        titleEn: 'Choir Selections',
        description: 'የመዝሙር አገልግሎት መረጣ ዙሮችን፣ መስፈርቶችን እና ውጤቶችን ያስተዳድሩ።',
        descriptionEn: 'Manage choir selection rounds, eligibility criteria, and published rosters.',
        targetKey: TourKeys.moduleKeys['/admin/selections'],
        targetRoute: '/admin',
        requiredModule: 'mezmur',
        requiredPermissions: ['selection.view', 'selection.publish', 'selection.decide', 'selection.edit_config'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የመዝሙር ምድቦች',
        titleEn: 'Mezmur Categories',
        description: 'የመዝሙራትን ዋና ምድቦች እና ንዑስ ምድቦች ያደራጁ።',
        descriptionEn: 'Create and organize hymn categories and subcategories.',
        targetKey: TourKeys.moduleKeys['/admin/categories'],
        targetRoute: '/admin',
        requiredModule: 'mezmur',
        requiredPermissions: ['categories.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'መዝሙራት አስተዳደር',
        titleEn: 'Mezmurs Management',
        description: 'አዳዲስ መዝሙራትን፣ ግጥሞችን እና የድምጽ ፋይሎችን ይጨምሩ ወይም ያርትዑ።',
        descriptionEn: 'Add, edit, or remove hymns, lyrics, and audio tracks.',
        targetKey: TourKeys.moduleKeys['/admin/mezmurs'],
        targetRoute: '/admin',
        requiredModule: 'mezmur',
        requiredPermissions: ['mezmurs.view', 'mezmurs.create', 'mezmurs.update', 'mezmurs.delete'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'መዝሙራት በብዛት ማስገቢያ (Import)',
        titleEn: 'Bulk Import Mezmurs',
        description: 'ብዙ መዝሙራትን በአንድ ጊዜ ከCSV/JSON ፋይል ወደ ሲስተሙ ያስገቡ።',
        descriptionEn: 'Import multiple hymns and lyrics in bulk.',
        targetKey: TourKeys.moduleKeys['/admin/import'],
        targetRoute: '/admin',
        requiredModule: 'mezmur',
        requiredPermissions: ['mezmurs.create', 'mezmurs.update'],
        alignment: Alignment.center,
      ),
      // 7. Promotion
      InteractiveTourStep(
        title: 'የመርሐ ግብር ምድቦች',
        titleEn: 'Program Categories',
        description: 'የጉባኤና የመርሐ ግብር ዓይነቶችን ምድብ ያዘጋጁ።',
        descriptionEn: 'Organize program types and event categories.',
        targetKey: TourKeys.moduleKeys['/admin/program-categories'],
        targetRoute: '/admin',
        requiredModule: 'mezmur',
        requiredPermissions: ['program_categories.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'መርሐ ግብራት አስተዳደር',
        titleEn: 'Programs Management',
        description: 'ሳምንታዊና ልዩ መርሐ ግብሮችን ይፍጠሩ፣ ሰዓትና ቦታ ይወስኑ።',
        descriptionEn: 'Schedule recurring or special programs with time and location.',
        targetKey: TourKeys.moduleKeys['/admin/programs'],
        targetRoute: '/admin',
        requiredModule: 'mezmur',
        requiredPermissions: ['programs.manage', 'programs.create', 'programs.update'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'ባነሮች እና ማስታወቂያዎች',
        titleEn: 'Banners & Ads',
        description: 'በመነሻ ገጽ ላይ የሚታዩ ባነሮችን እና ማስታወቂያዎችን ያስተዳድሩ።',
        descriptionEn: 'Manage home screen promotional banners and announcements.',
        targetKey: TourKeys.moduleKeys['/admin/ads'],
        targetRoute: '/admin',
        requiredModule: 'mezmur',
        requiredPermissions: ['ads.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የመረጃ ገጾች',
        titleEn: 'CMS Pages',
        description: 'ስለ ሰንበት ት/ቤቱ፣ ታሪክ እና ቋሚ የመረጃ ገጾችን ያርትዑ።',
        descriptionEn: 'Edit informational pages and static app content.',
        targetKey: TourKeys.moduleKeys['/admin/pages'],
        targetRoute: '/admin',
        requiredModule: 'mezmur',
        requiredPermissions: ['pages.manage'],
        alignment: Alignment.center,
      ),
      // 8. Projects
      InteractiveTourStep(
        title: 'ፕሮጀክቶች አስተዳደር',
        titleEn: 'Projects',
        description: 'የክፍሎችን ፕሮጀክቶች፣ በጀት እና የአፈጻጸም ደረጃዎችን ይከታተሉ።',
        descriptionEn: 'Create and monitor department projects, budgets, and milestones.',
        targetKey: TourKeys.moduleKeys['/projects'],
        targetRoute: '/admin',
        requiredPermissions: ['projects.manage', 'projects.view', 'projects.create', 'projects.update'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የእኔ ተግባራት',
        titleEn: 'My Tasks',
        description: 'ለእርስዎ የተመደቡ የፕሮጀክት ተግባራትን እና የማጠናቀቂያ ቀናትን ይመልከቱ።',
        descriptionEn: 'Track project tasks assigned to you and update completion status.',
        targetKey: TourKeys.moduleKeys['/projects/my-tasks'],
        targetRoute: '/admin',
        requiredPermissions: ['projects.manage', 'projects.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የወጪ ማጽደቂያዎች',
        titleEn: 'Expense Approvals',
        description: 'ለፕሮጀክቶች የቀረቡ የወጪ ጥያቄዎችን ገምግመው ያጽድቁ።',
        descriptionEn: 'Review and approve project expense requests.',
        targetKey: TourKeys.moduleKeys['/projects/approvals'],
        targetRoute: '/admin',
        requiredPermissions: ['projects.expenses.approve'],
        alignment: Alignment.center,
      ),
      // 9. Administration
      InteractiveTourStep(
        title: 'አስተዳዳሪዎች',
        titleEn: 'Administrators',
        description: 'የሲስተም አስተዳዳሪዎችን ይመድቡ እና ኃላፊነታቸውን ያስተካክሉ።',
        descriptionEn: 'Assign administrator accounts and manage administrative access.',
        targetKey: TourKeys.moduleKeys['/admin/admins'],
        targetRoute: '/admin',
        requiredPermissions: ['admins.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'ሚናዎች እና ፈቃዶች',
        titleEn: 'Roles & Permissions',
        description: 'የተጠቃሚ ሚናዎችን ይፍጠሩ እና ዝርዝር የፈቃድ ቁጥጥሮችን (Permissions) ይመድቡ።',
        descriptionEn: 'Define roles and assign granular module permissions.',
        targetKey: TourKeys.moduleKeys['/admin/roles'],
        targetRoute: '/admin',
        requiredPermissions: ['admins.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የሲስተም ቅንብሮች',
        titleEn: 'System Settings',
        description: 'የመተግበሪያውን ዋና ዋና ቅንብሮች እና የሞጁል መክፈቻ/መዝጊያዎችን ያስተካክሉ።',
        descriptionEn: 'Configure global app settings and module enable/disable flags.',
        targetKey: TourKeys.moduleKeys['/admin/settings'],
        targetRoute: '/admin',
        requiredPermissions: ['settings.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የመተግበሪያ ዝማኔዎች (Releases)',
        titleEn: 'App Releases',
        description: 'አዳዲስ የመተግበሪያ ስሪቶችን (APK/Version) ያትሙ እና የግዴታ ዝማኔን ያቀናብሩ።',
        descriptionEn: 'Publish new app versions and configure update prompts.',
        targetKey: TourKeys.moduleKeys['/admin/releases'],
        targetRoute: '/admin',
        requiredPermissions: ['releases.manage'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የመመሪያ እና ቱር አስተዳደር',
        titleEn: 'Guidance Management',
        description: 'የመመሪያ ጽሑፎችን፣ የቱር ደረጃዎችን፣ Target UI ቁልፎችን እና ስሪቶችን ያስተዳድሩ።',
        descriptionEn: 'Manage guidance articles, tour steps, Target UI keys, and versions.',
        targetKey: TourKeys.moduleKeys['/admin/guidance'],
        targetRoute: '/admin',
        requiredPermissions: ['guidance.manage'],
        alignment: Alignment.center,
      ),
      // 10. Reports & Audit
      InteractiveTourStep(
        title: 'ሪፖርቶች እና ትንተና',
        titleEn: 'Reports & Analytics',
        description: 'የአባላት፣ የአቴንዳንስ፣ የፋይናንስ እና የትምህርት ሪፖርቶችን በExcel/PDF ያመንጩ።',
        descriptionEn: 'Generate and export member, attendance, finance, and education reports.',
        targetKey: TourKeys.moduleKeys['/admin/reports'],
        targetRoute: '/admin',
        requiredPermissions: ['reports.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የኦዲት መዝገቦች (Audit Logs)',
        titleEn: 'Audit Logs',
        description: 'በአስተዳዳሪዎች የተደረጉ ወሳኝ ለውጦችን እና የደህንነት መዝገቦችን ይመልከቱ።',
        descriptionEn: 'Inspect security and administrative change audit trails.',
        targetKey: TourKeys.moduleKeys['/admin/audit'],
        targetRoute: '/admin',
        requiredPermissions: ['audit_logs.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የእንቅስቃሴ መዝገቦች (Activity Logs)',
        titleEn: 'Activity Logs',
        description: 'የተጠቃሚዎችን እና የሲስተሙን የዕለት ተዕለት እንቅስቃሴ ይከታተሉ።',
        descriptionEn: 'Monitor daily user and system activity logs.',
        targetKey: TourKeys.moduleKeys['/admin/activity'],
        targetRoute: '/admin',
        requiredPermissions: ['activity_logs.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የስርዓት ስህተት ሪፖርቶች',
        titleEn: 'Diagnostic Reports',
        description: 'ከተጠቃሚዎች መሳሪያ የተላኩ የስህተት እና የመመርመሪያ ሪፖርቶችን ይመልከቱ።',
        descriptionEn: 'Inspect client crash and diagnostic error reports.',
        targetKey: TourKeys.moduleKeys['/admin/diagnostics'],
        targetRoute: '/admin',
        requiredPermissions: ['admins.view', 'settings.manage', 'reports.view'],
        alignment: Alignment.center,
      ),
      InteractiveTourStep(
        title: 'የሚዲያ ፋይሎች ዝውውር',
        titleEn: 'Media Migration & Storage',
        description: 'የመዝሙርና የመጻሕፍት ፋይሎችን ማከማቻ ሁኔታ እና ዝውውር ያስተዳድሩ።',
        descriptionEn: 'Manage media storage health and file migration tasks.',
        targetKey: TourKeys.moduleKeys['/admin/media-migration'],
        targetRoute: '/admin',
        requiredPermissions: ['admins.view', 'settings.manage', 'reports.view'],
        alignment: Alignment.center,
      ),
    ],
  };
}

/// Tour Controller for managing active overlay, role/module filtering, versioning, and multi-screen sequencing.
class TourController {
  TourController._();
  static final TourController instance = TourController._();

  OverlayEntry? _overlayEntry;
  String? _activeTourId;
  int _currentStep = 0;
  int _activeTourVersion = 1;
  List<InteractiveTourStep> _steps = [];
  WidgetRef? _ref;

  bool get isRunning => _overlayEntry != null;
  String? get activeTourId => _activeTourId;
  int get currentStep => _currentStep;

  GuidanceRepository? _getRepo(BuildContext? context, WidgetRef? ref) {
    for (final r in [ref, _ref]) {
      if (r == null) continue;
      try {
        return r.read(guidanceRepositoryProvider);
      } catch (_) {}
    }
    for (final c in [context, rootNavigatorKey.currentContext]) {
      if (c == null || !c.mounted) continue;
      try {
        return ProviderScope.containerOf(c, listen: false).read(guidanceRepositoryProvider);
      } catch (_) {}
    }
    return null;
  }

  AppUser? _getUser(BuildContext? context, WidgetRef? ref) {
    for (final r in [ref, _ref]) {
      if (r == null) continue;
      try {
        return r.read(currentUserProvider);
      } catch (_) {}
    }
    for (final c in [context, rootNavigatorKey.currentContext]) {
      if (c == null || !c.mounted) continue;
      try {
        return ProviderScope.containerOf(c, listen: false).read(currentUserProvider);
      } catch (_) {}
    }
    return null;
  }

  /// Start a tour by ID safely, respecting role/module visibility, admin-configured targetKeys, and versioned re-onboarding.
  Future<void> startTour(
    BuildContext context,
    String tourId, {
    WidgetRef? ref,
    bool force = false,
    GuidanceArticle? article,
  }) async {
    if (isRunning) dismiss(saveProgress: true, interrupted: true);

    _ref = ref;
    final user = _getUser(context, ref);

    // Check tour-level availability
    final meta = TourCatalog.metadata.where((m) => m.id == tourId).firstOrNull;
    if (meta != null && !meta.isAvailableTo(user)) return;

    final repo = _getRepo(context, ref);

    // If an admin-configured article has steps with targetKeys, use those live TargetUiKey bindings
    List<InteractiveTourStep> rawSteps = TourCatalog.tours[tourId] ?? const [];
    final customSteps = article?.steps.where((s) => s.targetKey != null && s.targetKey!.isNotEmpty).toList() ?? const [];
    if (customSteps.isNotEmpty) {
      rawSteps = customSteps.map((s) {
        final targetMeta = TargetUiKeyRegistry.find(s.targetKey!);
        return InteractiveTourStep(
          title: s.title,
          titleEn: s.titleEn,
          description: s.description,
          descriptionEn: s.descriptionEn,
          tip: s.tip,
          tipEn: s.tipEn,
          targetKey: TourKeys.resolveKey(s.targetKey),
          targetKeyId: s.targetKey,
          targetRoute: s.actionRoute ?? targetMeta?.route ?? article?.targetScreen,
          requiredPermission: targetMeta?.requiredPermission ?? article?.requiredPermission,
          requiredModule: (targetMeta?.module == 'education' || targetMeta?.module == 'mezmur') ? targetMeta?.module : null,
        );
      }).toList();
    }

    final filtered = rawSteps.where((s) => s.isVisibleTo(user)).toList();
    if (filtered.isEmpty) return;

    _activeTourId = tourId;
    _activeTourVersion = article?.tourVersion ?? TourCatalog.versionOf(tourId);
    _steps = filtered;

    int startIndex = 0;

    if (!force && repo != null) {
      try {
        final progressMap = await repo.fetchTourProgressMap();
        final p = progressMap[tourId];
        if (p != null && !p.shouldPromptForVersion(_activeTourVersion)) {
          _activeTourId = null;
          _steps = [];
          return;
        }
        // Resume safely if interrupted mid-tour on the same version
        if (p != null && p.interrupted && p.tourVersion == _activeTourVersion && p.lastStep > 0 && p.lastStep < _steps.length) {
          startIndex = p.lastStep;
        }
      } catch (_) {}
    }

    _currentStep = startIndex;
    _goTo(_steps[_currentStep].targetRoute);
    _showOverlay(context.mounted ? context : null);
  }

  void _goTo(String? route) {
    final navCtx = rootNavigatorKey.currentContext;
    if (route == null || navCtx == null) return;
    try {
      final router = GoRouter.of(navCtx);
      if (router.routerDelegate.currentConfiguration.uri.path != route) {
        router.go(route);
      }
    } catch (_) {}
  }

  /// Reset tour progress so it can be re-launched while preserving history.
  Future<void> resetTour(String tourId, {BuildContext? context, WidgetRef? ref}) async {
    final repo = _getRepo(context, ref ?? _ref);
    if (repo != null) {
      await repo.resetTourProgress(tourId: tourId);
    }
  }

  void _showOverlay([BuildContext? context]) {
    if (_overlayEntry != null) {
      _overlayEntry!.markNeedsBuild();
      return;
    }

    final overlay = rootNavigatorKey.currentState?.overlay ??
        (context != null && context.mounted ? Overlay.maybeOf(context) : null);
    if (overlay == null) return;

    _overlayEntry = OverlayEntry(
      builder: (ctx) => _TourOverlayWidget(
        tourId: _activeTourId!,
        stepIndex: _currentStep,
        totalSteps: _steps.length,
        step: _steps[_currentStep],
        onNext: _nextStep,
        onPrevious: _previousStep,
        onSkip: () => dismiss(saveProgress: true, dismissed: true),
        onInterrupt: () => dismiss(saveProgress: true, interrupted: true),
        onFinish: () => dismiss(saveProgress: true, completed: true),
      ),
    );

    overlay.insert(_overlayEntry!);
  }

  void _nextStep() {
    if (_currentStep < _steps.length - 1) {
      _currentStep++;
      _transitionToCurrentStep();
    } else {
      dismiss(saveProgress: true, completed: true);
    }
  }

  void _previousStep() {
    if (_currentStep > 0) {
      _currentStep--;
      _transitionToCurrentStep();
    }
  }

  void _transitionToCurrentStep() {
    _goTo(_steps[_currentStep].targetRoute);
    _showOverlay();
  }

  void dismiss({
    bool saveProgress = true,
    bool completed = false,
    bool dismissed = false,
    bool interrupted = false,
  }) {
    _overlayEntry?.remove();
    _overlayEntry = null;

    final repo = _getRepo(null, _ref);
    if (saveProgress && _activeTourId != null && repo != null) {
      repo.saveTourProgress(
        _activeTourId!,
        completed: completed,
        dismissed: dismissed,
        tourVersion: _activeTourVersion,
        lastStep: _currentStep,
        interrupted: interrupted,
      );
    }

    _activeTourId = null;
    _currentStep = 0;
    _steps = [];
  }
}

/// Stateful Tour Overlay with lifecycle-aware polling, auto-scroll, and responsive sizing.
class _TourOverlayWidget extends StatefulWidget {
  const _TourOverlayWidget({
    required this.tourId,
    required this.stepIndex,
    required this.totalSteps,
    required this.step,
    required this.onNext,
    required this.onPrevious,
    required this.onSkip,
    required this.onInterrupt,
    required this.onFinish,
  });

  final String tourId;
  final int stepIndex;
  final int totalSteps;
  final InteractiveTourStep step;
  final VoidCallback onNext;
  final VoidCallback onPrevious;
  final VoidCallback onSkip;
  final VoidCallback onInterrupt;
  final VoidCallback onFinish;

  @override
  State<_TourOverlayWidget> createState() => _TourOverlayWidgetState();
}

class _TourOverlayWidgetState extends State<_TourOverlayWidget> {
  Rect? _targetRect;
  Timer? _pollTimer;
  int _settleChecks = 0;

  @override
  void initState() {
    super.initState();
    _resolveTarget();
  }

  @override
  void didUpdateWidget(covariant _TourOverlayWidget oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.step != widget.step || oldWidget.stepIndex != widget.stepIndex) {
      _resolveTarget();
    }
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  void _resolveTarget() {
    _pollTimer?.cancel();
    _settleChecks = 0;
    final key = widget.step.resolvedTargetKey;
    if (key == null) {
      if (mounted) setState(() => _targetRect = null);
      return;
    }

    final initialCtx = key.currentContext;
    if (initialCtx != null) {
      _scrollToAndMeasure(initialCtx);
      return;
    }

    int attempts = 0;
    _pollTimer = Timer.periodic(const Duration(milliseconds: 100), (timer) {
      attempts++;
      final ctx = key.currentContext;
      if (ctx != null) {
        timer.cancel();
        _scrollToAndMeasure(ctx);
      } else if (attempts >= 15) {
        timer.cancel();
        if (mounted) setState(() => _targetRect = null);
      }
    });
  }

  void _scrollToAndMeasure(BuildContext ctx) {
    try {
      Scrollable.ensureVisible(
        ctx,
        alignment: 0.35,
        duration: const Duration(milliseconds: 300),
        curve: Curves.easeInOut,
      ).then((_) {
        if (mounted && ctx.mounted) _measureTarget(ctx);
      }).catchError((_) {
        if (mounted && ctx.mounted) _measureTarget(ctx);
      });
    } catch (_) {
      _measureTarget(ctx);
    }
  }

  void _measureTarget(BuildContext ctx) {
    if (!mounted) return;
    try {
      final renderBox = ctx.findRenderObject();
      if (renderBox is RenderBox && renderBox.hasSize) {
        final offset = renderBox.localToGlobal(Offset.zero);
        final size = renderBox.size;
        final rect = Rect.fromLTWH(offset.dx, offset.dy, size.width, size.height);
        if (rect != _targetRect) setState(() => _targetRect = rect);
        if (_settleChecks++ < 3) {
          Future<void>.delayed(const Duration(milliseconds: 400), () {
            if (mounted && ctx.mounted) _measureTarget(ctx);
          });
        }
        return;
      }
    } catch (_) {}
    setState(() => _targetRect = null);
  }

  @override
  Widget build(BuildContext context) {
    final isLast = widget.stepIndex == widget.totalSteps - 1;
    final isFirst = widget.stepIndex == 0;

    return Material(
      color: Colors.transparent,
      child: Stack(
        children: [
          GestureDetector(
            behavior: HitTestBehavior.opaque,
            onTap: widget.onInterrupt,
            child: _targetRect != null
                ? CustomPaint(
                    size: MediaQuery.of(context).size,
                    painter: _HolePainter(targetRect: _targetRect!),
                  )
                : Container(color: Colors.black.withValues(alpha: 0.65)),
          ),
          _buildCard(context, _targetRect, isFirst, isLast),
        ],
      ),
    );
  }

  Widget _buildCard(BuildContext context, Rect? targetRect, bool isFirst, bool isLast) {
    final screenSize = MediaQuery.of(context).size;
    final viewPadding = MediaQuery.of(context).viewPadding;
    final lang = Localizations.localeOf(context).languageCode;
    final isEn = lang == 'en';
    final maxCardHeight = (screenSize.height - viewPadding.vertical - 32).clamp(220.0, 460.0);

    double? top;
    double? bottom;

    if (targetRect != null) {
      final inViewport = targetRect.top >= viewPadding.top && targetRect.bottom <= screenSize.height - viewPadding.bottom;
      if (inViewport) {
        if (targetRect.center.dy < screenSize.height / 2) {
          top = targetRect.bottom + 14;
        } else {
          bottom = screenSize.height - targetRect.top + 14;
        }
      } else {
        top = (screenSize.height * 0.2).clamp(viewPadding.top + 16, screenSize.height - 260);
      }
    } else {
      top = (screenSize.height * 0.22).clamp(viewPadding.top + 16, screenSize.height - 260);
    }

    if (top != null) {
      top = top.clamp(viewPadding.top + 12, (screenSize.height - 240).clamp(viewPadding.top + 12, double.infinity));
    }
    if (bottom != null) {
      bottom = bottom.clamp(viewPadding.bottom + 12, (screenSize.height - 240).clamp(viewPadding.bottom + 12, double.infinity));
    }

    return Positioned(
      left: 16,
      right: 16,
      top: top,
      bottom: bottom,
      child: Center(
        child: ConstrainedBox(
          constraints: BoxConstraints(maxWidth: 520, maxHeight: maxCardHeight),
          child: Card(
            elevation: 12,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(18),
              side: const BorderSide(color: AppColors.maroon, width: 1.5),
            ),
            color: context.palette.card,
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(18),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: AppColors.maroon.withValues(alpha: 0.15),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          isEn
                              ? 'Step ${widget.stepIndex + 1} of ${widget.totalSteps}'
                              : 'ደረጃ ${widget.stepIndex + 1} ከ ${widget.totalSteps}',
                          style: context.sans(12, weight: FontWeight.bold, color: AppColors.maroon),
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.close_rounded, size: 20),
                        onPressed: widget.onSkip,
                        tooltip: isEn ? 'Skip' : 'ዝለል',
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    widget.step.titleFor(lang),
                    style: context.serif(18, weight: FontWeight.bold),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    widget.step.descriptionFor(lang),
                    style: context.sans(14, color: context.palette.text),
                  ),
                  if (widget.step.tipFor(lang) != null) ...[
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: AppColors.gold.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: AppColors.gold.withValues(alpha: 0.3)),
                      ),
                      child: Row(
                        children: [
                          const Icon(Icons.lightbulb_outline_rounded, size: 18, color: AppColors.gold),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              widget.step.tipFor(lang)!,
                              style: context.sans(12, color: context.palette.text),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      if (!isFirst)
                        OutlinedButton(
                          onPressed: widget.onPrevious,
                          style: OutlinedButton.styleFrom(
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          ),
                          child: Text(isEn ? 'Back' : 'ወደ ኋላ'),
                        ),
                      const Spacer(),
                      TextButton(
                        onPressed: widget.onSkip,
                        child: Text(isEn ? 'Skip' : 'ዝለል'),
                      ),
                      const SizedBox(width: 8),
                      FilledButton(
                        onPressed: isLast ? widget.onFinish : widget.onNext,
                        style: FilledButton.styleFrom(
                          backgroundColor: AppColors.maroon,
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                        ),
                        child: Text(
                          isEn
                              ? (isLast ? 'Finish ✓' : 'Next →')
                              : (isLast ? 'አጠናቅቅ ✓' : 'ቀጣይ →'),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _HolePainter extends CustomPainter {
  _HolePainter({required this.targetRect});
  final Rect targetRect;

  @override
  void paint(Canvas canvas, Size size) {
    final backgroundPath = Path()..addRect(Rect.fromLTWH(0, 0, size.width, size.height));
    final inflated = targetRect.inflate(6);
    final holePath = Path()
      ..addRRect(RRect.fromRectAndRadius(inflated, const Radius.circular(12)));

    final path = Path.combine(PathOperation.difference, backgroundPath, holePath);
    final paint = Paint()..color = Colors.black.withValues(alpha: 0.65);
    canvas.drawPath(path, paint);

    final borderPaint = Paint()
      ..color = AppColors.gold
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.5;
    canvas.drawRRect(RRect.fromRectAndRadius(inflated, const Radius.circular(12)), borderPaint);
  }

  @override
  bool shouldRepaint(_HolePainter oldDelegate) => oldDelegate.targetRect != targetRect;
}
