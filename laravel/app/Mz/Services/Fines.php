<?php

namespace App\Mz\Services;

use App\Mz\Auth\Audit;
use App\Mz\Support\ApiError;
use App\Mz\Support\Dates;
use App\Mz\Support\Num;
use App\Mz\Support\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fine calculation, deadline states, assessments, manual payment accounting, and adjustments.
 * Separates fine_assessments, fine_payments, and fine_adjustments with full auditability.
 */
final class Fines
{
    public const TYPES = ['overdue', 'damage', 'missing_parts', 'loss_replacement', 'other'];
    public const STATUSES = ['pending_assessment', 'assessed', 'awaiting_approval', 'approved', 'partially_paid', 'paid', 'waived', 'disputed', 'reversed'];
    public const PAYMENT_METHODS = ['cash', 'bank_transfer', 'other'];

    public static function compute(string $dueOn, string $asOf, array $policy, int $quantity = 1): int|float
    {
        if ($quantity < 1 || empty($policy['enabled']) || ! (($policy['amount'] ?? 0) > 0)) return 0;
        $lateDays = Dates::calendarDaysBetween($dueOn, $asOf) - (int) ($policy['grace_days'] ?? 0);
        if ($lateDays <= 0) return 0;
        $units = ($policy['period'] ?? 'day') === 'week' ? (int) ceil($lateDays / 7) : $lateDays;
        $amount = $units * (float) $policy['amount'] * $quantity;
        if (isset($policy['max_amount']) && $policy['max_amount'] !== null) {
            $amount = min($amount, (float) $policy['max_amount'] * $quantity);
        }
        return Num::round2($amount);
    }

    /** Resolve effective overdue policy: item override -> category default -> global fines.policy. */
    public static function resolvePolicy(?object $item = null, ?object $category = null): array
    {
        $base = Settings::get('fines.policy') ?? ['enabled' => false, 'amount' => 0, 'period' => 'day', 'grace_days' => 0, 'max_amount' => null, 'currency' => 'ETB'];
        if ($item) {
            if (isset($item->is_consumable) && $item->is_consumable) return ['enabled' => false] + $base;
            if (isset($item->requires_return) && ! $item->requires_return) return ['enabled' => false] + $base;
            if (isset($item->fine_applicable) && ! $item->fine_applicable) return ['enabled' => false] + $base;
        }
        if ($category) {
            if (isset($category->fine_applicable) && ! $category->fine_applicable) return ['enabled' => false] + $base;
            if (isset($category->fine_amount) && $category->fine_amount !== null) $base['amount'] = (float) $category->fine_amount;
            if (! empty($category->fine_period)) $base['period'] = $category->fine_period;
            if (isset($category->grace_days) && $category->grace_days !== null) $base['grace_days'] = (int) $category->grace_days;
            if (isset($category->max_fine_amount) && $category->max_fine_amount !== null) $base['max_amount'] = (float) $category->max_fine_amount;
        }
        if ($item) {
            if (isset($item->fine_amount_override) && $item->fine_amount_override !== null) $base['amount'] = (float) $item->fine_amount_override;
            if (! empty($item->fine_period_override)) $base['period'] = $item->fine_period_override;
            if (isset($item->grace_days_override) && $item->grace_days_override !== null) $base['grace_days'] = (int) $item->grace_days_override;
        }
        return $base;
    }

    public static function deadlineState(string $dueOn, string $today, int $daysBefore = 3): array
    {
        $remaining = Dates::calendarDaysBetween($today, $dueOn);
        if ($remaining < 0) return ['state' => 'overdue', 'days_remaining' => 0, 'days_overdue' => -$remaining];
        if ($remaining === 0) return ['state' => 'due_today', 'days_remaining' => 0, 'days_overdue' => 0];
        if ($remaining <= $daysBefore) return ['state' => 'due_soon', 'days_remaining' => $remaining, 'days_overdue' => 0];
        return ['state' => 'ok', 'days_remaining' => $remaining, 'days_overdue' => 0];
    }

    public static function reminderStage(string $dueOn, string $today, array $rem = []): ?array
    {
        $daysBefore = (int) ($rem['days_before'] ?? 3);
        $repeat = (int) ($rem['overdue_repeat_days'] ?? 7);
        $remaining = Dates::calendarDaysBetween($today, $dueOn);
        if ($remaining > $daysBefore) return null;
        if ($remaining >= 0) return ['key' => "due:$remaining", 'kind' => 'due', 'days' => $remaining];
        $overdue = -$remaining;
        if ($overdue === 1 || ($overdue - 1) % $repeat === 0) return ['key' => "overdue:$overdue", 'kind' => 'overdue', 'days' => $overdue];
        return null;
    }

    private static function nextRef(string $table, string $prefix): string
    {
        $max = (int) DB::table($table)->max('id');
        return $prefix . '-' . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    public static function remainingBalance(object $a): float
    {
        return max(0.0, Num::round2((float) $a->adjusted_amount - (float) $a->waived_amount - (float) $a->paid_amount));
    }

    public static function serializeAssessment(object $a, bool $withDetails = false): array
    {
        $out = [
            'id' => (int) $a->id,
            'reference' => $a->reference,
            'borrowing_id' => $a->borrowing_id ? (int) $a->borrowing_id : null,
            'borrowing_return_id' => $a->borrowing_return_id ? (int) $a->borrowing_return_id : null,
            'property_request_id' => $a->property_request_id ? (int) $a->property_request_id : null,
            'user_id' => (int) $a->user_id,
            'user_name' => $a->user_name ?? null,
            'user_phone' => $a->user_phone ?? null,
            'item_id' => $a->item_id ? (int) $a->item_id : null,
            'item_name' => $a->item_name ?? null,
            'item_code' => $a->item_code ?? null,
            'asset_id' => $a->asset_id ? (int) $a->asset_id : null,
            'fine_type' => $a->fine_type,
            'original_amount' => Num::n($a->original_amount),
            'adjusted_amount' => Num::n($a->adjusted_amount),
            'waived_amount' => Num::n($a->waived_amount),
            'paid_amount' => Num::n($a->paid_amount),
            'remaining_balance' => self::remainingBalance($a),
            'currency' => $a->currency ?? 'ETB',
            'status' => $a->status,
            'reason' => $a->reason,
            'assessed_by' => $a->assessed_by ? (int) $a->assessed_by : null,
            'assessed_by_name' => $a->assessed_by_name ?? null,
            'assessed_at' => $a->assessed_at,
            'approved_by' => $a->approved_by ? (int) $a->approved_by : null,
            'approved_by_name' => $a->approved_by_name ?? null,
            'approved_at' => $a->approved_at,
            'dispute_reason' => $a->dispute_reason ?? null,
            'disputed_at' => $a->disputed_at ?? null,
            'created_at' => $a->created_at,
            'updated_at' => $a->updated_at,
        ];
        if ($withDetails) {
            $out['payments'] = DB::table('fine_payments as fp')
                ->leftJoin('users as u', 'u.id', '=', 'fp.recorded_by')
                ->where('fp.fine_assessment_id', $a->id)
                ->orderByDesc('fp.id')
                ->get(['fp.*', 'u.full_name as recorded_by_name'])
                ->all();
            $out['adjustments'] = DB::table('fine_adjustments as fa')
                ->leftJoin('users as u', 'u.id', '=', 'fa.actor_id')
                ->where('fa.fine_assessment_id', $a->id)
                ->orderByDesc('fa.id')
                ->get(['fa.*', 'u.full_name as actor_name'])
                ->all();
        }
        return $out;
    }

    private static function baseQuery()
    {
        return DB::table('fine_assessments as fa')
            ->join('users as u', 'u.id', '=', 'fa.user_id')
            ->leftJoin('items as i', 'i.id', '=', 'fa.item_id')
            ->leftJoin('users as ab', 'ab.id', '=', 'fa.assessed_by')
            ->leftJoin('users as ap', 'ap.id', '=', 'fa.approved_by')
            ->select(
                'fa.*',
                'u.full_name as user_name',
                'u.phone as user_phone',
                'i.name as item_name',
                'i.code as item_code',
                'ab.full_name as assessed_by_name',
                'ap.full_name as approved_by_name'
            );
    }

    public static function listAssessments(array $f, array $page): array
    {
        if (! Schema::hasTable('fine_assessments')) return ['items' => [], 'meta' => ['page' => 1, 'limit' => 20, 'total' => 0, 'pages' => 1]];
        $qb = self::baseQuery()->orderByDesc('fa.id');
        if (! empty($f['status'])) {
            if ($f['status'] === 'outstanding') {
                $qb->whereIn('fa.status', ['assessed', 'awaiting_approval', 'approved', 'partially_paid', 'disputed']);
            } else {
                $qb->where('fa.status', $f['status']);
            }
        }
        if (! empty($f['fine_type'])) $qb->where('fa.fine_type', $f['fine_type']);
        if (! empty($f['user_id'])) $qb->where('fa.user_id', (int) $f['user_id']);
        if (! empty($f['borrowing_id'])) $qb->where('fa.borrowing_id', (int) $f['borrowing_id']);
        if (! empty($f['item_id'])) $qb->where('b.item_id', (int) $f['item_id']);
        if (! empty($f['department_id'])) $qb->where('i.department_id', (int) $f['department_id']);
        if (! empty($f['from'])) $qb->where('fa.created_at', '>=', Dates::sql($f['from']));
        if (! empty($f['to'])) $qb->where('fa.created_at', '<=', Dates::sql($f['to']));
        if (! empty($f['q'])) {
            $q = $f['q'];
            $qb->where(fn ($w) => $w->where('fa.reference', 'like', "%$q%")->orWhere('u.full_name', 'like', "%$q%")->orWhere('i.name', 'like', "%$q%")->orWhere('i.code', 'like', "$q%"));
        }
        $res = Page::paginate($qb, $page);
        return ['items' => array_map(fn ($r) => self::serializeAssessment($r), $res['items']), 'meta' => $res['meta']];
    }

    public static function getAssessment(int $id): array
    {
        $a = self::baseQuery()->where('fa.id', $id)->first();
        if (! $a) throw ApiError::notFound('FINE_NOT_FOUND', 'Fine assessment not found');
        return self::serializeAssessment($a, true);
    }

    /** Assess a fine (prevents duplicate overdue fines on the same borrowing+return event). */
    public static function assess(array $actx, array $in, bool $inTrx = false): array
    {
        $run = function () use ($actx, $in) {
            $amount = Num::round2((float) $in['amount']);
            if ($amount < 0) throw ApiError::field('amount', 'NEGATIVE_AMOUNT');
            if (! in_array($in['fine_type'], self::TYPES, true)) throw ApiError::field('fine_type', 'INVALID_FINE_TYPE');

            if (! empty($in['borrowing_id']) && $in['fine_type'] === 'overdue' && ! empty($in['borrowing_return_id'])) {
                $dup = DB::table('fine_assessments')
                    ->where([
                        'borrowing_id' => $in['borrowing_id'],
                        'borrowing_return_id' => $in['borrowing_return_id'],
                        'fine_type' => 'overdue',
                    ])
                    ->where('status', '!=', 'reversed')
                    ->exists();
                if ($dup) throw ApiError::conflict('DUPLICATE_FINE_EVENT', 'An overdue fine has already been assessed for this return event');
            }

            $status = ! empty($in['require_approval']) ? 'awaiting_approval' : ($in['status'] ?? 'approved');
            $now = now()->format('Y-m-d H:i:s');
            $actorId = $actx['auth']->id ?? null;
            $ref = self::nextRef('fine_assessments', 'FA');

            $id = DB::table('fine_assessments')->insertGetId([
                'reference' => $ref,
                'borrowing_id' => $in['borrowing_id'] ?? null,
                'borrowing_return_id' => $in['borrowing_return_id'] ?? null,
                'property_request_id' => $in['property_request_id'] ?? null,
                'user_id' => $in['user_id'],
                'item_id' => $in['item_id'] ?? null,
                'asset_id' => $in['asset_id'] ?? null,
                'fine_type' => $in['fine_type'],
                'original_amount' => $amount,
                'adjusted_amount' => $amount,
                'waived_amount' => 0,
                'paid_amount' => 0,
                'currency' => $in['currency'] ?? 'ETB',
                'status' => $status,
                'reason' => $in['reason'] ?? null,
                'assessed_by' => $actorId,
                'assessed_at' => $now,
                'approved_by' => $status === 'approved' ? $actorId : null,
                'approved_at' => $status === 'approved' ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('fine_adjustments')->insert([
                'fine_assessment_id' => $id,
                'action' => 'assess',
                'previous_amount' => null,
                'new_amount' => $amount,
                'previous_status' => null,
                'new_status' => $status,
                'reason' => $in['reason'] ?? "Fine assessed ({$in['fine_type']})",
                'actor_id' => $actorId,
                'created_at' => $now,
            ]);

            if (! empty($in['borrowing_id'])) {
                self::syncBorrowingTotals((int) $in['borrowing_id']);
            }
            Audit::log($actx, Audit::FINE_ASSESS, 'fine_assessment', $id, ['ref' => $ref, 'type' => $in['fine_type'], 'amount' => $amount], inTrx: true);
            return $id;
        };

        $id = $inTrx ? $run() : DB::transaction($run);
        return self::getAssessment($id);
    }

    public static function approve(array $actx, int $id, ?string $note = null): array
    {
        DB::transaction(function () use ($actx, $id, $note) {
            $a = DB::table('fine_assessments')->where('id', $id)->lockForUpdate()->first();
            if (! $a) throw ApiError::notFound('FINE_NOT_FOUND', 'Fine assessment not found');
            if (! in_array($a->status, ['pending_assessment', 'assessed', 'awaiting_approval'], true)) {
                throw ApiError::conflict('INVALID_FINE_STATUS', "Cannot approve fine in status {$a->status}");
            }
            $now = now()->format('Y-m-d H:i:s');
            DB::table('fine_assessments')->where('id', $id)->update([
                'status' => 'approved',
                'approved_by' => $actx['auth']->id,
                'approved_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('fine_adjustments')->insert([
                'fine_assessment_id' => $id,
                'action' => 'approve',
                'previous_amount' => $a->adjusted_amount,
                'new_amount' => $a->adjusted_amount,
                'previous_status' => $a->status,
                'new_status' => 'approved',
                'reason' => $note ?: 'Fine approved',
                'actor_id' => $actx['auth']->id,
                'created_at' => $now,
            ]);
            Audit::log($actx, Audit::FINE_APPROVE, 'fine_assessment', $id, ['from' => $a->status, 'to' => 'approved'], inTrx: true);
        });
        return self::getAssessment($id);
    }

    public static function adjust(array $actx, int $id, float $newAmount, string $reason): array
    {
        DB::transaction(function () use ($actx, $id, $newAmount, $reason) {
            $a = DB::table('fine_assessments')->where('id', $id)->lockForUpdate()->first();
            if (! $a) throw ApiError::notFound('FINE_NOT_FOUND', 'Fine assessment not found');
            if (in_array($a->status, ['reversed', 'waived'], true)) throw ApiError::conflict('INVALID_FINE_STATUS', "Cannot adjust {$a->status} fine");
            $newAmount = Num::round2($newAmount);
            if ($newAmount < (float) $a->paid_amount) {
                throw ApiError::field('amount', 'BELOW_PAID_AMOUNT', 'Adjusted amount cannot be less than already paid amount');
            }
            $now = now()->format('Y-m-d H:i:s');
            $remaining = max(0.0, $newAmount - (float) $a->waived_amount - (float) $a->paid_amount);
            $newStatus = $remaining <= 0 && (float) $a->paid_amount > 0 ? 'paid' : ((float) $a->paid_amount > 0 ? 'partially_paid' : $a->status);
            DB::table('fine_assessments')->where('id', $id)->update([
                'adjusted_amount' => $newAmount,
                'status' => $newStatus,
                'updated_at' => $now,
            ]);
            DB::table('fine_adjustments')->insert([
                'fine_assessment_id' => $id,
                'action' => 'adjust',
                'previous_amount' => $a->adjusted_amount,
                'new_amount' => $newAmount,
                'previous_status' => $a->status,
                'new_status' => $newStatus,
                'reason' => $reason,
                'actor_id' => $actx['auth']->id,
                'created_at' => $now,
            ]);
            if ($a->borrowing_id) self::syncBorrowingTotals((int) $a->borrowing_id);
            Audit::log($actx, Audit::FINE_OVERRIDE, 'fine_assessment', $id, ['from' => Num::n($a->adjusted_amount), 'to' => $newAmount, 'reason' => $reason], inTrx: true);
        });
        return self::getAssessment($id);
    }

    public static function waive(array $actx, int $id, string $reason): array
    {
        DB::transaction(function () use ($actx, $id, $reason) {
            $a = DB::table('fine_assessments')->where('id', $id)->lockForUpdate()->first();
            if (! $a) throw ApiError::notFound('FINE_NOT_FOUND', 'Fine assessment not found');
            if (in_array($a->status, ['paid', 'waived', 'reversed'], true)) {
                throw ApiError::conflict('INVALID_FINE_STATUS', "Cannot waive fine in status {$a->status}");
            }
            $waiveAmt = max(0.0, Num::round2((float) $a->adjusted_amount - (float) $a->paid_amount));
            $now = now()->format('Y-m-d H:i:s');
            DB::table('fine_assessments')->where('id', $id)->update([
                'waived_amount' => $waiveAmt,
                'status' => 'waived',
                'updated_at' => $now,
            ]);
            DB::table('fine_adjustments')->insert([
                'fine_assessment_id' => $id,
                'action' => 'waive',
                'previous_amount' => $a->adjusted_amount,
                'new_amount' => 0,
                'previous_status' => $a->status,
                'new_status' => 'waived',
                'reason' => $reason,
                'actor_id' => $actx['auth']->id,
                'created_at' => $now,
            ]);
            if ($a->borrowing_id) self::syncBorrowingTotals((int) $a->borrowing_id);
            Audit::log($actx, Audit::FINE_WAIVE, 'fine_assessment', $id, ['waived' => $waiveAmt, 'reason' => $reason], inTrx: true);
        });
        return self::getAssessment($id);
    }

    public static function dispute(array $actx, int $id, string $reason): array
    {
        DB::transaction(function () use ($actx, $id, $reason) {
            $a = DB::table('fine_assessments')->where('id', $id)->lockForUpdate()->first();
            if (! $a) throw ApiError::notFound('FINE_NOT_FOUND', 'Fine assessment not found');
            if (in_array($a->status, ['paid', 'waived', 'reversed'], true)) {
                throw ApiError::conflict('INVALID_FINE_STATUS', "Cannot dispute fine in status {$a->status}");
            }
            $now = now()->format('Y-m-d H:i:s');
            DB::table('fine_assessments')->where('id', $id)->update([
                'status' => 'disputed',
                'dispute_reason' => $reason,
                'disputed_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('fine_adjustments')->insert([
                'fine_assessment_id' => $id,
                'action' => 'dispute',
                'previous_status' => $a->status,
                'new_status' => 'disputed',
                'reason' => $reason,
                'actor_id' => $actx['auth']->id,
                'created_at' => $now,
            ]);
            Audit::log($actx, Audit::FINE_DISPUTE, 'fine_assessment', $id, ['reason' => $reason], inTrx: true);
        });
        return self::getAssessment($id);
    }

    public static function reverse(array $actx, int $id, string $reason): array
    {
        DB::transaction(function () use ($actx, $id, $reason) {
            $a = DB::table('fine_assessments')->where('id', $id)->lockForUpdate()->first();
            if (! $a) throw ApiError::notFound('FINE_NOT_FOUND', 'Fine assessment not found');
            if ((float) $a->paid_amount > 0) throw ApiError::conflict('HAS_PAYMENTS', 'Reverse recorded payments before reversing the fine assessment');
            if ($a->status === 'reversed') throw ApiError::conflict('ALREADY_REVERSED', 'Fine assessment is already reversed');
            $now = now()->format('Y-m-d H:i:s');
            DB::table('fine_assessments')->where('id', $id)->update(['status' => 'reversed', 'updated_at' => $now]);
            DB::table('fine_adjustments')->insert([
                'fine_assessment_id' => $id,
                'action' => 'reverse',
                'previous_amount' => $a->adjusted_amount,
                'new_amount' => 0,
                'previous_status' => $a->status,
                'new_status' => 'reversed',
                'reason' => $reason,
                'actor_id' => $actx['auth']->id,
                'created_at' => $now,
            ]);
            if ($a->borrowing_id) self::syncBorrowingTotals((int) $a->borrowing_id);
            Audit::log($actx, Audit::FINE_REVERSE, 'fine_assessment', $id, ['reason' => $reason], inTrx: true);
        });
        return self::getAssessment($id);
    }

    public static function recordPayment(array $actx, int $assessmentId, array $in): array
    {
        DB::transaction(function () use ($actx, $assessmentId, $in) {
            $a = DB::table('fine_assessments')->where('id', $assessmentId)->lockForUpdate()->first();
            if (! $a) throw ApiError::notFound('FINE_NOT_FOUND', 'Fine assessment not found');
            if (in_array($a->status, ['waived', 'reversed', 'paid'], true)) {
                throw ApiError::conflict('INVALID_FINE_STATUS', "Cannot record payment for fine in status {$a->status}");
            }
            $amt = Num::round2((float) $in['amount']);
            if ($amt <= 0) throw ApiError::field('amount', 'INVALID_AMOUNT');
            $remaining = self::remainingBalance($a);
            if ($amt > $remaining) {
                throw ApiError::field('amount', 'OVERPAYMENT', "Payment ($amt) exceeds remaining balance ($remaining)");
            }
            $receiptRef = trim((string) ($in['receipt_reference'] ?? ''));
            if ($receiptRef !== '' && DB::table('fine_payments')->where(['fine_assessment_id' => $assessmentId, 'receipt_reference' => $receiptRef, 'is_reversed' => false])->exists()) {
                throw ApiError::conflict('DUPLICATE_RECEIPT', 'A payment with this receipt reference already exists for this fine');
            }
            $now = now()->format('Y-m-d H:i:s');
            $ref = self::nextRef('fine_payments', 'FP');
            $payId = DB::table('fine_payments')->insertGetId([
                'fine_assessment_id' => $assessmentId,
                'reference' => $ref,
                'amount' => $amt,
                'payment_method' => $in['payment_method'] ?? 'cash',
                'receipt_reference' => $receiptRef ?: null,
                'paid_on' => $in['paid_on'] ?? Dates::todayLocal(),
                'recorded_by' => $actx['auth']->id,
                'notes' => $in['notes'] ?? null,
                'is_reversed' => false,
                'created_at' => $now,
            ]);
            $newPaid = Num::round2((float) $a->paid_amount + $amt);
            $newRem = max(0.0, Num::round2((float) $a->adjusted_amount - (float) $a->waived_amount - $newPaid));
            $newStatus = $newRem <= 0 ? 'paid' : 'partially_paid';
            DB::table('fine_assessments')->where('id', $assessmentId)->update([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
                'updated_at' => $now,
            ]);
            if ($a->borrowing_id) self::syncBorrowingTotals((int) $a->borrowing_id);
            Audit::log($actx, Audit::FINE_PAYMENT, 'fine_payment', $payId, ['assessment_id' => $assessmentId, 'ref' => $ref, 'amount' => $amt, 'method' => $in['payment_method'] ?? 'cash'], inTrx: true);
        });
        return self::getAssessment($assessmentId);
    }

    public static function syncBorrowingTotals(int $borrowingId): void
    {
        if (! Schema::hasTable('fine_assessments')) return;
        $rows = DB::table('fine_assessments')->where('borrowing_id', $borrowingId)->where('status', '!=', 'reversed')->get();
        if ($rows->isEmpty()) return;
        $total = 0.0;
        $paid = 0.0;
        $waived = 0.0;
        foreach ($rows as $r) {
            $total += (float) $r->adjusted_amount;
            $paid += (float) $r->paid_amount;
            $waived += (float) $r->waived_amount;
        }
        $rem = max(0.0, Num::round2($total - $paid - $waived));
        $status = $total <= 0 ? 'none' : ($rem <= 0 ? ($paid > 0 ? 'paid' : 'waived') : 'pending');
        DB::table('borrowings')->where('id', $borrowingId)->update([
            'fine_amount' => Num::round2($total),
            'fine_status' => $status,
        ]);
    }

    public static function summary(): array
    {
        if (! Schema::hasTable('fine_assessments')) return ['by_status' => (object) [], 'by_type' => (object) [], 'outstanding_total' => 0, 'paid_total' => 0, 'waived_total' => 0];
        $byStatus = [];
        $outstandingTotal = 0.0;
        $paidTotal = 0.0;
        $waivedTotal = 0.0;
        foreach (DB::table('fine_assessments')->where('status', '!=', 'reversed')->get() as $r) {
            $s = $r->status;
            if (! isset($byStatus[$s])) $byStatus[$s] = ['count' => 0, 'total' => 0.0];
            $byStatus[$s]['count']++;
            $byStatus[$s]['total'] = Num::round2($byStatus[$s]['total'] + (float) $r->adjusted_amount);
            $paidTotal += (float) $r->paid_amount;
            $waivedTotal += (float) $r->waived_amount;
            $outstandingTotal += self::remainingBalance($r);
        }
        $byType = [];
        foreach (DB::table('fine_assessments')->where('status', '!=', 'reversed')->groupBy('fine_type')->selectRaw('fine_type, COUNT(*) as c, SUM(adjusted_amount) as total')->get() as $t) {
            $byType[$t->fine_type] = ['count' => (int) $t->c, 'total' => Num::n($t->total)];
        }
        return [
            'by_status' => (object) $byStatus,
            'by_type' => (object) $byType,
            'outstanding_total' => Num::round2($outstandingTotal),
            'paid_total' => Num::round2($paidTotal),
            'waived_total' => Num::round2($waivedTotal),
        ];
    }
}
