import 'package:flutter_test/flutter_test.dart';
import 'package:mezmur_zelideta/core/utils/formatters.dart';
import 'package:mezmur_zelideta/l10n/app_localizations_am.dart';
import 'package:mezmur_zelideta/l10n/app_localizations_en.dart';

void main() {
  final fEn = Formatters(AppLocalizationsEn(), 'en');
  final fAm = Formatters(AppLocalizationsAm(), 'am');

  group('Ethiopian 12-hour clock & Addis Ababa UTC+3', () {
    test('converts UTC timestamps to Addis Ababa and Ethiopian 12-hour clock', () {
      expect(fEn.ethiopianTime(DateTime.utc(2026, 10, 11, 3, 0)), '12:00 morning');
      expect(fEn.ethiopianTime(DateTime.utc(2026, 10, 11, 8, 0)), '5:00 morning');
      expect(fAm.ethiopianTime(DateTime.utc(2026, 10, 11, 8, 0)), '5:00 ጠዋት');
      expect(fEn.ethiopianTime(DateTime.utc(2026, 10, 11, 12, 0)), '9:00 afternoon');
      expect(fAm.ethiopianTime(DateTime.utc(2026, 10, 11, 12, 0)), '9:00 ከሰዓት');
      expect(fEn.ethiopianTime(DateTime.utc(2026, 10, 11, 17, 0)), '2:00 evening');
      expect(fAm.ethiopianTime(DateTime.utc(2026, 10, 11, 17, 0)), '2:00 ምሽት');
      expect(fEn.ethiopianTime(DateTime.utc(2026, 10, 11, 8, 19), withPeriod: false), '5:19');
    });

    test('formats DD/MM/YYYY and respects UTC+3 midnight boundary', () {
      expect(fEn.ddmmyyyy(DateTime(2026, 9, 12)), '02/01/2019');
      expect(fEn.ddmmyyyy(DateTime.utc(2026, 10, 10, 22, 0)), '01/02/2019');
      expect(fEn.ddmmyyyyTime(DateTime.utc(2026, 10, 11, 8, 0)), '01/02/2019 · 5:00 morning');
      expect(fEn.ddmmyyyyRange(DateTime(2026, 9, 11), DateTime(2026, 10, 10)), '01/01/2019 – 30/01/2019');
    });
  });

  group('Ethiopian calendar conversion (13 months & Pagume)', () {
    test('handles Pagume leap years and Gregorian round-trip', () {
      expect(EthiopianDate.daysInMonth(2019, 13), 6);
      expect(EthiopianDate.daysInMonth(2018, 13), 5);

      const tikimt1 = EthiopianDate(2019, 2, 1);
      final g = tikimt1.toGregorian();
      expect(g, DateTime(2026, 10, 11));
      expect(EthiopianDate.fromGregorian(g), tikimt1);
    });
  });
}
