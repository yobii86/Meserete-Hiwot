import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/l10n/l10n.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../models/json.dart';
import '../../repositories/providers.dart';
import '../../widgets/brand.dart';
import '../../widgets/dialogs.dart';
import '../../widgets/states.dart';
import 'admin_widgets.dart';
import 'report_export.dart';

final inventoryDashboardProvider = FutureProvider.autoDispose<Json>((ref) => ref.watch(adminRepositoryProvider).inventoryDashboard());

/// General Items & Inventory Dashboard (/admin/inventory).
class InventoryDashboardScreen extends ConsumerWidget {
  const InventoryDashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l = context.l10n;
    final isEn = l.isEn;
    final f = Formatters(l, Localizations.localeOf(context).languageCode);
    final async = ref.watch(inventoryDashboardProvider);

    return AdminScaffold(
      title: isEn ? 'General Items & Inventory' : 'አጠቃላይ ንብረት እና ዕቃዎች',
      actions: [
        ReportExportButton(
          kind: 'inventory',
          label: isEn ? 'Inventory' : 'ንብረት ክምችት',
          extra: [
            ExtraReport(kind: 'inventory-transactions', label: isEn ? 'Stock Movements' : 'የክምችት እንቅስቃሴ'),
            ExtraReport(kind: 'inventory-fines', label: l.fines),
          ],
        ),
        IconButton(
          tooltip: l.reports,
          icon: const Icon(Icons.insights_outlined),
          onPressed: () => context.push('/admin/reports'),
        ),
      ],
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(inventoryDashboardProvider),
        child: AsyncView(
          value: async,
          onRetry: () => ref.invalidate(inventoryDashboardProvider),
          data: (d) {
            final t = asJson(d['totals']);
            final byUnit = asJsonList(d['available_by_unit']);
            final movements = asJsonList(d['recent_movements']);
            final kpis = [
              (isEn ? 'Total Items' : 'ጠቅላላ ዕቃዎች', '${asIntOr(t['total_items'])}', Icons.inventory_2_outlined, false, '/admin/items'),
              (isEn ? 'Quantity Items' : 'በብዛት የሚቆጠሩ', '${asIntOr(t['quantity_items'])}', Icons.numbers_rounded, false, '/admin/items'),
              (isEn ? 'Tracked Assets' : 'ተለይተው የሚቆጠሩ', '${asIntOr(t['total_assets'])}', Icons.qr_code_2_rounded, false, '/admin/assets'),
              (isEn ? 'Active Borrowings' : 'ንቁ ውሰታዎች', '${asIntOr(t['active_borrowings'])}', Icons.swap_horiz_rounded, false, '/admin/borrowings'),
              (isEn ? 'Active Assignments' : 'የተመደቡ ንብረቶች', '${asIntOr(t['active_assignments'])}', Icons.assignment_ind_outlined, false, '/admin/assets'),
              (isEn ? 'Pending Requests' : 'በመጠባበቅ ላይ ያሉ', '${asIntOr(t['pending_requests'])}', Icons.hourglass_top_rounded, asIntOr(t['pending_requests']) > 0, '/admin/borrowings'),
              (isEn ? 'Overdue Returns' : 'ጊዜ ያለፈባቸው', '${asIntOr(t['overdue_returns'])}', Icons.warning_amber_rounded, asIntOr(t['overdue_returns']) > 0, '/admin/borrowings'),
              (isEn ? 'Low Stock' : 'ያለቀ / ዝቅተኛ ክምችት', '${asIntOr(t['low_stock_items'])}', Icons.trending_down_rounded, asIntOr(t['low_stock_items']) > 0, '/admin/items'),
              (isEn ? 'Damaged' : 'የተጎዱ', '${asIntOr(t['damaged_items'])}', Icons.build_circle_outlined, asIntOr(t['damaged_items']) > 0, '/admin/stock-movements'),
              (isEn ? 'Lost' : 'የጠፉ', '${asIntOr(t['lost_items'])}', Icons.report_problem_outlined, asIntOr(t['lost_items']) > 0, '/admin/stock-movements'),
              (isEn ? 'Outstanding Fines' : 'ያልተከፈሉ ቅጣቶች', f.money(asDouble(t['outstanding_fines']), 'ETB'), Icons.payments_outlined, asDouble(t['outstanding_fines']) > 0, '/admin/fines'),
              (isEn ? 'Paid Fines' : 'የተከፈሉ ቅጣቶች', f.money(asDouble(t['paid_fines']), 'ETB'), Icons.check_circle_outline_rounded, false, '/admin/fines'),
            ];

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
              children: [
                SectionHeader(title: isEn ? 'Quick Actions' : 'ፈጣን ተግባራት'),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    ActionChip(avatar: const Icon(Icons.inventory_2_outlined, size: 18), label: Text(l.items), onPressed: () => context.push('/admin/items')),
                    ActionChip(avatar: const Icon(Icons.qr_code_2_rounded, size: 18), label: Text(isEn ? 'Assets' : 'ንብረቶች'), onPressed: () => context.push('/admin/assets')),
                    ActionChip(avatar: const Icon(Icons.add_shopping_cart_rounded, size: 18), label: Text(l.issueBorrowing), onPressed: () => context.push('/admin/borrowings/new')),
                    ActionChip(avatar: const Icon(Icons.swap_vert_rounded, size: 18), label: Text(isEn ? 'Stock Ledger' : 'የክምችት እንቅስቃሴ'), onPressed: () => context.push('/admin/stock-movements')),
                    ActionChip(avatar: const Icon(Icons.request_quote_outlined, size: 18), label: Text(l.fines), onPressed: () => context.push('/admin/fines')),
                    ActionChip(avatar: const Icon(Icons.upload_file_rounded, size: 18), label: Text(l.bulkImport), onPressed: () => context.push('/admin/import')),
                  ],
                ),
                SectionHeader(title: l.dashboard),
                GridView.count(
                  crossAxisCount: 2,
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  mainAxisSpacing: 10,
                  crossAxisSpacing: 10,
                  childAspectRatio: 1.7,
                  children: [
                    for (final k in kpis)
                      StatTile(label: k.$1, value: k.$2, icon: k.$3, highlight: k.$4, onTap: () => context.push(k.$5)),
                  ],
                ),
                if (byUnit.isNotEmpty) ...[
                  SectionHeader(title: isEn ? 'Available Stock by Unit' : 'በመለኪያ የተከፋፈለ ክምችት'),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      for (final u in byUnit)
                        Chip(
                          avatar: const Icon(Icons.straighten_rounded, size: 16),
                          label: Text('${u['unit_name']}: ${asIntOr(u['available_total'])} / ${asIntOr(u['total_qty'])} ${u['unit_abbr']}'),
                        ),
                    ],
                  ),
                ],
                SectionHeader(title: isEn ? 'Recent Stock Movements' : 'የቅርብ ጊዜ የክምችት እንቅስቃሴዎች', trailing: l.all, onTrailingTap: () => context.push('/admin/stock-movements')),
                if (movements.isEmpty)
                  EmptyView(icon: Icons.swap_vert_rounded, message: l.noResults)
                else
                  for (final m in movements)
                    TrackTile(
                      title: '${m['item_name']} (${m['movement_type']})',
                      subtitle: '${m['reference']} · ${m['reason'] ?? ''} · ${m['actor_name'] ?? ''}',
                      leading: ListThumb(icon: asIntOr(m['quantity_delta']) >= 0 ? Icons.arrow_downward_rounded : Icons.arrow_upward_rounded),
                      trailing: Pill('${asIntOr(m['quantity_delta']) >= 0 ? '+' : ''}${asIntOr(m['quantity_delta'])} → ${asIntOr(m['balance_after'])}'),
                    ),
              ],
            );
          },
        ),
      ),
    );
  }
}

/// Individually Tracked Assets Register (/admin/assets).
class InventoryAssetsScreen extends ConsumerStatefulWidget {
  const InventoryAssetsScreen({super.key});
  @override
  ConsumerState<InventoryAssetsScreen> createState() => _InventoryAssetsScreenState();
}

class _InventoryAssetsScreenState extends ConsumerState<InventoryAssetsScreen> {
  final _ctrl = PagedListController<Json>();
  String _q = '';
  String? _status;

  Future<void> _registerAsset() async {
    final l = context.l10n;
    final isEn = l.isEn;
    final item = await pickItem(context);
    if (item == null || !mounted) return;
    if (item.trackingMode != 'asset') {
      showSnack(context, isEn ? 'Select an item with Asset tracking mode' : 'በተናጠል የሚቆጠር ዕቃ ይምረጡ');
      return;
    }
    final serialCtrl = TextEditingController();
    final costCtrl = TextEditingController();
    final condCtrl = TextEditingController(text: 'Good');
    final ok = await showDialog<bool>(
      context: context,
      builder: (dCtx) => AlertDialog(
        title: Text(isEn ? 'Register Asset: ${item.name}' : 'ንብረት መመዝገብ: ${item.name}'),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          TextField(controller: serialCtrl, decoration: InputDecoration(labelText: isEn ? 'Serial Number (optional)' : 'ሴሪያል ቁጥር')),
          const SizedBox(height: 8),
          TextField(controller: costCtrl, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: isEn ? 'Purchase Cost (ETB)' : 'የግዢ ዋጋ (ብር)')),
          const SizedBox(height: 8),
          TextField(controller: condCtrl, decoration: InputDecoration(labelText: l.condition)),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dCtx, false), child: Text(l.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dCtx, true), child: Text(l.save)),
        ],
      ),
    );
    if (ok == true && mounted) {
      await runWithProgress(
        context,
        () => ref.read(adminRepositoryProvider).createInventoryAsset({
          'item_id': item.id,
          if (serialCtrl.text.trim().isNotEmpty) 'serial_number': serialCtrl.text.trim(),
          if (double.tryParse(costCtrl.text.trim()) != null) 'purchase_cost': double.parse(costCtrl.text.trim()),
          if (condCtrl.text.trim().isNotEmpty) 'condition': condCtrl.text.trim(),
        }),
        success: l.saved,
      );
      _ctrl.refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final isEn = l.isEn;
    return AdminScaffold(
      title: isEn ? 'Tracked Assets' : 'የተመዘገቡ ንብረቶች',
      fab: FloatingActionButton.extended(onPressed: _registerAsset, icon: const Icon(Icons.add_rounded), label: Text(isEn ? 'Register Asset' : 'ንብረት መዝግብ')),
      body: Column(children: [
        Padding(padding: const EdgeInsets.fromLTRB(16, 8, 16, 4), child: SearchBox(onChanged: (v) => setState(() => _q = v))),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Row(children: [
            for (final s in [null, 'available', 'borrowed', 'assigned', 'under_repair', 'damaged', 'lost', 'retired'])
              Padding(
                padding: const EdgeInsets.only(right: 6),
                child: ChoiceChip(label: Text(s ?? l.all), selected: _status == s, onSelected: (_) => setState(() => _status = s)),
              ),
          ]),
        ),
        Expanded(
          child: PagedListView<Json>(
            key: ValueKey('$_status|$_q'),
            controller: _ctrl,
            fetch: (page) => ref.read(adminRepositoryProvider).inventoryAssets(status: _status, q: _q.isEmpty ? null : _q, page: page),
            emptyMessage: l.noResults,
            emptyIcon: Icons.qr_code_2_rounded,
            itemBuilder: (context, a, _) => TrackTile(
              title: '${a['asset_code']} — ${a['item_name']}',
              subtitle: [
                if (a['serial_number'] != null) 'SN: ${a['serial_number']}',
                if (a['custodian_name'] != null) '${a['custodian_name']}',
                if (a['location_name'] != null) '${a['location_name']}',
              ].join(' · '),
              leading: const ListThumb(icon: Icons.qr_code_2_rounded),
              trailing: Pill('${a['status']}'),
              onTap: () async {
                final u = await pickUsers(context, multiple: false);
                if (u == null || !context.mounted) return;
                await runWithProgress(
                  context,
                  () => ref.read(adminRepositoryProvider).assignInventoryAsset(asIntOr(a['id']), {'user_id': u.ids.first, 'reason': 'Assigned via Assets Register'}),
                  success: l.saved,
                );
                _ctrl.refresh();
              },
            ),
          ),
        ),
      ]),
    );
  }
}

/// Stock Movements Ledger (/admin/stock-movements).
class StockMovementsScreen extends ConsumerStatefulWidget {
  const StockMovementsScreen({super.key});
  @override
  ConsumerState<StockMovementsScreen> createState() => _StockMovementsScreenState();
}

class _StockMovementsScreenState extends ConsumerState<StockMovementsScreen> {
  final _ctrl = PagedListController<Json>();
  String? _type;

  Future<void> _recordStockOp(String op) async {
    final l = context.l10n;
    final item = await pickItem(context);
    if (item == null || !mounted) return;
    final qtyCtrl = TextEditingController(text: '1');
    final reasonCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (dCtx) => AlertDialog(
        title: Text('$op: ${item.name}'),
        content: Column(mainAxisSize: MainAxisSize.min, children: [
          TextField(controller: qtyCtrl, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: op == 'adjust' ? 'Delta (+/-)' : l.quantity)),
          const SizedBox(height: 8),
          TextField(controller: reasonCtrl, decoration: InputDecoration(labelText: l.reason)),
        ]),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dCtx, false), child: Text(l.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dCtx, true), child: Text(l.save)),
        ],
      ),
    );
    if (ok != true || !mounted) return;
    final q = int.tryParse(qtyCtrl.text.trim()) ?? 0;
    final reason = reasonCtrl.text.trim().isEmpty ? op : reasonCtrl.text.trim();
    final repo = ref.read(adminRepositoryProvider);
    await runWithProgress(context, () async {
      if (op == 'receive') return repo.receiveStock(item.id, {'quantity': q, 'movement_type': 'purchase', 'reason': reason});
      if (op == 'consume') return repo.consumeStock(item.id, {'quantity': q, 'reason': reason});
      return repo.adjustStock(item.id, {'quantity_delta': q, 'reason': reason});
    }, success: l.saved);
    _ctrl.refresh();
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final isEn = l.isEn;
    return AdminScaffold(
      title: isEn ? 'Stock Movements' : 'የክምችት እንቅስቃሴ መዝገብ',
      actions: [
        PopupMenuButton<String>(
          icon: const Icon(Icons.add_circle_outline_rounded),
          onSelected: _recordStockOp,
          itemBuilder: (_) => [
            PopupMenuItem(value: 'receive', child: Text(isEn ? 'Record Receipt / Purchase' : 'ግዢ / ገቢ መዝግብ')),
            PopupMenuItem(value: 'consume', child: Text(isEn ? 'Record Consumption' : 'ፍጆታ መዝግብ')),
            PopupMenuItem(value: 'adjust', child: Text(isEn ? 'Stock Adjustment' : 'የክምችት ማስተካከያ')),
          ],
        ),
      ],
      body: Column(children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
          child: Row(children: [
            for (final t in [null, 'opening_balance', 'purchase', 'receipt', 'issue', 'consumption', 'return', 'damage', 'loss', 'adjustment'])
              Padding(
                padding: const EdgeInsets.only(right: 6),
                child: ChoiceChip(label: Text(t ?? l.all), selected: _type == t, onSelected: (_) => setState(() => _type = t)),
              ),
          ]),
        ),
        Expanded(
          child: PagedListView<Json>(
            key: ValueKey(_type),
            controller: _ctrl,
            fetch: (page) => ref.read(adminRepositoryProvider).stockMovements(movementType: _type, page: page),
            emptyMessage: l.noResults,
            emptyIcon: Icons.swap_vert_rounded,
            itemBuilder: (context, m, _) => TrackTile(
              title: '${m['item_name']} (${m['movement_type']})',
              subtitle: '${m['reference']} · ${m['reason'] ?? ''} · ${m['performed_by_name'] ?? ''}',
              leading: ListThumb(icon: asIntOr(m['quantity_delta']) >= 0 ? Icons.arrow_downward_rounded : Icons.arrow_upward_rounded),
              trailing: Pill('${asIntOr(m['quantity_delta']) >= 0 ? '+' : ''}${asIntOr(m['quantity_delta'])} → ${asIntOr(m['balance_after'])}'),
            ),
          ),
        ),
      ]),
    );
  }
}

/// Complete Fine Assessments, Payments & Adjustments tab for FinesAdminScreen.
class FineAssessmentsTab extends ConsumerStatefulWidget {
  const FineAssessmentsTab({super.key});
  @override
  ConsumerState<FineAssessmentsTab> createState() => _FineAssessmentsTabState();
}

class _FineAssessmentsTabState extends ConsumerState<FineAssessmentsTab> {
  final _ctrl = PagedListController<Json>();
  String? _status = 'outstanding';
  String _q = '';

  Future<void> _openFineDetail(int id) async {
    final l = context.l10n;
    final isEn = l.isEn;
    final repo = ref.read(adminRepositoryProvider);
    final detail = await runWithProgress(context, () => repo.fineAssessment(id));
    if (detail == null || !mounted) return;
    final f = Formatters(l, Localizations.localeOf(context).languageCode);
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
          child: ListView(shrinkWrap: true, children: [
            Text('${detail['reference']} · ${detail['fine_type']}', style: ctx.serif(18)),
            const SizedBox(height: 6),
            Text('${detail['user_name']} (${detail['user_phone'] ?? ''}) · ${detail['item_name'] ?? ''}', style: ctx.sans(13)),
            const SizedBox(height: 10),
            SettingsGroup(children: [
              SettingsTile(icon: Icons.receipt_long_outlined, label: isEn ? 'Original' : 'መጀመሪያ', value: f.money(asDouble(detail['original_amount']), 'ETB')),
              SettingsTile(icon: Icons.tune_rounded, label: isEn ? 'Adjusted' : 'የተስተካከለ', value: f.money(asDouble(detail['adjusted_amount']), 'ETB')),
              SettingsTile(icon: Icons.payments_outlined, label: isEn ? 'Paid' : 'የተከፈለ', value: f.money(asDouble(detail['paid_amount']), 'ETB')),
              SettingsTile(icon: Icons.money_off_outlined, label: isEn ? 'Waived' : 'ይቅር የተባለ', value: f.money(asDouble(detail['waived_amount']), 'ETB')),
              SettingsTile(icon: Icons.account_balance_wallet_outlined, label: isEn ? 'Remaining' : 'ቀሪ ዕዳ', value: f.money(asDouble(detail['remaining_balance']), 'ETB')),
              SettingsTile(icon: Icons.info_outline_rounded, label: l.status, value: '${detail['status']}'),
            ]),
            const SizedBox(height: 12),
            Wrap(spacing: 8, runSpacing: 8, children: [
              if (asDouble(detail['remaining_balance']) > 0 && !['waived', 'reversed', 'paid'].contains(detail['status']))
                FilledButton.icon(
                  icon: const Icon(Icons.payments_outlined),
                  label: Text(isEn ? 'Record Payment' : 'ክፍያ መዝግብ'),
                  onPressed: () async {
                    final amt = await promptText(context, title: isEn ? 'Payment Amount' : 'የክፍያ መጠን', label: l.fineAmount, initial: '${asDouble(detail['remaining_balance'])}');
                    final parsed = double.tryParse(amt ?? '');
                    if (parsed == null || parsed <= 0 || !context.mounted) return;
                    final refText = await promptText(context, title: isEn ? 'Receipt Reference' : 'የደረሰኝ ቁጥር', label: isEn ? 'Receipt Ref' : 'ደረሰኝ');
                    if (!context.mounted) return;
                    await runWithProgress(context, () => repo.recordFinePayment(id, {'amount': parsed, 'payment_method': 'cash', if (refText != null && refText.trim().isNotEmpty) 'receipt_reference': refText.trim()}), success: l.saved);
                    if (ctx.mounted) Navigator.pop(ctx);
                    _ctrl.refresh();
                  },
                ),
              if (!['paid', 'waived', 'reversed'].contains(detail['status']))
                OutlinedButton(
                  onPressed: () async {
                    final reason = await promptText(context, title: l.waiveFine, label: l.reason, required: true);
                    if (reason == null || reason.trim().length < 3 || !context.mounted) return;
                    await runWithProgress(context, () => repo.waiveFine(id, reason.trim()), success: l.saved);
                    if (ctx.mounted) Navigator.pop(ctx);
                    _ctrl.refresh();
                  },
                  child: Text(l.waiveFine),
                ),
              if (!['waived', 'reversed'].contains(detail['status']))
                OutlinedButton(
                  onPressed: () async {
                    final amt = await promptText(context, title: isEn ? 'Adjust Fine' : 'ቅጣት ማስተካከል', label: l.fineAmount, initial: '${asDouble(detail['adjusted_amount'])}');
                    final parsed = double.tryParse(amt ?? '');
                    if (parsed == null || parsed < 0 || !context.mounted) return;
                    final reason = await promptText(context, title: l.reason, label: l.reason, required: true);
                    if (reason == null || reason.trim().length < 3 || !context.mounted) return;
                    await runWithProgress(context, () => repo.adjustFine(id, parsed, reason.trim()), success: l.saved);
                    if (ctx.mounted) Navigator.pop(ctx);
                    _ctrl.refresh();
                  },
                  child: Text(isEn ? 'Adjust' : 'አስተካክል'),
                ),
            ]),
            if (asJsonList(detail['payments']).isNotEmpty) ...[
              SectionHeader(title: isEn ? 'Payment History' : 'የክፍያ ታሪክ'),
              for (final p in asJsonList(detail['payments']))
                ListTile(
                  dense: true,
                  contentPadding: EdgeInsets.zero,
                  title: Text('${p['reference']} · ${f.money(asDouble(p['amount']), 'ETB')} (${p['payment_method']})'),
                  subtitle: Text('${p['paid_on']} · ${p['receipt_reference'] ?? ''} · ${p['recorded_by_name'] ?? ''}'),
                ),
            ],
          ]),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final f = Formatters(l, Localizations.localeOf(context).languageCode);
    return Column(children: [
      Padding(padding: const EdgeInsets.fromLTRB(16, 8, 16, 4), child: SearchBox(onChanged: (v) => setState(() => _q = v))),
      SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 16),
        child: Row(children: [
          for (final s in [('outstanding', 'Outstanding'), ('paid', 'Paid'), ('waived', 'Waived'), ('disputed', 'Disputed'), (null, l.all)])
            Padding(
              padding: const EdgeInsets.only(right: 6),
              child: ChoiceChip(label: Text(s.$2), selected: _status == s.$1, onSelected: (_) => setState(() => _status = s.$1)),
            ),
        ]),
      ),
      Expanded(
        child: PagedListView<Json>(
          key: ValueKey('$_status|$_q'),
          controller: _ctrl,
          fetch: (page) => ref.read(adminRepositoryProvider).fineAssessments(status: _status, q: _q.isEmpty ? null : _q, page: page),
          emptyMessage: l.noResults,
          emptyIcon: Icons.request_quote_outlined,
          itemBuilder: (context, a, _) => TrackTile(
            title: '${a['user_name']} — ${a['fine_type']} (${a['reference']})',
            subtitle: '${a['item_name'] ?? ''} · Bal: ${f.money(asDouble(a['remaining_balance']), 'ETB')} / ${f.money(asDouble(a['adjusted_amount']), 'ETB')}',
            leading: const ListThumb(icon: Icons.request_quote_outlined),
            trailing: Pill('${a['status']}'),
            onTap: () => _openFineDetail(asIntOr(a['id'])),
          ),
        ),
      ),
    ]);
  }
}
