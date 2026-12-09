import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mezmur_zelideta/app/deep_links.dart';
import 'package:mezmur_zelideta/features/auth/session.dart';
import 'package:mezmur_zelideta/features/settings/notification_settings_screen.dart';
import 'package:mezmur_zelideta/l10n/app_localizations.dart';
import 'package:mezmur_zelideta/models/user.dart';
import 'package:mezmur_zelideta/services/push_service.dart';

void main() {
  group('PushService.pushDataToPayload', () {
    test('routes foreground and tapped FCM payloads consistently', () {
      final quizPayload = PushService.pushDataToPayload({
        'notification_id': '12',
        'type': 'education',
        'entity_type': 'edu_quiz',
        'entity_id': '44',
        'attempt_id': '99',
      });
      final parsedQuiz = parsePayload(quizPayload);
      expect(parsedQuiz.notificationId, 12);
      expect(parsedQuiz.route, '/edu/attempt/99');

      final sinksarPayload = PushService.pushDataToPayload({
        'notification_id': '15',
        'type': 'sinksar',
        'entity_type': 'sinksar',
        'date': '2026-10-25',
      });
      final parsedSinksar = parsePayload(sinksarPayload);
      expect(parsedSinksar.notificationId, 15);
      expect(parsedSinksar.route, '/sinksar/2026-10-25');

      final routeOverride = PushService.pushDataToPayload({
        'notification_id': '21',
        'route': '/programs/7',
      });
      final parsedRoute = parsePayload(routeOverride);
      expect(parsedRoute.notificationId, 21);
      expect(parsedRoute.route, '/programs/7');
    });
  });

  group('SessionController.addSignInHook', () {
    test('fires immediately when session is already SignedIn (cold-start race fix)', () async {
      final container = ProviderContainer();
      addTearDown(container.dispose);

      final ctrl = container.read(sessionProvider.notifier);
      final user = AppUser.fromJson({
        'id': 1,
        'full_name': 'Test Member',
        'phone': '+251911000001',
        'status': 'active',
        'account_type': 'user',
      });

      ctrl.state = SignedIn(user);
      AppUser? hookedUser;
      ctrl.addSignInHook((u) async {
        hookedUser = u;
      });

      await Future<void>.delayed(Duration.zero);
      expect(hookedUser?.id, 1);
    });
  });

  group('Notification topic labels and icons', () {
    test('covers payment and sinksar topics', () {
      final en = lookupAppLocalizations(const Locale('en'));
      final am = lookupAppLocalizations(const Locale('am'));

      expect(notificationTopicLabel(en, 'payment'), 'Payments');
      expect(notificationTopicLabel(am, 'payment'), 'ክፍያ');
      expect(notificationTopicIcon('payment'), Icons.payments_outlined);
      expect(notificationTopicLabel(en, 'sinksar'), 'Daily Sinksar');
      expect(notificationTopicIcon('sinksar'), Icons.auto_stories_rounded);
    });
  });
}
