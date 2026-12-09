<?php

namespace App\Mz\Services;

use App\Mz\Auth\Audit;
use App\Mz\Auth\AuthContext;
use App\Mz\Notifications\Notifications;
use App\Mz\Support\ApiError;
use App\Mz\Support\Dates;
use App\Mz\Support\Num;
use App\Mz\Support\Page;
use App\Mz\Support\T;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * General Items Borrowing, Issuing, Consumption, Return Inspection, Signatures & Fines.
 */
final class Borrowings
{
    private const OPEN = ['active', 'partially_returned'];

    private static function policies(): array
    {
        return [
            'fines' => Settings::get('fines.policy') ?? ['enabled' => false, 'amount' => 0, 'period' => 'day', 'grace_days' => 0, 'max_amount' => null, 'currency' => 'ETB'],
            'reminders' => Settings::get('borrowing.reminders') ?? ['days_before' => 3, 'overdue_repeat_days' => 7, 'default_loan_days' => 14],
        ];
    }

    private static function base(bool $excludeBooks = true): Builder
    {
        $qb = DB::table('borrowings as b')
            ->join('items as i', 'i.id', '=', 'b.item_id')
            ->join('users as u', 'u.id', '=', 'b.user_id')
            ->leftJoin('borrowing_signatures as s', 's.borrowing_id', '=', 'b.id')
            ->leftJoin('users as iss', 'iss.id', '=', 'b.issued_by')
            ->leftJoin('roles as issr', 'issr.id', '=', 'iss.role_id')
            ->leftJoin('users as rt', 'rt.id', '=', 'b.returned_to')
            ->leftJoin('roles as rtr', 'rtr.id', '=', 'rt.role_id');

        $selects = [
            'b.*',
            'i.name as item_name',
            'i.domain as item_domain',
            'i.code as item_code',
            'i.image as item_image',
            'i.category as item_category',
            'u.full_name as user_name',
            'u.phone as user_phone',
            's.signed_at',
            Actor::hiddenName('iss', 'issr', 'issued_by_name'),
            Actor::hiddenName('rt', 'rtr', 'returned_to_name'),
        ];

        if (Schema::hasTable('inventory_assets') && Schema::hasColumn('borrowings', 'asset_id')) {
            $qb->leftJoin('inventory_assets as ia', 'ia.id', '=', 'b.asset_id');
            $selects[] = 'ia.asset_code';
        }
        if (Schema::hasColumn('items', 'is_consumable')) {
            $selects[] = 'i.is_consumable';
            $selects[] = 'i.requires_return';
            $selects[] = 'i.fine_applicable';
            $selects[] = 'i.fine_amount_override';
            $selects[] = 'i.fine_period_override';
            $selects[] = 'i.grace_days_override';
        }

        $qb->select($selects);

        if ($excludeBooks) {
            $qb->where(function ($w) {
                $w->whereNull('i.category')->orWhereNotIn('i.category', ['books', 'book', 'መጻሕፍት']);
            });
        }
        return $qb;
    }

    public static function outstandingOf(object $b): int
    {
        $returned = (int) ($b->returned_quantity ?? 0);
        $missing = (int) ($b->missing_quantity ?? 0);
        $lost = (int) ($b->lost_quantity ?? 0);
        return max(0, (int) $b->quantity - $returned - $missing - $lost);
    }

    public static function serialize(object $b, array $pol, bool $admin = false, ?string $today = null): array
    {
        $today ??= Dates::todayLocal();
        $open = in_array($b->status, self::OPEN, true);
        $due = Dates::toDateOnly($b->due_on);
        $txType = $b->transaction_type ?? 'borrowing';
        $requiresReturn = $txType !== 'consumption' && (! isset($b->requires_return) || $b->requires_return);
        $outstanding = self::outstandingOf($b);
        $deadline = $open && $requiresReturn
            ? Fines::deadlineState($due, $today, (int) $pol['reminders']['days_before'])
            : ['state' => $b->status, 'days_remaining' => null, 'days_overdue' => null];
        $effPolicy = Fines::resolvePolicy($b);
        $fine = $open && $requiresReturn && ! $b->fine_overridden
            ? Fines::compute($due, $today, $effPolicy, max(1, $outstanding))
            : Num::n($b->fine_amount);

        $out = [
            'id' => (int) $b->id,
            'transaction_type' => $txType,
            'item' => ['id' => (int) $b->item_id, 'name' => $b->item_name, 'code' => $b->item_code, 'image_url' => Storage::url($b->item_image), 'domain' => $b->item_domain ?? 'mezmur'],
            'asset_id' => isset($b->asset_id) && $b->asset_id ? (int) $b->asset_id : null,
            'asset_code' => $b->asset_code ?? null,
            'department_id' => isset($b->department_id) && $b->department_id ? (int) $b->department_id : null,
            'quantity' => (int) $b->quantity,
            'outstanding_quantity' => $outstanding,
            'borrowed_on' => Dates::toDateOnly($b->borrowed_on),
            'due_on' => $due,
            'status' => $b->status,
            'deadline_state' => $deadline['state'],
            'days_remaining' => $deadline['days_remaining'],
            'days_overdue' => $deadline['days_overdue'],
            'issue_condition' => $b->issue_condition ?? null,
            'returned_on' => Dates::toDateOnly($b->returned_on),
            'returned_quantity' => (int) ($b->returned_quantity ?? 0),
            'damaged_quantity' => (int) ($b->damaged_quantity ?? 0),
            'missing_quantity' => (int) ($b->missing_quantity ?? 0),
            'lost_quantity' => (int) ($b->lost_quantity ?? 0),
            'return_condition' => $b->return_condition,
            'fine' => ['amount' => $fine, 'currency' => ($pol['fines']['currency'] ?? null) ?: 'ETB', 'status' => $b->fine_status, 'overridden' => (bool) $b->fine_overridden],
            'signed' => (bool) $b->signed_at,
            'signed_at' => $b->signed_at ?? null,
            'received_confirmed_at' => $b->received_confirmed_at ?? null,
            'notes' => $b->notes,
            'renewals' => (int) ($b->renewals ?? 0),
            'approved_at' => $b->approved_at ?? null,
            'rejection_reason' => $b->rejection_reason ?? null,
            'created_at' => $b->created_at,
        ];
        if ($admin) {
            $out['user'] = ['id' => (int) $b->user_id, 'full_name' => $b->user_name, 'phone' => $b->user_phone];
            $out['batch_id'] = $b->batch_id;
            $out['issued_by_name'] = $b->issued_by_name;
            $out['returned_to_name'] = $b->returned_to_name;
            $out['return_notes'] = $b->return_notes;
            $out['fine']['override_reason'] = $b->fine_override_reason;
        }
        return $out;
    }

    private static function applyFilter(Builder $qb, array $f, string $today): Builder
    {
        if (! empty($f['user_id'])) $qb->where('b.user_id', $f['user_id']);
        if (! empty($f['item_id'])) $qb->where('b.item_id', $f['item_id']);
        if (! empty($f['batch_id'])) $qb->where('b.batch_id', $f['batch_id']);
        if (! empty($f['transaction_type']) && Schema::hasColumn('borrowings', 'transaction_type')) {
            $qb->where('b.transaction_type', $f['transaction_type']);
        }
        $status = $f['status'] ?? null;
        if ($status === 'open') $qb->whereIn('b.status', self::OPEN);
        elseif ($status === 'pending') $qb->where('b.status', 'pending_approval');
        elseif ($status === 'overdue') $qb->whereIn('b.status', self::OPEN)->where('b.due_on', '<', $today);
        elseif ($status) $qb->where('b.status', $status);
        if (! empty($f['due_from'])) $qb->where('b.due_on', '>=', $f['due_from']);
        if (! empty($f['due_to'])) $qb->where('b.due_on', '<=', $f['due_to']);
        if (! empty($f['fine_status'])) $qb->where('b.fine_status', $f['fine_status']);
        if (! empty($f['domain'])) $qb->where('i.domain', $f['domain']);
        if (! empty($f['department_id'])) $qb->where('i.department_id', $f['department_id']);
        if (! empty($f['category'])) $qb->where('i.category', $f['category']);
        if (! empty($f['q'])) {
            $q = $f['q'];
            $qb->where(fn ($w) => $w->where('u.full_name', 'like', "%$q%")->orWhere('u.phone', 'like', "%$q%")->orWhere('i.name', 'like', "%$q%")->orWhere('i.code', 'like', "$q%"));
        }
        return $qb;
    }

    public static function listForUser(int $userId, array $f, array $page): array
    {
        $pol = self::policies();
        $today = Dates::todayLocal();
        $qb = self::applyFilter(self::base()->where('b.user_id', $userId), ['status' => $f['status'] ?? null, 'domain' => $f['domain'] ?? null], $today)->orderBy('b.status')->orderBy('b.due_on');
        $res = Page::paginate($qb, $page);
        return ['items' => array_map(fn ($b) => self::serialize($b, $pol, false, $today), $res['items']), 'meta' => $res['meta']];
    }

    public static function getForUser(int $userId, int $id): array
    {
        $b = self::base(excludeBooks: false)->where(['b.id' => $id, 'b.user_id' => $userId])->first();
        if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
        $out = self::serialize($b, self::policies());
        if (Schema::hasTable('borrowing_returns')) {
            $out['returns'] = DB::table('borrowing_returns')->where('borrowing_id', $id)->orderByDesc('id')->get()->all();
        }
        if (Schema::hasTable('fine_assessments')) {
            $out['fine_assessments'] = array_map(fn ($a) => Fines::serializeAssessment($a), DB::table('fine_assessments')->where('borrowing_id', $id)->where('status', '!=', 'reversed')->orderByDesc('id')->get()->all());
        }
        return $out;
    }

    public static function adminList(array $f, array $page): array
    {
        $pol = self::policies();
        $today = Dates::todayLocal();
        $qb = self::applyFilter(self::base(), $f, $today)->orderBy('b.due_on')->orderByDesc('b.id');
        $res = Page::paginate($qb, $page);
        return ['items' => array_map(fn ($b) => self::serialize($b, $pol, true, $today), $res['items']), 'meta' => $res['meta']];
    }

    public static function adminGet(int $id): array
    {
        $b = self::base(excludeBooks: false)->where('b.id', $id)->first();
        if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
        $out = self::serialize($b, self::policies(), true);
        if (Schema::hasTable('borrowing_returns')) {
            $out['returns'] = DB::table('borrowing_returns as br')
                ->leftJoin('users as au', 'au.id', '=', 'br.assessed_by')
                ->leftJoin('users as ru', 'ru.id', '=', 'br.received_by')
                ->where('br.borrowing_id', $id)->orderByDesc('br.id')
                ->get(['br.*', 'au.full_name as assessed_by_name', 'ru.full_name as received_by_name'])
                ->all();
        }
        if (Schema::hasTable('fine_assessments')) {
            $out['fine_assessments'] = Fines::listAssessments(['borrowing_id' => $id], ['page' => 1, 'limit' => 50, 'offset' => 0])['items'];
        }
        return $out;
    }

    // ------------------------------------------------------------------ issue & member request
    private static function resolveDates(array $input, array $pol): array
    {
        $borrowedOn = ($input['borrowed_on'] ?? null) ?: Dates::todayLocal();
        $dueOn = ($input['due_on'] ?? null) ?: Dates::addDays($borrowedOn, (int) ($input['loan_days'] ?? $pol['reminders']['default_loan_days']));
        if ($dueOn < $borrowedOn) throw ApiError::field('due_on', 'DEADLINE_BEFORE_BORROW');
        return [$borrowedOn, $dueOn];
    }

    private static function lockItems(array $needs): array
    {
        $items = DB::table('items')->whereIn('id', array_keys($needs))->whereNull('deleted_at')->lockForUpdate()->get();
        $byId = [];
        foreach ($items as $i) $byId[$i->id] = $i;
        foreach ($needs as $itemId => $qty) {
            $it = $byId[$itemId] ?? null;
            if (! $it) throw ApiError::field('item_id', 'ITEM_NOT_FOUND');
            if (in_array($it->category ?? '', ['books', 'book', 'መጻሕፍት'], true) || ! empty($it->library_category_id)) {
                throw ApiError::conflict('ITEM_IS_BOOK', 'Physical books must be borrowed through the Library Circulation system.');
            }
            if (($it->kind ?? 'physical') === 'digital') throw ApiError::conflict('ITEM_IS_DIGITAL', 'Digital items cannot be borrowed');
            if ($it->status !== 'active') throw ApiError::conflict('ITEM_UNAVAILABLE', 'Item is not available', [['field' => 'item_id', 'code' => 'ITEM_UNAVAILABLE', 'message' => (string) $itemId]]);
            if ($it->available_quantity < $qty) throw ApiError::conflict('INSUFFICIENT_QUANTITY', 'Not enough items available', [['field' => 'quantity', 'code' => 'INSUFFICIENT_QUANTITY', 'message' => "$itemId:{$it->available_quantity}"]]);
        }
        return $byId;
    }

    private static function storeSignature(?string $dataUrl): ?array
    {
        if (! $dataUrl) return null;
        return Storage::save('signature', Storage::FOLDERS['SIGNATURES'], Storage::decodeDataUrl($dataUrl));
    }

    private static function checkDirectRules(array $actx, array $userIds, array $lines, string $borrowedOn, string $dueOn): bool
    {
        $pol = Settings::directBorrowingPolicy();
        $items = DB::table('items')->whereIn('id', array_column($lines, 'item_id'))->whereNull('deleted_at')->get();
        $byId = [];
        foreach ($items as $i) $byId[$i->id] = $i;
        $days = Dates::calendarDaysBetween($borrowedOn, $dueOn);
        $itemRequiresApproval = false;
        foreach ($lines as $l) {
            $it = $byId[$l['item_id']] ?? null;
            if (! $it) throw ApiError::field('item_id', 'ITEM_NOT_FOUND');
            if (! $it->direct_borrowable && ! ($it->is_borrowable ?? false)) {
                throw ApiError::conflict('ITEM_NOT_DIRECT_BORROWABLE', 'This item cannot be borrowed directly', [['field' => 'item_id', 'code' => 'ITEM_NOT_DIRECT_BORROWABLE', 'message' => (string) $it->id]]);
            }
            $maxQty = $it->max_quantity ?? $pol['max_quantity'];
            if ($maxQty && $l['quantity'] > $maxQty) throw ApiError::validation([['field' => 'quantity', 'code' => 'ABOVE_MAX_QUANTITY', 'message' => "ABOVE_MAX_QUANTITY:$maxQty"]]);
            $maxDays = $it->max_days ?? $pol['max_days'];
            if ($maxDays && $days > $maxDays) throw ApiError::validation([['field' => 'due_on', 'code' => 'ABOVE_MAX_DAYS', 'message' => "ABOVE_MAX_DAYS:$maxDays"]]);
            if (! empty($it->requires_approval)) $itemRequiresApproval = true;
        }
        $groups = DB::table('users')->whereIn('id', $userIds)->distinct()->pluck('member_group')->all();
        $notAllowed = array_values(array_filter($groups, fn ($g) => ! in_array($g, $pol['member_groups'], true)));
        if ($notAllowed) throw ApiError::conflict('MEMBER_NOT_ELIGIBLE', 'These members cannot borrow directly', [['field' => 'user_id', 'code' => 'MEMBER_NOT_ELIGIBLE', 'message' => implode(',', $notAllowed)]]);
        return ($pol['approval_required'] || $itemRequiresApproval) && ! $actx['auth']->can('borrowing.approve');
    }

    private static function issue(array $actx, array $userIds, array $lines, string $borrowedOn, string $dueOn, ?string $notes, array $signatures = [], ?string $batchNotes = null, bool $directRules = true, string $txType = 'borrowing', ?int $departmentId = null, bool $forcePending = false): array
    {
        $savedSigs = [];
        try {
            foreach ($signatures as $uid => $dataUrl) {
                if ($dataUrl) $savedSigs[(int) $uid] = self::storeSignature($dataUrl);
            }
        } catch (\Throwable $e) {
            foreach ($savedSigs as $s) Storage::remove($s['path']);
            throw $e;
        }
        try {
            $result = DB::transaction(function () use ($actx, $userIds, $lines, $borrowedOn, $dueOn, $notes, $batchNotes, $savedSigs, $directRules, $txType, $departmentId, $forcePending) {
                $validUsers = MemberIds::membersAndAdmins(DB::table('users'))->whereIn('id', $userIds)->where('status', 'active')->whereNull('deleted_at')->pluck('id')->all();
                if (count($validUsers) !== count(array_unique($userIds))) throw ApiError::field('user_ids', 'USER_NOT_FOUND');
                $needs = [];
                foreach ($lines as $l) $needs[$l['item_id']] = ($needs[$l['item_id']] ?? 0) + $l['quantity'] * count($validUsers);
                $pending = $forcePending || ($directRules ? self::checkDirectRules($actx, $validUsers, $lines, $borrowedOn, $dueOn) : false);
                $items = self::lockItems($needs);

                // Validate individual assets if provided
                foreach ($lines as $l) {
                    if (! empty($l['asset_id'])) {
                        if (count($validUsers) > 1 || $l['quantity'] !== 1) throw ApiError::field('quantity', 'ASSET_QTY_MUST_BE_ONE');
                        $asset = DB::table('inventory_assets')->where('id', $l['asset_id'])->whereNull('deleted_at')->lockForUpdate()->first();
                        if (! $asset || (int) $asset->item_id !== (int) $l['item_id']) throw ApiError::field('asset_id', 'ASSET_NOT_FOUND');
                        if ($asset->status !== 'available') throw ApiError::conflict('ASSET_UNAVAILABLE', "Asset {$asset->asset_code} is {$asset->status}");
                    }
                }

                $batchId = null;
                if (count($validUsers) * count($lines) > 1) {
                    $batchId = DB::table('borrowing_batches')->insertGetId(['created_by' => $actx['auth']->id, 'record_count' => count($validUsers) * count($lines), 'notes' => $batchNotes]);
                }
                $now = now()->format('Y-m-d H:i:s');
                $created = [];
                foreach ($validUsers as $uid) {
                    foreach ($lines as $l) {
                        $it = $items[$l['item_id']];
                        $effectiveType = ($it->is_consumable ?? false) ? 'consumption' : $txType;
                        $isImmediateConsumable = ! $pending && $effectiveType === 'consumption';
                        $rowStatus = $pending ? 'pending_approval' : ($isImmediateConsumable ? 'returned' : 'active');

                        $insert = [
                            'user_id' => $uid,
                            'item_id' => $l['item_id'],
                            'batch_id' => $batchId,
                            'quantity' => $l['quantity'],
                            'borrowed_on' => $borrowedOn,
                            'due_on' => $dueOn,
                            'issue_condition' => ($l['issue_condition'] ?? null) ?: ($it->condition ?? null),
                            'notes' => $notes,
                            'issued_by' => $pending ? null : $actx['auth']->id,
                            'status' => $rowStatus,
                            'approved_by' => $pending ? null : $actx['auth']->id,
                            'approved_at' => $pending ? null : $now,
                        ];
                        if (Schema::hasColumn('borrowings', 'transaction_type')) $insert['transaction_type'] = $effectiveType;
                        if (Schema::hasColumn('borrowings', 'department_id')) $insert['department_id'] = $departmentId;
                        if (Schema::hasColumn('borrowings', 'asset_id')) $insert['asset_id'] = $l['asset_id'] ?? null;

                        $id = DB::table('borrowings')->insertGetId($insert);
                        if (isset($savedSigs[$uid])) {
                            $sig = $savedSigs[$uid];
                            DB::table('borrowing_signatures')->insert(['borrowing_id' => $id, 'user_id' => $uid, 'signature_path' => $sig['path'], 'sha256' => $sig['sha256'], 'signed_at' => $now, 'captured_by' => $actx['auth']->id]);
                        }
                        if (! $pending && ! empty($l['asset_id']) && Schema::hasTable('inventory_assets')) {
                            $assetStatus = $effectiveType === 'assignment' ? 'assigned' : 'borrowed';
                            DB::table('inventory_assets')->where('id', $l['asset_id'])->update(['status' => $assetStatus, 'custodian_user_id' => $uid, 'updated_at' => $now]);
                            Items::syncAssetParentQuantities((int) $l['item_id']);
                        }
                        Activity::track($uid, Activity::BORROW, 'borrowing', $id, inTrx: true);
                        $created[] = ['id' => $id, 'user_id' => $uid, 'item_id' => $l['item_id'], 'asset_id' => $l['asset_id'] ?? null, 'quantity' => $l['quantity'], 'type' => $effectiveType];
                    }
                }
                if (! $pending) {
                    foreach ($created as $c) {
                        if (! empty($c['asset_id'])) continue; // synced above
                        $it = DB::table('items')->where('id', $c['item_id'])->lockForUpdate()->first();
                        $patch = ['available_quantity' => max(0, $it->available_quantity - $c['quantity'])];
                        if ($c['type'] === 'consumption') {
                            $patch['quantity'] = max(0, $it->quantity - $c['quantity']);
                            if (Schema::hasColumn('items', 'consumed_quantity')) $patch['consumed_quantity'] = ($it->consumed_quantity ?? 0) + $c['quantity'];
                        } elseif (Schema::hasColumn('items', 'issued_quantity')) {
                            $patch['issued_quantity'] = ($it->issued_quantity ?? 0) + $c['quantity'];
                        }
                        DB::table('items')->where('id', $c['item_id'])->update($patch);
                        if (Schema::hasTable('stock_movements')) {
                            Items::recordMovement([
                                'item_id' => $c['item_id'],
                                'movement_type' => $c['type'] === 'consumption' ? 'consumption' : 'issue',
                                'quantity_delta' => -$c['quantity'],
                                'balance_after' => $patch['available_quantity'],
                                'user_id' => $c['user_id'],
                                'to_department_id' => $departmentId,
                                'reference_type' => 'borrowing',
                                'reference_id' => $c['id'],
                                'reason' => $notes ?: "Borrowing #{$c['id']} ({$c['type']})",
                                'performed_by' => $actx['auth']->id,
                            ]);
                        }
                    }
                }
                foreach ($created as $c) {
                    $name = $items[$c['item_id']]->name;
                    Notifications::createForUsers([$c['user_id']], [
                        'type' => 'borrowing',
                        'title' => T::t($pending ? 'borrowing.pending.title' : 'borrowing.created.title'),
                        'body' => $pending ? T::t('borrowing.pending.body', ['item' => $name]) : T::t('borrowing.created.body', ['item' => $name, 'quantity' => $c['quantity'], 'due' => $dueOn]),
                        'entityType' => 'borrowing',
                        'entityId' => $c['id'],
                        'email' => true,
                        'dedupeKey' => fn () => "borrow:{$c['id']}:created",
                    ]);
                }
                Audit::log($actx, $batchId ? Audit::BORROW_BULK : Audit::BORROW_CREATE, $batchId ? 'borrowing_batch' : 'borrowing', $batchId ?? ($created[0]['id'] ?? null), [
                    'records' => count($created), 'users' => count($validUsers), 'items' => $lines, 'due_on' => $dueOn, 'signed' => count($savedSigs), 'pending_approval' => $pending,
                ], inTrx: true);
                return ['batch_id' => $batchId, 'borrowings' => $created, 'pending_approval' => $pending];
            });
            Notifications::kick();
            return $result;
        } catch (\Throwable $e) {
            foreach ($savedSigs as $s) Storage::remove($s['path']);
            throw $e;
        }
    }

    public static function create(array $actx, array $input): array
    {
        [$borrowedOn, $dueOn] = self::resolveDates($input, self::policies());
        $res = self::issue(
            $actx,
            [$input['user_id']],
            [['item_id' => $input['item_id'], 'asset_id' => $input['asset_id'] ?? null, 'quantity' => $input['quantity'] ?? 1, 'issue_condition' => $input['issue_condition'] ?? null]],
            $borrowedOn,
            $dueOn,
            $input['notes'] ?? null,
            ! empty($input['signature']) ? [$input['user_id'] => $input['signature']] : [],
            null,
            true,
            $input['transaction_type'] ?? 'borrowing',
            $input['department_id'] ?? null,
        );
        return self::adminGet($res['borrowings'][0]['id']);
    }

    /** Member submits their own borrowing request (always starts as pending_approval). */
    public static function requestBorrowing(array $actx, array $input): array
    {
        [$borrowedOn, $dueOn] = self::resolveDates($input, self::policies());
        $uid = $actx['auth']->id;
        $res = self::issue(
            $actx,
            [$uid],
            [['item_id' => $input['item_id'], 'asset_id' => $input['asset_id'] ?? null, 'quantity' => $input['quantity'] ?? 1]],
            $borrowedOn,
            $dueOn,
            $input['notes'] ?? null,
            [],
            null,
            true,
            'borrowing',
            $input['department_id'] ?? null,
            true,
        );
        Audit::log($actx, Audit::BORROW_REQUEST, 'borrowing', $res['borrowings'][0]['id'], ['item_id' => $input['item_id'], 'quantity' => $input['quantity'] ?? 1]);
        return self::getForUser($uid, $res['borrowings'][0]['id']);
    }

    public static function issueForRequest(array $actx, int $userId, int $itemId, int $quantity, array $input): int
    {
        [$borrowedOn, $dueOn] = self::resolveDates($input, self::policies());
        $res = self::issue($actx, [$userId], [['item_id' => $itemId, 'quantity' => $quantity]], $borrowedOn, $dueOn, $input['notes'] ?? null, [$userId => $input['signature']], null, false);
        return (int) $res['borrowings'][0]['id'];
    }

    public static function bulkCreate(array $actx, array $input): array
    {
        [$borrowedOn, $dueOn] = self::resolveDates($input, self::policies());
        $userIds = Targeting::resolve($input['target'], false);
        if (! $userIds) throw ApiError::field('target', 'NO_RECIPIENTS');
        if (count($userIds) > 500) throw ApiError::field('target', 'TOO_MANY');
        return self::issue($actx, $userIds, $input['items'], $borrowedOn, $dueOn, $input['notes'] ?? null, $input['signatures'] ?? [], $input['batch_notes'] ?? null);
    }

    /** Approve pending borrowing AND reserve/allocate stock so two requests cannot double-allocate. */
    public static function approve(array $actx, int $id): array
    {
        DB::transaction(function () use ($actx, $id) {
            $b = DB::table('borrowings')->where('id', $id)->lockForUpdate()->first();
            if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
            if ($b->status !== 'pending_approval') throw ApiError::conflict('NOT_PENDING', 'This borrowing is not waiting for approval');
            self::lockItems([$b->item_id => $b->quantity]);
            $now = now()->format('Y-m-d H:i:s');
            $item = DB::table('items')->where('id', $b->item_id)->first();
            if (! empty($b->asset_id) && Schema::hasTable('inventory_assets')) {
                $asset = DB::table('inventory_assets')->where('id', $b->asset_id)->lockForUpdate()->first();
                if (! $asset || $asset->status !== 'available') throw ApiError::conflict('ASSET_UNAVAILABLE', 'Asset is no longer available');
                DB::table('inventory_assets')->where('id', $b->asset_id)->update(['status' => 'borrowed', 'custodian_user_id' => $b->user_id, 'updated_at' => $now]);
                Items::syncAssetParentQuantities((int) $b->item_id);
            } else {
                $newAvail = max(0, $item->available_quantity - $b->quantity);
                $patch = ['available_quantity' => $newAvail];
                if (Schema::hasColumn('items', 'issued_quantity')) $patch['issued_quantity'] = ($item->issued_quantity ?? 0) + $b->quantity;
                DB::table('items')->where('id', $b->item_id)->update($patch);
                if (Schema::hasTable('stock_movements')) {
                    Items::recordMovement([
                        'item_id' => $b->item_id,
                        'movement_type' => 'issue',
                        'quantity_delta' => -$b->quantity,
                        'balance_after' => $newAvail,
                        'user_id' => $b->user_id,
                        'reference_type' => 'borrowing',
                        'reference_id' => $id,
                        'reason' => "Borrowing #$id approved and allocated",
                        'performed_by' => $actx['auth']->id,
                        'approved_by' => $actx['auth']->id,
                    ]);
                }
            }
            $bPatch = ['status' => 'active', 'approved_by' => $actx['auth']->id, 'approved_at' => $now, 'issued_by' => $b->issued_by ?? $actx['auth']->id];
            if (Schema::hasColumn('borrowings', 'reserved_at')) $bPatch['reserved_at'] = $now;
            DB::table('borrowings')->where('id', $id)->update($bPatch);
            Notifications::createForUsers([$b->user_id], [
                'type' => 'borrowing',
                'title' => T::t('borrowing.created.title'),
                'body' => T::t('borrowing.created.body', ['item' => $item->name, 'quantity' => $b->quantity, 'due' => Dates::toDateOnly($b->due_on)]),
                'entityType' => 'borrowing',
                'entityId' => $id,
                'email' => true,
                'dedupeKey' => fn () => "borrow:$id:approved",
            ]);
            Audit::log($actx, Audit::BORROW_APPROVE, 'borrowing', $id, ['item_id' => $b->item_id, 'quantity' => $b->quantity], inTrx: true);
        });
        Notifications::kick();
        return self::adminGet($id);
    }

    public static function reject(array $actx, int $id, string $reason): array
    {
        DB::transaction(function () use ($actx, $id, $reason) {
            $b = DB::table('borrowings')->where('id', $id)->lockForUpdate()->first();
            if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
            if ($b->status !== 'pending_approval') throw ApiError::conflict('NOT_PENDING', 'This borrowing is not waiting for approval');
            DB::table('borrowings')->where('id', $id)->update(['status' => 'rejected', 'rejection_reason' => $reason, 'approved_by' => $actx['auth']->id, 'approved_at' => now()->format('Y-m-d H:i:s')]);
            $item = DB::table('items')->where('id', $b->item_id)->first(['name']);
            Notifications::createForUsers([$b->user_id], [
                'type' => 'borrowing',
                'title' => T::t('borrowing.rejected.title'),
                'body' => T::t('borrowing.rejected.body', ['item' => $item->name]),
                'entityType' => 'borrowing',
                'entityId' => $id,
                'email' => true,
                'dedupeKey' => fn () => "borrow:$id:rejected",
            ]);
            Audit::log($actx, Audit::BORROW_REJECT, 'borrowing', $id, ['reason' => $reason], inTrx: true);
        });
        Notifications::kick();
        return self::adminGet($id);
    }

    public static function confirmReceipt(array $actx, int $id): array
    {
        DB::transaction(function () use ($actx, $id) {
            $b = DB::table('borrowings')->where('id', $id)->lockForUpdate()->first();
            if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
            if ((int) $b->user_id !== $actx['auth']->id && ! $actx['auth']->can('borrowing.manage')) throw ApiError::forbidden();
            DB::table('borrowings')->where('id', $id)->update([
                'received_confirmed_at' => now()->format('Y-m-d H:i:s'),
                'received_confirmed_by' => $actx['auth']->id,
            ]);
            Audit::log($actx, Audit::BORROW_RECEIPT_CONFIRM, 'borrowing', $id, [], inTrx: true);
        });
        return self::adminGet($id);
    }

    public static function renew(array $actx, int $id, string $dueOn, ?string $reason): array
    {
        DB::transaction(function () use ($actx, $id, $dueOn, $reason) {
            $b = DB::table('borrowings as b')->join('items as i', 'i.id', '=', 'b.item_id')->where('b.id', $id)->lockForUpdate()->first(['b.*', 'i.renewable', 'i.max_days']);
            if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
            if (! in_array($b->status, self::OPEN, true)) throw ApiError::conflict('ALREADY_RETURNED', 'This borrowing is already closed');
            if (! $b->renewable) throw ApiError::conflict('NOT_RENEWABLE', 'This item cannot be renewed');
            $current = Dates::toDateOnly($b->due_on);
            if ($dueOn <= $current) throw ApiError::field('due_on', 'DUE_NOT_LATER');
            $maxDays = $b->max_days ?? Settings::directBorrowingPolicy()['max_days'];
            if ($maxDays && Dates::calendarDaysBetween($current, $dueOn) > $maxDays) throw ApiError::validation([['field' => 'due_on', 'code' => 'ABOVE_MAX_DAYS', 'message' => "ABOVE_MAX_DAYS:$maxDays"]]);
            DB::table('borrowings')->where('id', $id)->update(['due_on' => $dueOn, 'renewals' => $b->renewals + 1]);
            Audit::log($actx, Audit::BORROW_RENEW, 'borrowing', $id, ['from' => $current, 'to' => $dueOn, 'reason' => $reason], inTrx: true);
        });
        return self::adminGet($id);
    }

    public static function addSignature(array $actx, int $id, string $dataUrl): array
    {
        $b = DB::table('borrowings')->where('id', $id)->first(['id', 'user_id']);
        if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
        if (DB::table('borrowing_signatures')->where('borrowing_id', $id)->exists()) throw ApiError::conflict('SIGNATURE_EXISTS', 'This borrowing is already signed');
        $sig = self::storeSignature($dataUrl);
        try {
            DB::transaction(function () use ($actx, $id, $b, $sig) {
                DB::table('borrowing_signatures')->insert(['borrowing_id' => $id, 'user_id' => $b->user_id, 'signature_path' => $sig['path'], 'sha256' => $sig['sha256'], 'signed_at' => now()->format('Y-m-d H:i:s'), 'captured_by' => $actx['auth']->id]);
                Audit::log($actx, Audit::BORROW_SIGNATURE, 'borrowing', $id, ['sha256' => $sig['sha256']], inTrx: true);
            });
        } catch (\Throwable $e) {
            Storage::remove($sig['path']);
            throw $e;
        }
        return self::adminGet($id);
    }

    public static function signatureFile(AuthContext $auth, int $id): string
    {
        $s = DB::table('borrowing_signatures')->where('borrowing_id', $id)->first();
        if (! $s) throw ApiError::notFound();
        $allowed = (int) $s->user_id === $auth->id || ($auth->isAdmin && $auth->can('borrowing.manage'));
        if (! $allowed) throw ApiError::notFound();
        $abs = Storage::privatePath($s->signature_path);
        if (! is_file($abs)) throw ApiError::notFound();
        return $abs;
    }

    // ------------------------------------------------------------------ return inspection (P0 fix + full accounting)
    public static function returnItem(array $actx, int $id, array $input): array
    {
        $notify = 0;
        DB::transaction(function () use ($actx, $id, $input, &$notify) {
            $b = DB::table('borrowings')->where('id', $id)->lockForUpdate()->first();
            if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
            if (! in_array($b->status, self::OPEN, true)) throw ApiError::conflict('ALREADY_RETURNED', 'This borrowing is already closed');
            $returnedOn = ($input['returned_on'] ?? null) ?: Dates::todayLocal();
            if ($returnedOn < Dates::toDateOnly($b->borrowed_on)) throw ApiError::field('returned_on', 'RETURN_BEFORE_BORROW');

            $outstanding = self::outstandingOf($b);
            if ($outstanding < 1) throw ApiError::conflict('ALREADY_RETURNED', 'No outstanding quantity remaining');

            $condition = DB::table('return_conditions')->where(['label' => $input['return_condition'], 'is_active' => true])->first();
            if (! $condition) throw ApiError::field('return_condition', 'INVALID_CONDITION');

            // Support granular breakdown OR legacy single returned_quantity
            $hasBreakdown = isset($input['quantity_good']) || isset($input['quantity_damaged']) || isset($input['quantity_missing']) || isset($input['quantity_lost']);
            if ($hasBreakdown) {
                $qGood = (int) ($input['quantity_good'] ?? 0);
                $qDamaged = (int) ($input['quantity_damaged'] ?? 0);
                $qMissing = (int) ($input['quantity_missing'] ?? 0);
                $qLost = (int) ($input['quantity_lost'] ?? 0);
                $accounted = $qGood + $qDamaged + $qMissing + $qLost;
            } else {
                $qty = (int) ($input['returned_quantity'] ?? $outstanding);
                $accounted = $qty;
                if ($condition->marks_lost) {
                    $qGood = 0; $qDamaged = 0; $qMissing = 0; $qLost = $qty;
                } elseif (! $condition->restock) {
                    $qGood = 0; $qDamaged = $qty; $qMissing = 0; $qLost = 0;
                } else {
                    $qGood = $qty; $qDamaged = 0; $qMissing = 0; $qLost = 0;
                }
            }
            if ($accounted < 1 || $accounted > $outstanding) {
                throw ApiError::field('returned_quantity', 'INVALID_RETURN_QUANTITY');
            }

            $physicallyReturnedThisEvent = $qGood + $qDamaged;
            $newReturnedQty = (int) ($b->returned_quantity ?? 0) + $physicallyReturnedThisEvent;
            $newDamagedQty = (int) ($b->damaged_quantity ?? 0) + $qDamaged;
            $newMissingQty = (int) ($b->missing_quantity ?? 0) + $qMissing;
            $newLostQty = (int) ($b->lost_quantity ?? 0) + $qLost;
            $outstandingAfter = (int) $b->quantity - $newReturnedQty - $newMissingQty - $newLostQty;

            // Never mark entire borrowing 'lost' if any units were physically returned!
            if ($outstandingAfter > 0) {
                $status = 'partially_returned';
            } elseif ($newReturnedQty === 0 && ($newLostQty + $newMissingQty) > 0) {
                $status = 'lost';
            } else {
                $status = 'returned';
            }

            $due = Dates::toDateOnly($b->due_on);
            $isLate = $returnedOn > $due;
            $returnStatus = $outstandingAfter > 0
                ? 'partial'
                : (($newLostQty + $newMissingQty) > 0 ? 'closed_with_loss' : ($isLate ? 'late' : 'on_time'));

            $item = DB::table('items')->where('id', $b->item_id)->lockForUpdate()->first();
            $cat = $item?->category ? DB::table('item_categories')->where('key', $item->category)->first() : null;
            $effPolicy = Fines::resolvePolicy($item, $cat);

            // Insert return inspection record
            $returnId = null;
            if (Schema::hasTable('borrowing_returns')) {
                $returnId = DB::table('borrowing_returns')->insertGetId([
                    'borrowing_id' => $id,
                    'asset_id' => $b->asset_id ?? null,
                    'returned_on' => $returnedOn,
                    'quantity_good' => $qGood,
                    'quantity_damaged' => $qDamaged,
                    'quantity_missing' => $qMissing,
                    'quantity_lost' => $qLost,
                    'condition_label' => $condition->label,
                    'return_status' => $returnStatus,
                    'damage_description' => $input['damage_description'] ?? null,
                    'assessment_notes' => $input['return_notes'] ?? null,
                    'assessed_by' => $actx['auth']->id,
                    'received_by' => $actx['auth']->id,
                    'assessed_at' => now()->format('Y-m-d H:i:s'),
                    'created_at' => now()->format('Y-m-d H:i:s'),
                ]);
            }

            // Update item/asset stock accurately
            if (! empty($b->asset_id) && Schema::hasTable('inventory_assets')) {
                $assetStatus = $qLost > 0 || $qMissing > 0 ? 'lost' : ($qDamaged > 0 ? 'damaged' : 'available');
                DB::table('inventory_assets')->where('id', $b->asset_id)->update([
                    'status' => $assetStatus,
                    'custodian_user_id' => $assetStatus === 'available' ? null : $b->user_id,
                    'condition' => $condition->label,
                    'updated_at' => now()->format('Y-m-d H:i:s'),
                ]);
                Items::syncAssetParentQuantities((int) $b->item_id);
                if (Schema::hasTable('stock_movements')) {
                    Items::recordMovement([
                        'item_id' => $b->item_id,
                        'asset_id' => $b->asset_id,
                        'movement_type' => $assetStatus === 'available' ? 'return' : ($assetStatus === 'damaged' ? 'damage' : 'loss'),
                        'quantity_delta' => $assetStatus === 'available' ? 1 : 0,
                        'balance_after' => (int) DB::table('items')->where('id', $b->item_id)->value('available_quantity'),
                        'user_id' => $b->user_id,
                        'reference_type' => 'borrowing_return',
                        'reference_id' => $returnId ?? $id,
                        'reason' => "Asset return ({$condition->label})",
                        'performed_by' => $actx['auth']->id,
                    ]);
                }
            } elseif ($item) {
                $itemPatch = [];
                if (Schema::hasColumn('items', 'issued_quantity')) {
                    $itemPatch['issued_quantity'] = max(0, ($item->issued_quantity ?? 0) - $accounted);
                }
                if ($qGood > 0) {
                    $itemPatch['available_quantity'] = $item->available_quantity + $qGood;
                }
                if ($qDamaged > 0 && Schema::hasColumn('items', 'damaged_quantity')) {
                    $itemPatch['damaged_quantity'] = ($item->damaged_quantity ?? 0) + $qDamaged;
                }
                if (($qLost + $qMissing) > 0) {
                    if (Schema::hasColumn('items', 'lost_quantity')) {
                        $itemPatch['lost_quantity'] = ($item->lost_quantity ?? 0) + $qLost + $qMissing;
                    }
                    $itemPatch['quantity'] = max(0, $item->quantity - ($qLost + $qMissing));
                }
                if ($itemPatch) DB::table('items')->where('id', $b->item_id)->update($itemPatch);

                if (Schema::hasTable('stock_movements')) {
                    $curAvail = $itemPatch['available_quantity'] ?? $item->available_quantity;
                    if ($qGood > 0) {
                        Items::recordMovement(['item_id' => $b->item_id, 'movement_type' => 'return', 'quantity_delta' => $qGood, 'balance_after' => $curAvail, 'user_id' => $b->user_id, 'reference_type' => 'borrowing_return', 'reference_id' => $returnId ?? $id, 'reason' => "Returned in good condition ({$condition->label})", 'performed_by' => $actx['auth']->id]);
                    }
                    if ($qDamaged > 0) {
                        Items::recordMovement(['item_id' => $b->item_id, 'movement_type' => 'damage', 'quantity_delta' => 0, 'balance_after' => $curAvail, 'user_id' => $b->user_id, 'reference_type' => 'borrowing_return', 'reference_id' => $returnId ?? $id, 'reason' => "Returned damaged ({$condition->label}): " . ($input['damage_description'] ?? ''), 'performed_by' => $actx['auth']->id]);
                    }
                    if (($qLost + $qMissing) > 0) {
                        Items::recordMovement(['item_id' => $b->item_id, 'movement_type' => 'loss', 'quantity_delta' => -($qLost + $qMissing), 'balance_after' => $curAvail, 'user_id' => $b->user_id, 'reference_type' => 'borrowing_return', 'reference_id' => $returnId ?? $id, 'reason' => "Lost/missing on return ({$condition->label})", 'performed_by' => $actx['auth']->id]);
                    }
                }
            }

            // Fines: prorated overdue + explicit damage/missing/replacement assessments
            $txType = $b->transaction_type ?? 'borrowing';
            $requiresReturn = $txType !== 'consumption' && (! isset($item->requires_return) || $item->requires_return);
            $overdueAmt = $requiresReturn ? Fines::compute($due, $returnedOn, $effPolicy, $accounted) : 0;

            if (Schema::hasTable('fine_assessments')) {
                if (isset($input['fine_amount']) && $input['fine_amount'] !== null) {
                    if (! $actx['auth']->can('fines.manage') && ! $actx['auth']->can('fines.assess')) throw ApiError::forbidden();
                    if ((float) $input['fine_amount'] > 0) {
                        Fines::assess($actx, [
                            'borrowing_id' => $id,
                            'borrowing_return_id' => $returnId,
                            'user_id' => $b->user_id,
                            'item_id' => $b->item_id,
                            'asset_id' => $b->asset_id ?? null,
                            'fine_type' => 'overdue',
                            'amount' => $input['fine_amount'],
                            'currency' => $effPolicy['currency'] ?? 'ETB',
                            'reason' => $input['fine_override_reason'] ?? 'Overdue fine on return',
                        ], inTrx: true);
                    }
                } elseif ($overdueAmt > 0) {
                    Fines::assess($actx, [
                        'borrowing_id' => $id,
                        'borrowing_return_id' => $returnId,
                        'user_id' => $b->user_id,
                        'item_id' => $b->item_id,
                        'asset_id' => $b->asset_id ?? null,
                        'fine_type' => 'overdue',
                        'amount' => $overdueAmt,
                        'currency' => $effPolicy['currency'] ?? 'ETB',
                        'reason' => "Overdue return ($accounted unit(s), due $due, returned $returnedOn)",
                    ], inTrx: true);
                }

                foreach (['damage_charge' => 'damage', 'missing_parts_charge' => 'missing_parts', 'replacement_charge' => 'loss_replacement'] as $field => $fType) {
                    if (! empty($input[$field]) && (float) $input[$field] > 0) {
                        if (! $actx['auth']->can('fines.manage') && ! $actx['auth']->can('fines.assess')) throw ApiError::forbidden();
                        Fines::assess($actx, [
                            'borrowing_id' => $id,
                            'borrowing_return_id' => $returnId,
                            'user_id' => $b->user_id,
                            'item_id' => $b->item_id,
                            'asset_id' => $b->asset_id ?? null,
                            'fine_type' => $fType,
                            'amount' => $input[$field],
                            'currency' => $effPolicy['currency'] ?? 'ETB',
                            'reason' => $input['damage_description'] ?? $input['return_notes'] ?? "Assessed $fType charge",
                        ], inTrx: true);
                    }
                }
            }

            $patch = [
                'status' => $status,
                'returned_quantity' => $newReturnedQty,
                'returned_on' => $returnedOn,
                'return_condition' => $condition->label,
                'return_notes' => $input['return_notes'] ?? null,
                'returned_to' => $actx['auth']->id,
            ];
            if (Schema::hasColumn('borrowings', 'damaged_quantity')) $patch['damaged_quantity'] = $newDamagedQty;
            if (Schema::hasColumn('borrowings', 'missing_quantity')) $patch['missing_quantity'] = $newMissingQty;
            if (Schema::hasColumn('borrowings', 'lost_quantity')) $patch['lost_quantity'] = $newLostQty;

            DB::table('borrowings')->where('id', $id)->update($patch);
            if (Schema::hasTable('fine_assessments')) {
                Fines::syncBorrowingTotals($id);
            }

            Activity::track($b->user_id, Activity::RETURN, 'borrowing', $id, ['good' => $qGood, 'damaged' => $qDamaged, 'missing' => $qMissing, 'lost' => $qLost, 'condition' => $condition->label], inTrx: true);
            Audit::log($actx, Audit::BORROW_RETURN, 'borrowing', $id, ['good' => $qGood, 'damaged' => $qDamaged, 'missing' => $qMissing, 'lost' => $qLost, 'condition' => $condition->label, 'status' => $status], inTrx: true);
            $notify = Notifications::createForUsers([$b->user_id], [
                'type' => 'borrowing',
                'title' => T::t('borrowing.returned.title'),
                'body' => T::t('borrowing.returned.body', ['item' => $item->name]),
                'entityType' => 'borrowing',
                'entityId' => $id,
                'email' => true,
                'dedupeKey' => fn () => "borrow:$id:returned:$newReturnedQty:$newLostQty",
            ]);
        });
        if ($notify) Notifications::kick();
        return self::adminGet($id);
    }

    // ------------------------------------------------------------------ legacy fine endpoints (preserved + synced)
    public static function overrideFine(array $actx, int $id, float|int $amount, string $reason): array
    {
        DB::transaction(function () use ($actx, $id, $amount, $reason) {
            $b = DB::table('borrowings')->where('id', $id)->lockForUpdate()->first();
            if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
            DB::table('borrowings')->where('id', $id)->update(['fine_amount' => $amount, 'fine_overridden' => true, 'fine_override_reason' => $reason, 'fine_overridden_by' => $actx['auth']->id, 'fine_status' => $amount > 0 ? ($b->fine_status === 'none' ? 'pending' : $b->fine_status) : 'none']);
            Audit::log($actx, Audit::FINE_OVERRIDE, 'borrowing', $id, ['from' => Num::n($b->fine_amount), 'to' => $amount, 'reason' => $reason], inTrx: true);
        });
        return self::adminGet($id);
    }

    public static function clearFineOverride(array $actx, int $id): array
    {
        DB::transaction(function () use ($actx, $id) {
            $b = DB::table('borrowings')->where('id', $id)->lockForUpdate()->first();
            if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
            $pol = self::policies();
            $asOf = in_array($b->status, self::OPEN, true) ? Dates::todayLocal() : Dates::toDateOnly($b->returned_on);
            $amount = Fines::compute(Dates::toDateOnly($b->due_on), $asOf, $pol['fines'], max(1, self::outstandingOf($b)));
            DB::table('borrowings')->where('id', $id)->update(['fine_amount' => $amount, 'fine_overridden' => false, 'fine_override_reason' => null, 'fine_overridden_by' => null, 'fine_status' => $amount > 0 ? 'pending' : 'none']);
            Audit::log($actx, Audit::FINE_OVERRIDE, 'borrowing', $id, ['from' => Num::n($b->fine_amount), 'to' => $amount, 'cleared' => true], inTrx: true);
        });
        return self::adminGet($id);
    }

    public static function setFineStatus(array $actx, int $id, string $status): array
    {
        DB::transaction(function () use ($actx, $id, $status) {
            $b = DB::table('borrowings')->where('id', $id)->lockForUpdate()->first();
            if (! $b) throw ApiError::notFound('BORROWING_NOT_FOUND', 'Borrowing not found');
            DB::table('borrowings')->where('id', $id)->update(['fine_status' => $status]);
            Audit::log($actx, Audit::FINE_STATUS, 'borrowing', $id, ['from' => $b->fine_status, 'to' => $status, 'amount' => Num::n($b->fine_amount)], inTrx: true);
        });
        return self::adminGet($id);
    }

    public static function recalculateOpenFines(?string $today = null): array
    {
        $today ??= Dates::todayLocal();
        $rows = DB::table('borrowings as b')
            ->join('items as i', 'i.id', '=', 'b.item_id')
            ->whereIn('b.status', self::OPEN)
            ->where('b.fine_overridden', false)
            ->where('b.due_on', '<', $today)
            ->select('b.id', 'b.due_on', 'b.quantity', 'b.returned_quantity', 'b.fine_amount', 'b.fine_status', 'i.is_consumable', 'i.requires_return', 'i.fine_applicable', 'i.fine_amount_override', 'i.fine_period_override', 'i.grace_days_override')
            ->get();
        $changed = 0;
        foreach ($rows as $b) {
            $eff = Fines::resolvePolicy($b);
            $outQty = max(1, (int) $b->quantity - (int) ($b->returned_quantity ?? 0));
            $amount = Fines::compute(Dates::toDateOnly($b->due_on), $today, $eff, $outQty);
            if ((float) $amount !== (float) $b->fine_amount) {
                DB::table('borrowings')->where('id', $b->id)->update(['fine_amount' => $amount, 'fine_status' => $amount > 0 ? ($b->fine_status === 'none' ? 'pending' : $b->fine_status) : 'none']);
                $changed++;
            }
        }
        return ['checked' => $rows->count(), 'changed' => $changed];
    }

    public static function fineSummary(): object
    {
        if (Schema::hasTable('fine_assessments') && DB::table('fine_assessments')->exists()) {
            return (object) Fines::summary();
        }
        $out = [];
        foreach (DB::table('borrowings')->where('fine_amount', '>', 0)->groupBy('fine_status')->selectRaw('fine_status, SUM(fine_amount) as total, COUNT(*) as n')->get() as $r) {
            $out[$r->fine_status] = ['count' => (int) $r->n, 'total' => Num::n($r->total)];
        }
        return (object) $out;
    }

    // ------------------------------------------------------------------ return conditions
    public static function listConditions(bool $includeInactive = false): array
    {
        $q = DB::table('return_conditions')->orderBy('display_order');
        if (! $includeInactive) $q->where('is_active', true);
        return $q->get()->all();
    }

    public static function upsertCondition(array $actx, ?int $id, array $input): ?object
    {
        $row = array_intersect_key($input, array_flip(['label', 'marks_lost', 'restock', 'display_order', 'is_active']));
        $outId = $id;
        DB::transaction(function () use ($actx, $id, $row, &$outId) {
            if ($id) {
                if (! DB::table('return_conditions')->where('id', $id)->exists()) throw ApiError::notFound();
                if ($row) DB::table('return_conditions')->where('id', $id)->update($row);
            } else {
                $outId = DB::table('return_conditions')->insertGetId($row);
            }
            Audit::log($actx, Audit::RETURN_CONDITIONS, 'return_condition', $outId, (object) $row, inTrx: true);
        });
        return DB::table('return_conditions')->where('id', $outId)->first();
    }
}
