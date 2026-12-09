import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/l10n/l10n.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../models/admin.dart';
import '../../models/json.dart';
import '../../repositories/providers.dart';
import '../../widgets/brand.dart';
import '../../widgets/states.dart';
import '../auth/session.dart';
import 'learn/edu_widgets.dart';

final _myReportCardProvider = FutureProvider.autoDispose<Json>(
  (ref) => ref.watch(eduRepositoryProvider).myReportCard(),
);

final _studentReportCardProvider = FutureProvider.autoDispose.family<Json, int>(
  (ref, studentId) => ref.watch(eduRepositoryProvider).studentReportCard(studentId),
);

final _myCertificatesProvider = FutureProvider.autoDispose<List<Json>>(
  (ref) => ref.watch(eduRepositoryProvider).myCertificates(),
);

final _allCertificatesProvider = FutureProvider.autoDispose<List<Json>>(
  (ref) => ref.watch(eduRepositoryProvider).certificates(),
);

final _retakesProvider = FutureProvider.autoDispose<List<Json>>(
  (ref) => ref.watch(eduRepositoryProvider).retakes(),
);

Future<String?> _askReasonDialog(BuildContext context, {required String title, required String label}) async {
  final ctrl = TextEditingController();
  final res = await showDialog<String>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(title),
      content: TextField(
        controller: ctrl,
        decoration: InputDecoration(labelText: label),
        autofocus: true,
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Cancel')),
        FilledButton(
          onPressed: () => Navigator.pop(ctx, ctrl.text.trim()),
          child: const Text('Confirm'),
        ),
      ],
    ),
  );
  ctrl.dispose();
  return res;
}

// =============================================================================
// Report Card Screen
// =============================================================================

class EduReportCardScreen extends ConsumerWidget {
  const EduReportCardScreen({super.key, this.studentId});
  final int? studentId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = context.l10n;
    final p = context.palette;
    final async = studentId == null
        ? ref.watch(_myReportCardProvider)
        : ref.watch(_studentReportCardProvider(studentId!));

    return PatternScaffold(
      appBar: AppBar(
        title: Text(l.isEn ? 'Report Card' : 'የውጤት ካርድ'),
      ),
      body: RefreshIndicator(
        color: AppColors.gold,
        onRefresh: () async {
          if (studentId == null) {
            ref.invalidate(_myReportCardProvider);
          } else {
            ref.invalidate(_studentReportCardProvider(studentId!));
          }
        },
        child: AsyncView(
          value: async,
          onRetry: () {
            if (studentId == null) {
              ref.invalidate(_myReportCardProvider);
            } else {
              ref.invalidate(_studentReportCardProvider(studentId!));
            }
          },
          data: (data) {
            final years = asJsonList(data['years']);
            final student = asJson(data['student']);
            if (years.isEmpty) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: [
                  EduEmptyCard(
                    icon: Icons.assignment_outlined,
                    message: l.isEn
                        ? 'No finalized report card records yet.'
                        : 'እስካሁን የጸደቀ የውጤት ካርድ የለም።',
                  ),
                ],
              );
            }
            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
              children: [
                if (student.isNotEmpty)
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Row(
                        children: [
                          CircleAvatar(
                            backgroundColor: AppColors.gold.withValues(alpha: 0.16),
                            child: const Icon(Icons.school_rounded, color: AppColors.gold),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  asStr(student['full_name']) ?? (l.isEn ? 'Student' : 'ተማሪ'),
                                  style: context.sans(15, weight: FontWeight.w700),
                                ),
                                if ((asStr(student['member_no']) ?? '').isNotEmpty)
                                  Text(
                                    asStr(student['member_no']) ?? '',
                                    style: context.sans(12, color: p.muted),
                                  ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                const SizedBox(height: 8),
                for (final year in years) ...[
                  Padding(
                    padding: const EdgeInsets.only(top: 10, bottom: 6),
                    child: Text(
                      asStr(year['academic_year_name']) ?? (l.isEn ? 'Academic Year' : 'የትምህርት ዘመን'),
                      style: context.serif(17, weight: FontWeight.w700),
                    ),
                  ),
                  for (final term in asJsonList(year['terms']))
                    Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    asStr(term['term_name']) ?? (l.isEn ? 'Term' : 'ክፍለ ጊዜ'),
                                    style: context.sans(14, weight: FontWeight.w700),
                                  ),
                                ),
                                if (term['average'] != null)
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: AppColors.gold.withValues(alpha: 0.14),
                                      borderRadius: BorderRadius.circular(100),
                                    ),
                                    child: Text(
                                      '${asDouble(term['average']).toStringAsFixed(1)}%',
                                      style: context.sans(12, weight: FontWeight.w700, color: AppColors.gold),
                                    ),
                                  ),
                              ],
                            ),
                            const Divider(height: 16),
                            for (final c in asJsonList(term['courses']))
                              Padding(
                                padding: const EdgeInsets.symmetric(vertical: 4),
                                child: Row(
                                  children: [
                                    Expanded(
                                      child: Text(
                                        asStr(c['course_name']) ?? asStr(c['subject_name']) ?? '',
                                        style: context.sans(13),
                                      ),
                                    ),
                                    Text(
                                      '${asDouble(c['percent']).toStringAsFixed(1)}%',
                                      style: context.sans(13, weight: FontWeight.w600),
                                    ),
                                    const SizedBox(width: 8),
                                    _ResultChip(result: asStr(c['result']) ?? ''),
                                  ],
                                ),
                              ),
                          ],
                        ),
                      ),
                    ),
                ],
              ],
            );
          },
        ),
      ),
    );
  }
}

class _ResultChip extends StatelessWidget {
  const _ResultChip({required this.result});
  final String result;

  @override
  Widget build(BuildContext context) {
    final passed = result == 'passed' || result == 'approved';
    final failed = result == 'failed' || result == 'rejected';
    final color = passed ? AppColors.success : (failed ? AppColors.danger : AppColors.gold);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(100),
      ),
      child: Text(
        result.isEmpty ? 'PENDING' : result.toUpperCase(),
        style: context.sans(10, weight: FontWeight.w700, color: color),
      ),
    );
  }
}

// =============================================================================
// Certificates Screen
// =============================================================================

class EduCertificatesScreen extends ConsumerWidget {
  const EduCertificatesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = context.l10n;
    final session = ref.watch(sessionProvider);
    final user = session is SignedIn ? session.user : null;
    final canManage = user != null && user.canAny([Perm.educationCertify, Perm.educationManage]);

    if (!canManage) {
      return PatternScaffold(
        appBar: AppBar(title: Text(l.isEn ? 'My Certificates' : 'የምስክር ወረቀቶቼ')),
        body: const _CertificateList(showAll: false),
      );
    }

    return DefaultTabController(
      length: 2,
      child: PatternScaffold(
        appBar: AppBar(
          title: Text(l.isEn ? 'Certificates' : 'የምስክር ወረቀቶች'),
          bottom: TabBar(
            tabs: [
              Tab(text: l.isEn ? 'My Certificates' : 'የእኔ'),
              Tab(text: l.isEn ? 'Manage All' : 'ሁሉንም አስተዳድር'),
            ],
          ),
        ),
        body: const TabBarView(
          children: [
            _CertificateList(showAll: false),
            _CertificateList(showAll: true),
          ],
        ),
      ),
    );
  }
}

class _CertificateList extends ConsumerWidget {
  const _CertificateList({required this.showAll});
  final bool showAll;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = context.l10n;
    final p = context.palette;
    final async = ref.watch(showAll ? _allCertificatesProvider : _myCertificatesProvider);
    return RefreshIndicator(
      color: AppColors.gold,
      onRefresh: () async => ref.invalidate(showAll ? _allCertificatesProvider : _myCertificatesProvider),
      child: AsyncView(
        value: async,
        onRetry: () => ref.invalidate(showAll ? _allCertificatesProvider : _myCertificatesProvider),
        data: (items) {
          if (items.isEmpty) {
            return ListView(
              padding: const EdgeInsets.all(24),
              children: [
                EduEmptyCard(
                  icon: Icons.workspace_premium_outlined,
                  message: l.isEn ? 'No certificates found.' : 'ምንም የምስክር ወረቀት አልተገኘም።',
                ),
              ],
            );
          }
          return ListView.separated(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
            itemCount: items.length,
            separatorBuilder: (_, _) => const SizedBox(height: 8),
            itemBuilder: (context, i) {
              final c = items[i];
              final id = asIntOr(c['id']);
              final status = asStr(c['status']) ?? 'valid';
              final revoked = status == 'revoked';
              final userName = asStr(c['user_name']) ?? '';
              return Card(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Icon(
                            Icons.workspace_premium_rounded,
                            color: revoked ? AppColors.danger : AppColors.gold,
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  asStr(c['course_name']) ?? asStr(c['title']) ?? (l.isEn ? 'Course Certificate' : 'የትምህርት የምስክር ወረቀት'),
                                  style: context.sans(14, weight: FontWeight.w700),
                                ),
                                if (userName.isNotEmpty)
                                  Text(userName, style: context.sans(12, color: p.muted)),
                              ],
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: (revoked ? AppColors.danger : AppColors.success).withValues(alpha: 0.14),
                              borderRadius: BorderRadius.circular(100),
                            ),
                            child: Text(
                              status.toUpperCase(),
                              style: context.sans(10, weight: FontWeight.w700, color: revoked ? AppColors.danger : AppColors.success),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'No: ${asStr(c['number']) ?? '-'} · Code: ${asStr(c['verify_code']) ?? '-'}',
                        style: context.sans(12, color: p.muted),
                      ),
                      if (showAll) ...[
                        const SizedBox(height: 10),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.end,
                          children: [
                            TextButton.icon(
                              onPressed: () async {
                                final reason = await _askReasonDialog(
                                  context,
                                  title: revoked ? 'Reissue Certificate' : 'Revoke Certificate',
                                  label: 'Reason',
                                );
                                if (reason == null || reason.isEmpty) return;
                                final repo = ref.read(eduRepositoryProvider);
                                if (revoked) {
                                  await repo.reissueCertificate(id, reason);
                                } else {
                                  await repo.revokeCertificate(id, reason);
                                }
                                ref.invalidate(_allCertificatesProvider);
                                ref.invalidate(_myCertificatesProvider);
                              },
                              icon: Icon(revoked ? Icons.refresh_rounded : Icons.block_rounded, size: 16),
                              label: Text(revoked ? (l.isEn ? 'Reissue' : 'እንደገና ስጥ') : (l.isEn ? 'Revoke' : 'ሰርዝ')),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}

// =============================================================================
// Retakes Screen
// =============================================================================

class EduRetakesScreen extends ConsumerWidget {
  const EduRetakesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = context.l10n;
    final p = context.palette;
    final session = ref.watch(sessionProvider);
    final user = session is SignedIn ? session.user : null;
    final canDecide = user != null && user.canAny([Perm.educationManage, Perm.educationMarks, Perm.educationAssessments]);

    return PatternScaffold(
      appBar: AppBar(title: Text(l.isEn ? 'Course Retakes' : 'ድጋሚ ፈተና / ትምህርት')),
      body: RefreshIndicator(
        color: AppColors.gold,
        onRefresh: () async => ref.invalidate(_retakesProvider),
        child: AsyncView(
          value: ref.watch(_retakesProvider),
          onRetry: () => ref.invalidate(_retakesProvider),
          data: (items) {
            if (items.isEmpty) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: [
                  EduEmptyCard(
                    icon: Icons.replay_rounded,
                    message: l.isEn ? 'No retake requests found.' : 'ምንም የድጋሚ ፈተና ጥያቄ አልተገኘም።',
                  ),
                ],
              );
            }
            return ListView.separated(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
              itemCount: items.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (context, i) {
                final r = items[i];
                final id = asIntOr(r['id']);
                final status = asStr(r['status']) ?? 'pending';
                final userName = asStr(r['user_name']) ?? '';
                final note = asStr(r['note']) ?? '';
                return Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                asStr(r['course_name']) ?? (l.isEn ? 'Course Retake' : 'ድጋሚ ትምህርት'),
                                style: context.sans(14, weight: FontWeight.w700),
                              ),
                            ),
                            _ResultChip(result: status),
                          ],
                        ),
                        if (userName.isNotEmpty)
                          Padding(
                            padding: const EdgeInsets.only(top: 4),
                            child: Text(userName, style: context.sans(12, color: p.muted)),
                          ),
                        if (note.isNotEmpty)
                          Padding(
                            padding: const EdgeInsets.only(top: 4),
                            child: Text(note, style: context.sans(12)),
                          ),
                        if (canDecide && status == 'pending') ...[
                          const SizedBox(height: 10),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.end,
                            children: [
                              TextButton(
                                onPressed: () async {
                                  await ref.read(eduRepositoryProvider).decideRetake(id, 'rejected');
                                  ref.invalidate(_retakesProvider);
                                },
                                child: Text(l.isEn ? 'Reject' : 'ውድቅ አድርግ'),
                              ),
                              const SizedBox(width: 8),
                              FilledButton(
                                onPressed: () async {
                                  await ref.read(eduRepositoryProvider).decideRetake(id, 'approved');
                                  ref.invalidate(_retakesProvider);
                                },
                                child: Text(l.isEn ? 'Approve' : 'ፍቀድ'),
                              ),
                            ],
                          ),
                        ],
                      ],
                    ),
                  ),
                );
              },
            );
          },
        ),
      ),
    );
  }
}
