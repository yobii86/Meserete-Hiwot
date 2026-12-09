import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mezmur_zelideta/core/network/api_client.dart';
import 'package:mezmur_zelideta/core/theme/app_theme.dart';
import 'package:mezmur_zelideta/features/library/my_borrowed_books_screen.dart';
import 'package:mezmur_zelideta/features/sinksar/sinksar_screen.dart';
import 'package:mezmur_zelideta/l10n/app_localizations.dart';
import 'package:mezmur_zelideta/models/library.dart';
import 'package:mezmur_zelideta/repositories/library_repository.dart';
import 'package:mezmur_zelideta/repositories/providers.dart';

class _FakeLibraryRepo extends Fake implements LibraryRepository {
  @override
  Future<Paged<LibraryLoan>> myLoans({String? status, int page = 1}) async =>
      const Paged<LibraryLoan>(items: [], page: 1, pages: 1, total: 0);

  @override
  Future<Paged<BookRequest>> myRequests({int page = 1}) async =>
      const Paged<BookRequest>(items: [], page: 1, pages: 1, total: 0);
}

void main() {
  test('cleanSinksarText removes standalone stray d while preserving English and Amharic', () {
    expect(
      cleanSinksarText('d አንድ አምላክ dit* በአብ d* Saint David and Peter (A.D. 325) d'),
      'አንድ አምላክ በአብ Saint David and Peter (A.D. 325)',
    );
    expect(cleanSinksarText('ድንግል ማርያም'), 'ድንግል ማርያም');
  });

  test('Book and LibraryLoan models parse physical copies and overdue metadata', () {
    final book = Book.fromJson({
      'id': 10,
      'title': 'መጽሐፈ ቅዳሴ',
      'code': 'LIB-THEO-001',
      'kind': 'physical',
      'domain': 'timhirt',
      'available': 1,
      'quantity': 2,
      'copies': [
        {'id': 101, 'item_id': 10, 'copy_no': 1, 'copy_code': 'LIB-THEO-0010-01', 'status': 'available'},
        {'id': 102, 'item_id': 10, 'copy_no': 2, 'copy_code': 'LIB-THEO-0010-02', 'status': 'on_loan'},
      ],
    });
    expect(book.copies.length, 2);
    expect(book.copies.first.isAvailable, isTrue);
    expect(book.copies.last.isOnLoan, isTrue);

    final loan = LibraryLoan.fromJson({
      'id': 55,
      'copy_id': 102,
      'copy_code': 'LIB-THEO-0010-02',
      'book_id': 10,
      'book_title': 'መጽሐፈ ቅዳሴ',
      'user_id': 2,
      'status': 'active',
      'is_overdue': true,
      'days_overdue': 3,
    });
    expect(loan.isOverdue, isTrue);
    expect(loan.daysOverdue, 3);
  });

  testWidgets('MyBorrowedBooksScreen renders dedicated 3-tab layout and empty browse action', (tester) async {
    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          libraryRepositoryProvider.overrideWithValue(_FakeLibraryRepo()),
        ],
        child: MaterialApp(
          locale: const Locale('en'),
          theme: AppTheme.light(),
          localizationsDelegates: const [
            AppLocalizations.delegate,
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          supportedLocales: const [Locale('en'), Locale('am')],
          home: const MyBorrowedBooksScreen(),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('My Borrowed Books'), findsOneWidget);
    expect(find.text('Borrowed'), findsOneWidget);
    expect(find.text('My Requests'), findsOneWidget);
    expect(find.text('History'), findsOneWidget);
    expect(find.text('Browse Available Books'), findsOneWidget);
  });
}
