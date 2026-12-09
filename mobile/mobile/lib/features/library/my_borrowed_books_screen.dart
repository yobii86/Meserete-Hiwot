import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/l10n/l10n.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../models/library.dart';
import '../../repositories/providers.dart';
import '../../widgets/brand.dart';
import '../../widgets/dialogs.dart';
import '../../widgets/states.dart';
import 'book_cover.dart';
import 'books_screen.dart' show bookRequestStatusLabel;
import '../guidance/contextual_help_sheet.dart';
import '../guidance/tour_engine.dart';

/// Dedicated Member Library experience: **My Borrowed Books** (physical books).
///
/// Kept completely separate from generic Item Borrowing ("My Borrowed Items").
/// Contains 3 dedicated tabs:
///  A. My Borrowed Books (active & overdue approved/issued loans)
///  B. My Requests (pending, approved/ready for collection, rejected with reason, cancelled)
///  C. Borrowing History (returned / completed loans)
class MyBorrowedBooksScreen extends ConsumerStatefulWidget {
  const MyBorrowedBooksScreen({
    super.key,
    this.initialTab = 0,
    this.catalogRoute = '/edu/library',
  });

  final int initialTab;
  final String catalogRoute;

  @override
  ConsumerState<MyBorrowedBooksScreen> createState() => _MyBorrowedBooksScreenState();
}

class _MyBorrowedBooksScreenState extends ConsumerState<MyBorrowedBooksScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabs = TabController(
    length: 3,
    vsync: this,
    initialIndex: widget.initialTab.clamp(0, 2),
  );

  final _activeCtrl = PagedListController<LibraryLoan>();
  final _requestsCtrl = PagedListController<BookRequest>();
  final _historyCtrl = PagedListController<LibraryLoan>();

  @override
  void dispose() {
    _tabs.dispose();
    super.dispose();
  }

  void _browseBooks() {
    if (context.canPop()) {
      context.pop();
    } else {
      context.go(widget.catalogRoute);
    }
  }

  Future<void> _openLoanDetail(LibraryLoan loan) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      useRootNavigator: true,
      builder: (ctx) => _LoanDetailSheet(loan: loan),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final p = context.palette;
    final f = Formatters(l, Localizations.localeOf(context).languageCode);
    final repo = ref.read(libraryRepositoryProvider);
    final isEn = l.isEn;

    return PatternScaffold(
      appBar: AppBar(
        title: Text(isEn ? 'My Borrowed Books' : 'የተዋስኳቸው መጻሕፍት'),
        actions: [
          IconButton(
            tooltip: isEn ? 'Browse Physical Books' : 'መጻሕፍትን ይመልከቱ',
            icon: const Icon(Icons.library_books_outlined),
            onPressed: _browseBooks,
          ),
          const ContextualHelpButton(screenRoute: '/edu/my-books'),
        ],
        bottom: TabBar(
          key: TourKeys.myBorrowedBooksTabs,
          controller: _tabs,
          indicatorColor: AppColors.eduBurgundy,
          labelColor: AppColors.eduBurgundy,
          unselectedLabelColor: p.muted,
          tabs: [
            Tab(text: isEn ? 'Borrowed' : 'የተዋስኳቸው'),
            Tab(text: isEn ? 'My Requests' : 'ጥያቄዎቼ'),
            Tab(text: isEn ? 'History' : 'ታሪክ'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabs,
        children: [
          // A. My Borrowed Books (only approved & issued physical loans)
          PagedListView<LibraryLoan>(
            controller: _activeCtrl,
            fetch: (page) => repo.myLoans(status: 'active', page: page),
            emptyIcon: Icons.menu_book_rounded,
            emptyMessage: isEn
                ? 'You have no active borrowed books right now.'
                : 'በአሁኑ ጊዜ የተዋሱት መጽሐፍ የለም።',
            emptyAction: FilledButton.icon(
              onPressed: _browseBooks,
              icon: const Icon(Icons.search_rounded),
              label: Text(isEn ? 'Browse Available Books' : 'የሚገኙ መጻሕፍትን ይመልከቱ'),
            ),
            itemBuilder: (context, loan, _) => _BorrowedBookCard(
              loan: loan,
              f: f,
              isEn: isEn,
              onTap: () => _openLoanDetail(loan),
            ),
          ),

          // B. My Requests (pending, approved/ready, rejected, cancelled)
          PagedListView<BookRequest>(
            controller: _requestsCtrl,
            fetch: (page) => repo.myRequests(page: page),
            emptyIcon: Icons.outbox_outlined,
            emptyMessage: isEn
                ? 'You have not requested any physical books yet.'
                : 'እስካሁን የመጽሐፍ ውሰት ጥያቄ አላቀረቡም።',
            emptyAction: FilledButton.icon(
              onPressed: _browseBooks,
              icon: const Icon(Icons.search_rounded),
              label: Text(isEn ? 'Browse Available Books' : 'የሚገኙ መጻሕፍትን ይመልከቱ'),
            ),
            itemBuilder: (context, req, _) => _BookRequestCard(
              request: req,
              f: f,
              isEn: isEn,
              l: l,
              onCancel: req.isOpen
                  ? () async {
                      if (!await showConfirm(context, '${l.libCancelRequest}?') || !context.mounted) return;
                      final res = await runWithProgress(context, () => repo.cancel(req.id));
                      if (res != null) _requestsCtrl.refresh();
                    }
                  : null,
            ),
          ),

          // C. Borrowing History (returned / completed loans)
          PagedListView<LibraryLoan>(
            controller: _historyCtrl,
            fetch: (page) => repo.myLoans(status: 'history', page: page),
            emptyIcon: Icons.history_rounded,
            emptyMessage: isEn
                ? 'No returned book history yet.'
                : 'የተመለሱ መጻሕፍት ታሪክ ገና የለም።',
            emptyAction: OutlinedButton.icon(
              onPressed: _browseBooks,
              icon: const Icon(Icons.menu_book_outlined),
              label: Text(isEn ? 'Browse Available Books' : 'የሚገኙ መጻሕፍትን ይመልከቱ'),
            ),
            itemBuilder: (context, loan, _) => _BorrowedBookCard(
              loan: loan,
              f: f,
              isEn: isEn,
              isHistory: true,
              onTap: () => _openLoanDetail(loan),
            ),
          ),
        ],
      ),
    );
  }
}

class _BorrowedBookCard extends StatelessWidget {
  const _BorrowedBookCard({
    required this.loan,
    required this.f,
    required this.isEn,
    required this.onTap,
    this.isHistory = false,
  });

  final LibraryLoan loan;
  final Formatters f;
  final bool isEn;
  final VoidCallback onTap;
  final bool isHistory;

  @override
  Widget build(BuildContext context) {
    final p = context.palette;
    final overdue = loan.isOverdue;

    final Color badgeColor;
    final String badgeText;
    if (isHistory || loan.isReturned) {
      badgeColor = AppColors.success;
      badgeText = isEn ? 'Returned' : 'ተመልሷል';
    } else if (loan.status == 'lost') {
      badgeColor = AppColors.danger;
      badgeText = isEn ? 'Lost' : 'ጠፍቷል';
    } else if (overdue) {
      badgeColor = AppColors.danger;
      final days = loan.daysOverdue;
      badgeText = days != null && days > 0
          ? (isEn ? 'Overdue ($days d)' : 'ጊዜው አልፏል ($days ቀን)')
          : (isEn ? 'Overdue' : 'ጊዜው አልፏል');
    } else {
      badgeColor = AppColors.eduBurgundy;
      final rem = loan.daysRemaining;
      badgeText = rem != null
          ? (isEn ? '$rem d left' : '$rem ቀን ቀረው')
          : (isEn ? 'Active' : 'በውሰት ላይ');
    }

    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(
          color: overdue ? AppColors.danger.withValues(alpha: 0.65) : p.border,
          width: overdue ? 1.5 : 1,
        ),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              BookCover(
                title: loan.bookTitle ?? 'Book',
                coverUrl: loan.bookCoverUrl,
                isDigital: false,
                width: 54,
                height: 76,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Text(
                            loan.bookTitle ?? (isEn ? 'Physical Book' : 'መጽሐፍ'),
                            style: context.serif(14.5, weight: FontWeight.w700),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        const SizedBox(width: 8),
                        Pill(badgeText, color: badgeColor),
                      ],
                    ),
                    if (loan.bookAuthor != null && loan.bookAuthor!.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        loan.bookAuthor!,
                        style: context.sans(12, color: p.muted),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 10,
                      runSpacing: 4,
                      children: [
                        Text(
                          '${isEn ? 'Copy' : 'ቅጂ'}: ${loan.copyCode}',
                          style: context.sans(11.5, color: p.text, weight: FontWeight.w600),
                        ),
                        if (loan.checkedOutAt != null)
                          Text(
                            '${isEn ? 'Borrowed' : 'የተወሰደበት'}: ${f.date(loan.checkedOutAt)}',
                            style: context.sans(11.5, color: p.muted),
                          ),
                        if (loan.dueOn != null && !isHistory)
                          Text(
                            '${isEn ? 'Due' : 'መመለሻ'}: ${f.date(loan.dueOn)}',
                            style: context.sans(
                              11.5,
                              color: overdue ? AppColors.danger : p.muted,
                              weight: overdue ? FontWeight.w700 : FontWeight.w400,
                            ),
                          ),
                        if (loan.returnedAt != null)
                          Text(
                            '${isEn ? 'Returned' : 'የተመለሰበት'}: ${f.date(loan.returnedAt)}',
                            style: context.sans(11.5, color: AppColors.success),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _BookRequestCard extends StatelessWidget {
  const _BookRequestCard({
    required this.request,
    required this.f,
    required this.isEn,
    required this.l,
    this.onCancel,
  });

  final BookRequest request;
  final Formatters f;
  final bool isEn;
  final AppLocalizations l;
  final VoidCallback? onCancel;

  @override
  Widget build(BuildContext context) {
    final p = context.palette;
    final Color statusColor = switch (request.status) {
      'approved' => AppColors.success,
      'issued' => AppColors.eduBurgundy,
      'rejected' => AppColors.danger,
      'cancelled' => p.muted,
      _ => AppColors.goldDark,
    };
    final String statusText = switch (request.status) {
      'requested' => isEn ? 'Pending Approval' : 'ማጽደቅ በመጠባበቅ ላይ',
      'approved' => isEn ? 'Approved · Ready for Collection' : 'ጸድቋል · ለመውሰድ ዝግጁ',
      'issued' => isEn ? 'Issued' : 'ተሰጥቷል',
      'rejected' => isEn ? 'Rejected' : 'ተከልክሏል',
      'cancelled' => isEn ? 'Cancelled' : 'ተሰርዟል',
      _ => bookRequestStatusLabel(l, request.status),
    };

    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: p.border),
      ),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            BookCover(
              title: request.bookTitle,
              coverUrl: request.bookCoverUrl,
              isDigital: false,
              width: 50,
              height: 70,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Text(
                          request.bookTitle,
                          style: context.serif(14, weight: FontWeight.w700),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Pill(statusText, color: statusColor),
                    ],
                  ),
                  if (request.copyCode != null && request.copyCode!.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      '${isEn ? 'Copy' : 'ቅጂ'}: ${request.copyCode}',
                      style: context.sans(11.5, color: p.text, weight: FontWeight.w600),
                    ),
                  ],
                  if (request.createdAt != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      '${isEn ? 'Requested' : 'የተጠየቀበት'}: ${f.date(request.createdAt)}',
                      style: context.sans(11.5, color: p.muted),
                    ),
                  ],
                  if (request.reviewNote != null && request.reviewNote!.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: statusColor.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        request.reviewNote!,
                        style: context.sans(12, color: p.text),
                      ),
                    ),
                  ],
                  if (onCancel != null) ...[
                    const SizedBox(height: 6),
                    Align(
                      alignment: Alignment.centerRight,
                      child: TextButton.icon(
                        onPressed: onCancel,
                        icon: const Icon(Icons.close_rounded, size: 16),
                        label: Text(l.libCancelRequest),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

final _loanSigProvider = FutureProvider.autoDispose.family<Uint8List?, int>((ref, loanId) async {
  try {
    return Uint8List.fromList(await ref.watch(libraryRepositoryProvider).myLoanSignature(loanId));
  } catch (_) {
    return null;
  }
});

class _LoanDetailSheet extends ConsumerWidget {
  const _LoanDetailSheet({required this.loan});
  final LibraryLoan loan;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = context.l10n;
    final p = context.palette;
    final f = Formatters(l, Localizations.localeOf(context).languageCode);
    final isEn = l.isEn;
    final sigAsync = loan.signatureUrl != null ? ref.watch(_loanSigProvider(loan.id)) : null;

    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(18, 12, 18, 22),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  BookCover(
                    title: loan.bookTitle ?? 'Book',
                    coverUrl: loan.bookCoverUrl,
                    isDigital: false,
                    width: 60,
                    height: 84,
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(loan.bookTitle ?? '', style: context.serif(16, weight: FontWeight.w700)),
                        if (loan.bookAuthor != null)
                          Text(loan.bookAuthor!, style: context.sans(13, color: p.muted)),
                        const SizedBox(height: 4),
                        Pill('${isEn ? 'Copy' : 'ቅጂ'}: ${loan.copyCode}', color: AppColors.eduBurgundy),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              _detailRow(context, isEn ? 'Status' : 'ሁኔታ', loan.isOverdue ? (isEn ? 'Overdue' : 'ጊዜው አልፏል') : (loan.isReturned ? (isEn ? 'Returned' : 'ተመልሷል') : (isEn ? 'Active Loan' : 'በውሰት ላይ'))),
              if (loan.checkedOutAt != null)
                _detailRow(context, isEn ? 'Borrowed On' : 'የተወሰደበት ቀን', f.date(loan.checkedOutAt)),
              if (loan.dueOn != null)
                _detailRow(context, isEn ? 'Due Date' : 'መመለሻ ቀን', f.date(loan.dueOn)),
              if (loan.returnedAt != null)
                _detailRow(context, isEn ? 'Returned On' : 'የተመለሰበት ቀን', f.date(loan.returnedAt)),
              _detailRow(context, isEn ? 'Condition Out' : 'ሲወሰድ የነበረበት ሁኔታ', loan.conditionOut),
              if (loan.conditionIn != null)
                _detailRow(context, isEn ? 'Condition Returned' : 'ሲመለስ የነበረበት ሁኔታ', loan.conditionIn!),
              if (loan.issuerName != null)
                _detailRow(context, isEn ? 'Issued By' : 'የሰጠው', loan.issuerName!),
              if (loan.notes != null && loan.notes!.isNotEmpty)
                _detailRow(context, isEn ? 'Notes' : 'ማስታወሻ', loan.notes!),
              if (sigAsync != null) ...[
                const SizedBox(height: 12),
                Text(isEn ? 'Borrower Signature' : 'የተዋሽ ፊርማ', style: context.sans(12, color: p.muted, weight: FontWeight.w600)),
                const SizedBox(height: 6),
                sigAsync.when(
                  data: (bytes) => bytes == null
                      ? const SizedBox.shrink()
                      : Container(
                          height: 90,
                          width: double.infinity,
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: p.border),
                          ),
                          child: Image.memory(bytes, fit: BoxFit.contain),
                        ),
                  loading: () => const LinearProgressIndicator(),
                  error: (_, _) => const SizedBox.shrink(),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _detailRow(BuildContext context, String label, String value) {
    final p = context.palette;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: context.sans(12.5, color: p.muted)),
          const SizedBox(width: 12),
          Flexible(child: Text(value, style: context.sans(13, weight: FontWeight.w600), textAlign: TextAlign.end)),
        ],
      ),
    );
  }
}
