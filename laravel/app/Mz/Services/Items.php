<?php

namespace App\Mz\Services;

use App\Mz\Auth\Audit;
use App\Mz\Support\ApiError;
use App\Mz\Support\Dates;
use App\Mz\Support\Num;
use App\Mz\Support\Page;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * General Items & Physical Church Inventory (equipment, electronics, furniture, instruments,
 * office supplies, department resources). Physical books are managed separately in Library.php.
 */
final class Items
{
    private const FIELDS = [
        'name', 'kind', 'code', 'category', 'description', 'condition', 'status', 'location',
        'notes', 'domain', 'department_id', 'direct_borrowable', 'max_quantity', 'max_days',
        'renewable', 'tracking_mode', 'unit_id', 'storage_location_id', 'min_stock_level',
        'purchase_cost', 'replacement_cost', 'is_borrowable', 'is_issuable', 'is_consumable',
        'requires_return', 'requires_inspection', 'requires_approval', 'deposit_required',
        'deposit_amount', 'fine_applicable', 'fine_amount_override', 'fine_period_override',
        'grace_days_override',
    ];

    public const ASSET_STATUSES = ['available', 'reserved', 'borrowed', 'assigned', 'under_repair', 'damaged', 'lost', 'retired'];

    public static function serialize(object $i): array
    {
        $qty = (int) ($i->quantity ?? 0);
        $avail = (int) ($i->available_quantity ?? 0);
        $minStock = (int) ($i->min_stock_level ?? 0);
        return [
            'id' => (int) $i->id,
            'name' => $i->name,
            'kind' => $i->kind ?? 'physical',
            'tracking_mode' => $i->tracking_mode ?? 'quantity',
            'code' => $i->code,
            'category' => $i->category,
            'category_name' => $i->category_name ?? $i->category,
            'category_name_en' => $i->category_name_en ?? null,
            'domain' => $i->domain ?? 'mezmur',
            'description' => $i->description,
            'unit_id' => isset($i->unit_id) ? (int) $i->unit_id : null,
            'unit_name' => $i->unit_name ?? null,
            'unit_name_en' => $i->unit_name_en ?? null,
            'unit_abbr' => $i->unit_abbr ?? null,
            'storage_location_id' => isset($i->storage_location_id) ? (int) $i->storage_location_id : null,
            'location_name' => $i->location_name ?? null,
            'location_code' => $i->location_code ?? null,
            'location' => $i->location ?? ($i->location_name ?? null),
            'quantity' => $qty,
            'available_quantity' => $avail,
            'borrowed_quantity' => max(0, $qty - $avail),
            'opening_quantity' => (int) ($i->opening_quantity ?? $qty),
            'purchased_quantity' => (int) ($i->purchased_quantity ?? 0),
            'reserved_quantity' => (int) ($i->reserved_quantity ?? 0),
            'issued_quantity' => (int) ($i->issued_quantity ?? max(0, $qty - $avail)),
            'consumed_quantity' => (int) ($i->consumed_quantity ?? 0),
            'damaged_quantity' => (int) ($i->damaged_quantity ?? 0),
            'lost_quantity' => (int) ($i->lost_quantity ?? 0),
            'min_stock_level' => $minStock,
            'is_low_stock' => $minStock > 0 && $avail <= $minStock,
            'purchase_cost' => isset($i->purchase_cost) ? Num::n($i->purchase_cost) : null,
            'replacement_cost' => isset($i->replacement_cost) ? Num::n($i->replacement_cost) : null,
            'condition' => $i->condition,
            'status' => $i->status,
            'image_url' => Storage::url($i->image),
            'notes' => $i->notes,
            'department_id' => $i->department_id ?? null,
            'department_name' => $i->department_name ?? null,
            'department_name_en' => $i->department_name_en ?? null,
            'direct_borrowable' => (bool) ($i->direct_borrowable ?? false),
            'is_borrowable' => (bool) ($i->is_borrowable ?? true),
            'is_issuable' => (bool) ($i->is_issuable ?? true),
            'is_consumable' => (bool) ($i->is_consumable ?? false),
            'requires_return' => (bool) ($i->requires_return ?? true),
            'requires_inspection' => (bool) ($i->requires_inspection ?? false),
            'requires_approval' => (bool) ($i->requires_approval ?? false),
            'deposit_required' => (bool) ($i->deposit_required ?? false),
            'deposit_amount' => isset($i->deposit_amount) ? Num::n($i->deposit_amount) : null,
            'fine_applicable' => (bool) ($i->fine_applicable ?? true),
            'fine_amount_override' => isset($i->fine_amount_override) ? Num::n($i->fine_amount_override) : null,
            'fine_period_override' => $i->fine_period_override ?? null,
            'grace_days_override' => isset($i->grace_days_override) ? (int) $i->grace_days_override : null,
            'max_quantity' => $i->max_quantity ?? null,
            'max_days' => $i->max_days ?? null,
            'renewable' => (bool) ($i->renewable ?? false),
            'created_at' => $i->created_at,
            'updated_at' => $i->updated_at,
        ];
    }

    private static function withDepartment()
    {
        $qb = DB::table('items')
            ->leftJoin('departments as dep', 'dep.id', '=', 'items.department_id')
            ->leftJoin('item_categories as ic', 'ic.key', '=', 'items.category');
        $selects = [
            'items.*',
            'dep.name as department_name',
            'dep.name_en as department_name_en',
            'ic.name as category_name',
            'ic.name_en as category_name_en',
        ];
        if (Schema::hasTable('item_units')) {
            $qb->leftJoin('item_units as iu', 'iu.id', '=', 'items.unit_id');
            $selects[] = 'iu.name as unit_name';
            $selects[] = 'iu.name_en as unit_name_en';
            $selects[] = 'iu.abbreviation as unit_abbr';
        }
        if (Schema::hasTable('storage_locations')) {
            $qb->leftJoin('storage_locations as sl', 'sl.id', '=', 'items.storage_location_id');
            $selects[] = 'sl.name as location_name';
            $selects[] = 'sl.code as location_code';
        }
        return $qb->select($selects);
    }

    public static function list(array $f, array $page): array
    {
        $qb = self::withDepartment()->whereNull('items.deleted_at')->orderBy('items.name');
        $qb->where(function ($w) {
            $w->whereNull('items.category')->orWhereNotIn('items.category', ['books', 'book', 'መጻሕፍት']);
        });
        if (! empty($f['q'])) {
            $qb->where(fn ($w) => $w->where('items.name', 'like', "%{$f['q']}%")
                ->orWhere('items.code', 'like', "{$f['q']}%")
                ->orWhere('items.description', 'like', "%{$f['q']}%")
                ->orWhere('ic.name', 'like', "%{$f['q']}%")
                ->orWhere('ic.name_en', 'like', "%{$f['q']}%"));
        }
        if (! empty($f['category'])) $qb->where('items.category', $f['category']);
        if (! empty($f['domain'])) $qb->where('items.domain', $f['domain']);
        if (! empty($f['status'])) $qb->where('items.status', $f['status']);
        if (! empty($f['tracking_mode'])) $qb->where('items.tracking_mode', $f['tracking_mode']);
        if (! empty($f['low_stock'])) $qb->where('items.min_stock_level', '>', 0)->whereColumn('items.available_quantity', '<=', 'items.min_stock_level');
        if (! empty($f['available'])) $qb->where('items.available_quantity', '>', 0)->where('items.status', 'active');
        if (! empty($f['department_id'])) $qb->where('items.department_id', $f['department_id']);
        if (! empty($f['location_id'])) $qb->where('items.storage_location_id', (int) $f['location_id']);
        if (! empty($f['from'])) $qb->where('items.created_at', '>=', Dates::sql($f['from']));
        if (! empty($f['to'])) $qb->where('items.created_at', '<=', Dates::sql($f['to']));
        if (isset($f['stock_status']) && $f['stock_status'] === 'out_of_stock') $qb->where('items.available_quantity', '<=', 0);
        if (isset($f['direct'])) $qb->where('items.direct_borrowable', $f['direct']);
        if (! empty($f['kind'])) $qb->where('items.kind', $f['kind']);
        else $qb->where('items.kind', '<>', 'digital');
        $res = Page::paginate($qb, $page);
        return ['items' => array_map(fn ($i) => self::serialize($i), $res['items']), 'meta' => $res['meta']];
    }

    // ------------------------------------------------------------------ categories, units, locations
    public static function categories(bool $includeInactive = false): array
    {
        $q = DB::table('item_categories')->where('key', '<>', 'books')->orderBy('sort_order')->orderBy('name');
        if (! $includeInactive) $q->where('is_active', true);
        $out = $q->get()->map(fn ($c) => (array) $c + ['is_active' => (bool) $c->is_active, 'built_in' => (bool) $c->built_in])->all();
        $known = array_column($out, 'key');
        $known[] = 'books';
        foreach (DB::table('items')->whereNull('deleted_at')->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category') as $legacy) {
            if (! in_array($legacy, $known, true)) {
                $out[] = ['key' => $legacy, 'name' => $legacy, 'name_en' => null, 'code' => 'OT', 'is_active' => true, 'built_in' => false, 'legacy' => true];
            }
        }
        return $out;
    }

    public static function saveCategory(array $actx, ?string $key, array $in): array
    {
        $key ??= trim(preg_replace('/[^a-z0-9_]+/', '_', strtolower((string) ($in['key'] ?? $in['name_en'] ?? ''))), '_');
        if ($key === '' || $key === 'books') throw ApiError::field('key', 'INVALID_KEY');
        $exists = DB::table('item_categories')->where('key', $key)->exists();
        $allowed = ['name', 'name_en', 'code', 'sort_order', 'is_active', 'parent_key', 'default_tracking_mode', 'is_borrowable', 'is_issuable', 'is_consumable', 'requires_return', 'requires_inspection', 'requires_approval', 'fine_applicable', 'fine_amount', 'fine_period', 'grace_days', 'max_fine_amount', 'max_days', 'max_quantity'];
        $row = array_intersect_key($in, array_flip($allowed));
        if (isset($row['code'])) $row['code'] = strtoupper($row['code']);
        if ($exists) {
            if ($row) DB::table('item_categories')->where('key', $key)->update($row);
        } else {
            if (empty($row['name'])) throw ApiError::field('name', 'REQUIRED');
            DB::table('item_categories')->insert(['key' => $key, 'code' => $row['code'] ?? strtoupper(substr($key, 0, 3))] + $row);
        }
        Audit::log($actx, Audit::ITEM_UPDATE, 'item_category', null, ['key' => $key, 'changes' => $row]);
        return self::categories(true);
    }

    public static function deleteCategory(array $actx, string $key): array
    {
        if ($key === 'books') throw ApiError::conflict('PROTECTED_CATEGORY', 'Cannot delete built-in book category');
        $c = DB::table('item_categories')->where('key', $key)->first();
        if (! $c) throw ApiError::notFound('CATEGORY_NOT_FOUND', 'Category not found');
        if ($c->built_in || DB::table('items')->where('category', $key)->whereNull('deleted_at')->exists()) {
            DB::table('item_categories')->where('key', $key)->update(['is_active' => false]);
        } else {
            DB::table('item_categories')->where('key', $key)->delete();
        }
        Audit::log($actx, Audit::ITEM_UPDATE, 'item_category', null, ['key' => $key, 'removed' => true]);
        return self::categories(true);
    }

    public static function units(bool $includeInactive = false): array
    {
        if (! Schema::hasTable('item_units')) return [];
        $q = DB::table('item_units')->orderBy('sort_order')->orderBy('name');
        if (! $includeInactive) $q->where('is_active', true);
        return $q->get()->all();
    }

    public static function saveUnit(array $actx, ?int $id, array $in): array
    {
        $row = array_intersect_key($in, array_flip(['name', 'name_en', 'abbreviation', 'sort_order', 'is_active']));
        $now = now()->format('Y-m-d H:i:s');
        if ($id) {
            if (! DB::table('item_units')->where('id', $id)->exists()) throw ApiError::notFound('UNIT_NOT_FOUND', 'Unit not found');
            DB::table('item_units')->where('id', $id)->update($row + ['updated_at' => $now]);
        } else {
            DB::table('item_units')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
        }
        Audit::log($actx, Audit::ITEM_UPDATE, 'item_unit', $id, $row);
        return self::units(true);
    }

    public static function locations(bool $includeInactive = false): array
    {
        if (! Schema::hasTable('storage_locations')) return [];
        $q = DB::table('storage_locations as sl')->leftJoin('departments as d', 'd.id', '=', 'sl.department_id')
            ->select('sl.*', 'd.name as department_name')->orderBy('sl.name');
        if (! $includeInactive) $q->where('sl.is_active', true);
        return $q->get()->all();
    }

    public static function saveLocation(array $actx, ?int $id, array $in): array
    {
        $row = array_intersect_key($in, array_flip(['name', 'name_en', 'code', 'department_id', 'description', 'is_active']));
        if (isset($row['code'])) $row['code'] = strtoupper($row['code']);
        $now = now()->format('Y-m-d H:i:s');
        if ($id) {
            if (! DB::table('storage_locations')->where('id', $id)->exists()) throw ApiError::notFound('LOCATION_NOT_FOUND', 'Location not found');
            DB::table('storage_locations')->where('id', $id)->update($row + ['updated_at' => $now]);
        } else {
            DB::table('storage_locations')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
        }
        Audit::log($actx, Audit::ITEM_UPDATE, 'storage_location', $id, $row);
        return self::locations(true);
    }

    // ------------------------------------------------------------------ codes
    /**
     * Generate unique code: GI-<CAT>-<000001> for General Items, GA-<CAT>-<000001> for Assets.
     * Checks both items.code and inventory_assets.asset_code (including retired/deleted) so codes are never reused.
     */
    public static function nextCode(?int $departmentId, ?string $category, ?string $name = null, string $prefix = 'GI'): string
    {
        $catCode = 'GEN';
        if ($category) {
            $raw = DB::table('item_categories')->where('key', $category)->value('code')
                ?: preg_replace('/[^a-zA-Z0-9]/', '', $category);
            if ($raw) {
                $catCode = strtoupper(substr($raw, 0, 3));
            }
        }
        $prefix = strtoupper($prefix) === 'GA' ? 'GA' : 'GI';
        $base = "{$prefix}-{$catCode}-";
        $max = 0;

        foreach (DB::table('items')->where('code', 'like', $base . '%')->pluck('code') as $code) {
            if (preg_match('/^' . preg_quote($base, '/') . '(\d+)$/', strtoupper($code), $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        if (Schema::hasTable('inventory_assets')) {
            foreach (DB::table('inventory_assets')->where('asset_code', 'like', $base . '%')->pluck('asset_code') as $code) {
                if (preg_match('/^' . preg_quote($base, '/') . '(\d+)$/', strtoupper($code), $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }
        }
        return $base . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
    }

    private static function hasTransactions(int $itemId): bool
    {
        if (DB::table('borrowings')->where('item_id', $itemId)->exists()) return true;
        if (DB::table('property_requests')->where('item_id', $itemId)->exists()) return true;
        if (Schema::hasTable('inventory_assets') && DB::table('inventory_assets')->where('item_id', $itemId)->exists()) return true;
        if (Schema::hasTable('stock_movements') && DB::table('stock_movements')->where('item_id', $itemId)->where('movement_type', '!=', 'opening_balance')->exists()) return true;
        return false;
    }

    public static function get(int $id): array
    {
        $i = self::withDepartment()->where('items.id', $id)->whereNull('items.deleted_at')->first();
        if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
        return self::serialize($i);
    }

    private static function codeTaken(): ApiError
    {
        return ApiError::conflict('ITEM_CODE_TAKEN', 'Item code already exists', [['field' => 'code', 'code' => 'ITEM_CODE_TAKEN', 'message' => 'ITEM_CODE_TAKEN']]);
    }

    public static function create(array $actx, array $input): array
    {
        if (($input['kind'] ?? '') === 'digital' || in_array($input['category'] ?? '', ['books', 'book', 'መጻሕፍት'], true) || ! empty($input['library_category_id'])) {
            throw ApiError::badRequest('BOOKS_NOT_GENERIC_ITEM', 'Books are managed in the Library and Education Catalog, not generic items');
        }
        $id = \App\Mz\Db\Locks::waitFor('mz:item-code', fn () => DB::transaction(function () use ($actx, $input) {
            $mode = $input['tracking_mode'] ?? 'quantity';
            if (trim((string) ($input['code'] ?? '')) === '') {
                $input['code'] = self::nextCode($input['department_id'] ?? null, $input['category'] ?? null, $input['name'] ?? null, 'GI');
            }
            $input['code'] = strtoupper(trim($input['code']));
            if (DB::table('items')->where('code', $input['code'])->exists()) throw self::codeTaken();

            $qty = $mode === 'asset' ? 0 : (int) ($input['quantity'] ?? 0);
            $row = array_intersect_key($input, array_flip(self::FIELDS));
            $extra = [
                'tracking_mode' => $mode,
                'quantity' => $qty,
                'available_quantity' => $qty,
                'created_by' => $actx['auth']->id,
                'updated_by' => $actx['auth']->id,
            ];
            if (Schema::hasColumn('items', 'opening_quantity')) {
                $extra['opening_quantity'] = $qty;
            }
            $newId = DB::table('items')->insertGetId($row + $extra);
            if ($qty > 0 && Schema::hasTable('stock_movements')) {
                self::recordMovement([
                    'item_id' => $newId,
                    'movement_type' => 'opening_balance',
                    'quantity_delta' => $qty,
                    'balance_after' => $qty,
                    'to_location_id' => $input['storage_location_id'] ?? null,
                    'to_department_id' => $input['department_id'] ?? null,
                    'reason' => 'Initial opening balance at item registration',
                    'unit_cost' => $input['purchase_cost'] ?? null,
                    'performed_by' => $actx['auth']->id,
                ]);
            }
            Audit::log($actx, Audit::ITEM_CREATE, 'item', $newId, ['code' => $input['code'], 'tracking_mode' => $mode, 'quantity' => $qty], inTrx: true);
            return $newId;
        }));
        return self::get($id);
    }

    public static function update(array $actx, int $id, array $input): array
    {
        DB::transaction(function () use ($actx, $id, $input) {
            $i = DB::table('items')->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');

            $hasTx = self::hasTransactions($id);
            if (isset($input['tracking_mode']) && $input['tracking_mode'] !== ($i->tracking_mode ?? 'quantity') && $hasTx) {
                throw ApiError::conflict('TRACKING_MODE_LOCKED', 'Cannot change tracking mode after transactions or assets exist');
            }
            if (array_key_exists('code', $input) && trim((string) $input['code']) === '') unset($input['code']);
            if (! empty($input['code']) && strtoupper($input['code']) !== strtoupper($i->code)) {
                if ($hasTx) throw ApiError::conflict('CODE_IMMUTABLE', 'Item code cannot be changed after transactions exist');
                $input['code'] = strtoupper(trim($input['code']));
                if (DB::table('items')->where('code', $input['code'])->exists()) throw self::codeTaken();
            }
            if (isset($input['quantity']) && (int) $input['quantity'] !== (int) $i->quantity) {
                throw ApiError::conflict('DIRECT_QUANTITY_EDIT_FORBIDDEN', 'Direct quantity editing is disabled. Use stock receipt, adjustment, consumption, or transfer.');
            }
            $patch = array_intersect_key($input, array_flip(self::FIELDS));
            if ($patch) {
                DB::table('items')->where('id', $id)->update($patch + ['updated_by' => $actx['auth']->id]);
                $previous = [];
                foreach (array_keys($patch) as $k) $previous[$k] = $i->{$k} ?? null;
                Audit::log($actx, Audit::ITEM_UPDATE, 'item', $id, ['fields' => array_keys($patch), 'previous' => (object) $previous, 'next' => (object) $patch], inTrx: true);
            }
        });
        return self::get($id);
    }

    public static function remove(array $actx, int $id): void
    {
        DB::transaction(function () use ($actx, $id) {
            $i = DB::table('items')->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
            if (DB::table('borrowings')->where('item_id', $id)->whereIn('status', ['pending_approval', 'active', 'partially_returned'])->exists()) {
                throw ApiError::conflict('ITEM_HAS_ACTIVE_BORROWINGS', 'Item has active borrowings');
            }
            DB::table('items')->where('id', $id)->update(['deleted_at' => now()->format('Y-m-d H:i:s'), 'status' => 'retired']);
            Audit::log($actx, Audit::ITEM_DELETE, 'item', $id, ['code' => $i->code], inTrx: true);
        });
    }

    // ------------------------------------------------------------------ stock movement ledger & operations
    public static function recordMovement(array $data): int
    {
        $max = (int) DB::table('stock_movements')->max('id');
        $ref = 'SM-' . str_pad((string) ($max + 1), 6, '0', STR_PAD_LEFT);
        return DB::table('stock_movements')->insertGetId([
            'reference' => $ref,
            'item_id' => $data['item_id'],
            'asset_id' => $data['asset_id'] ?? null,
            'movement_type' => $data['movement_type'],
            'quantity_delta' => (int) $data['quantity_delta'],
            'balance_after' => (int) $data['balance_after'],
            'from_location_id' => $data['from_location_id'] ?? null,
            'to_location_id' => $data['to_location_id'] ?? null,
            'from_department_id' => $data['from_department_id'] ?? null,
            'to_department_id' => $data['to_department_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'reason' => $data['reason'],
            'notes' => $data['notes'] ?? null,
            'unit_cost' => $data['unit_cost'] ?? null,
            'performed_by' => $data['performed_by'] ?? null,
            'approved_by' => $data['approved_by'] ?? null,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public static function receiveStock(array $actx, int $itemId, array $in): array
    {
        $type = in_array($in['movement_type'] ?? 'purchase', ['opening_balance', 'purchase', 'donation', 'receipt'], true) ? ($in['movement_type'] ?? 'purchase') : 'receipt';
        $qty = (int) $in['quantity'];
        if ($qty < 1) throw ApiError::field('quantity', 'INVALID_QUANTITY');
        DB::transaction(function () use ($actx, $itemId, $in, $type, $qty) {
            $i = DB::table('items')->where('id', $itemId)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
            if (($i->tracking_mode ?? 'quantity') === 'asset') {
                throw ApiError::conflict('ASSET_ITEM_USE_REGISTER', 'Individually tracked items must register individual assets instead of bulk quantity receipts');
            }
            $newAvail = $i->available_quantity + $qty;
            $patch = ['quantity' => $i->quantity + $qty, 'available_quantity' => $newAvail, 'updated_by' => $actx['auth']->id];
            if ($type === 'purchase' && Schema::hasColumn('items', 'purchased_quantity')) {
                $patch['purchased_quantity'] = ($i->purchased_quantity ?? 0) + $qty;
            } elseif ($type === 'opening_balance' && Schema::hasColumn('items', 'opening_quantity')) {
                $patch['opening_quantity'] = ($i->opening_quantity ?? 0) + $qty;
            }
            if (isset($in['unit_cost'])) $patch['purchase_cost'] = $in['unit_cost'];
            DB::table('items')->where('id', $itemId)->update($patch);
            self::recordMovement([
                'item_id' => $itemId,
                'movement_type' => $type,
                'quantity_delta' => $qty,
                'balance_after' => $newAvail,
                'to_location_id' => $in['storage_location_id'] ?? $i->storage_location_id,
                'reason' => $in['reason'] ?? "Stock $type",
                'notes' => $in['notes'] ?? null,
                'unit_cost' => $in['unit_cost'] ?? null,
                'performed_by' => $actx['auth']->id,
            ]);
            Audit::log($actx, Audit::STOCK_MOVEMENT, 'item', $itemId, ['type' => $type, 'quantity' => $qty, 'reason' => $in['reason'] ?? null], inTrx: true);
        });
        return self::get($itemId);
    }

    public static function consumeStock(array $actx, int $itemId, array $in): array
    {
        $qty = (int) $in['quantity'];
        if ($qty < 1) throw ApiError::field('quantity', 'INVALID_QUANTITY');
        DB::transaction(function () use ($actx, $itemId, $in, $qty) {
            $i = DB::table('items')->where('id', $itemId)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
            if (($i->tracking_mode ?? 'quantity') === 'asset') throw ApiError::conflict('ASSET_CANNOT_CONSUME', 'Individually tracked assets cannot be consumed');
            if ($i->available_quantity < $qty) throw ApiError::conflict('INSUFFICIENT_QUANTITY', 'Not enough available stock');
            $newAvail = $i->available_quantity - $qty;
            $patch = ['quantity' => max(0, $i->quantity - $qty), 'available_quantity' => $newAvail, 'updated_by' => $actx['auth']->id];
            if (Schema::hasColumn('items', 'consumed_quantity')) $patch['consumed_quantity'] = ($i->consumed_quantity ?? 0) + $qty;
            DB::table('items')->where('id', $itemId)->update($patch);
            self::recordMovement([
                'item_id' => $itemId,
                'movement_type' => 'consumption',
                'quantity_delta' => -$qty,
                'balance_after' => $newAvail,
                'from_location_id' => $i->storage_location_id,
                'to_department_id' => $in['department_id'] ?? null,
                'user_id' => $in['user_id'] ?? null,
                'reason' => $in['reason'],
                'notes' => $in['notes'] ?? null,
                'performed_by' => $actx['auth']->id,
            ]);
            Audit::log($actx, Audit::STOCK_MOVEMENT, 'item', $itemId, ['type' => 'consumption', 'quantity' => $qty, 'reason' => $in['reason']], inTrx: true);
        });
        return self::get($itemId);
    }

    public static function adjustStock(array $actx, int $itemId, array $in): array
    {
        $delta = (int) $in['quantity_delta'];
        if ($delta === 0) throw ApiError::field('quantity_delta', 'ZERO_DELTA');
        $type = in_array($in['movement_type'] ?? 'adjustment', ['adjustment', 'write_off', 'damage', 'loss'], true) ? ($in['movement_type'] ?? 'adjustment') : 'adjustment';
        DB::transaction(function () use ($actx, $itemId, $in, $delta, $type) {
            $i = DB::table('items')->where('id', $itemId)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
            if (($i->tracking_mode ?? 'quantity') === 'asset') throw ApiError::conflict('ASSET_ITEM_USE_ASSET_STATUS', 'Update individual asset statuses instead');
            $newAvail = $i->available_quantity + $delta;
            $newQty = $i->quantity + $delta;
            if ($newAvail < 0 || $newQty < 0) throw ApiError::conflict('NEGATIVE_INVENTORY', 'Adjustment would result in negative inventory');
            $patch = ['quantity' => $newQty, 'available_quantity' => $newAvail, 'updated_by' => $actx['auth']->id];
            if ($type === 'damage' && $delta < 0) {
                $patch['damaged_quantity'] = ($i->damaged_quantity ?? 0) + abs($delta);
                $patch['quantity'] = $i->quantity; // damaged stock still exists physically
            } elseif ($type === 'loss' && $delta < 0) {
                $patch['lost_quantity'] = ($i->lost_quantity ?? 0) + abs($delta);
            }
            DB::table('items')->where('id', $itemId)->update($patch);
            self::recordMovement([
                'item_id' => $itemId,
                'movement_type' => $type,
                'quantity_delta' => $delta,
                'balance_after' => $newAvail,
                'reason' => $in['reason'],
                'notes' => $in['notes'] ?? null,
                'performed_by' => $actx['auth']->id,
                'approved_by' => $actx['auth']->id,
            ]);
            Audit::log($actx, Audit::STOCK_MOVEMENT, 'item', $itemId, ['type' => $type, 'delta' => $delta, 'reason' => $in['reason']], inTrx: true);
        });
        return self::get($itemId);
    }

    public static function transferStock(array $actx, int $itemId, array $in): array
    {
        DB::transaction(function () use ($actx, $itemId, $in) {
            $i = DB::table('items')->where('id', $itemId)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
            $qty = (int) ($in['quantity'] ?? $i->available_quantity);
            $fromLoc = $i->storage_location_id;
            $fromDept = $i->department_id;
            $toLoc = $in['to_location_id'] ?? $fromLoc;
            $toDept = $in['to_department_id'] ?? $fromDept;
            DB::table('items')->where('id', $itemId)->update([
                'storage_location_id' => $toLoc,
                'department_id' => $toDept,
                'updated_by' => $actx['auth']->id,
            ]);
            self::recordMovement([
                'item_id' => $itemId,
                'movement_type' => 'transfer_out',
                'quantity_delta' => 0,
                'balance_after' => $i->available_quantity,
                'from_location_id' => $fromLoc,
                'to_location_id' => $toLoc,
                'from_department_id' => $fromDept,
                'to_department_id' => $toDept,
                'reason' => $in['reason'],
                'notes' => "Transferred $qty unit(s)",
                'performed_by' => $actx['auth']->id,
            ]);
            Audit::log($actx, Audit::ASSET_TRANSFER, 'item', $itemId, ['to_location_id' => $toLoc, 'to_department_id' => $toDept, 'reason' => $in['reason']], inTrx: true);
        });
        return self::get($itemId);
    }

    public static function movements(array $f, array $page): array
    {
        if (! Schema::hasTable('stock_movements')) return ['items' => [], 'meta' => ['page' => 1, 'limit' => 20, 'total' => 0, 'pages' => 1]];
        $qb = DB::table('stock_movements as sm')
            ->join('items as i', 'i.id', '=', 'sm.item_id')
            ->leftJoin('inventory_assets as a', 'a.id', '=', 'sm.asset_id')
            ->leftJoin('users as u', 'u.id', '=', 'sm.performed_by')
            ->select('sm.*', 'i.name as item_name', 'i.code as item_code', 'a.asset_code', 'u.full_name as performed_by_name')
            ->orderByDesc('sm.id');
        if (! empty($f['item_id'])) $qb->where('sm.item_id', (int) $f['item_id']);
        if (! empty($f['asset_id'])) $qb->where('sm.asset_id', (int) $f['asset_id']);
        if (! empty($f['movement_type'])) $qb->where('sm.movement_type', $f['movement_type']);
        return Page::paginate($qb, $page);
    }

    // ------------------------------------------------------------------ individual assets
    public static function syncAssetParentQuantities(int $itemId): void
    {
        if (! Schema::hasTable('inventory_assets')) return;
        $rows = DB::table('inventory_assets')->where('item_id', $itemId)->whereNull('deleted_at')->where('status', '!=', 'retired')->get();
        $total = $rows->count();
        $avail = $rows->where('status', 'available')->count();
        $reserved = $rows->where('status', 'reserved')->count();
        $issued = $rows->whereIn('status', ['borrowed', 'assigned'])->count();
        $damaged = $rows->whereIn('status', ['damaged', 'under_repair'])->count();
        $lost = $rows->where('status', 'lost')->count();
        DB::table('items')->where('id', $itemId)->update([
            'quantity' => $total,
            'available_quantity' => $avail,
            'reserved_quantity' => $reserved,
            'issued_quantity' => $issued,
            'damaged_quantity' => $damaged,
            'lost_quantity' => $lost,
        ]);
    }

    public static function assets(array $f, array $page): array
    {
        if (! Schema::hasTable('inventory_assets')) return ['items' => [], 'meta' => ['page' => 1, 'limit' => 20, 'total' => 0, 'pages' => 1]];
        $qb = DB::table('inventory_assets as a')
            ->join('items as i', 'i.id', '=', 'a.item_id')
            ->leftJoin('storage_locations as sl', 'sl.id', '=', 'a.storage_location_id')
            ->leftJoin('departments as d', 'd.id', '=', 'a.department_id')
            ->leftJoin('users as cu', 'cu.id', '=', 'a.custodian_user_id')
            ->whereNull('a.deleted_at')
            ->select('a.*', 'i.name as item_name', 'i.code as item_code', 'i.category', 'sl.name as location_name', 'd.name as department_name', 'cu.full_name as custodian_name')
            ->orderByDesc('a.id');
        if (! empty($f['item_id'])) $qb->where('a.item_id', (int) $f['item_id']);
        if (! empty($f['status'])) $qb->where('a.status', $f['status']);
        if (! empty($f['department_id'])) $qb->where('a.department_id', (int) $f['department_id']);
        if (! empty($f['location_id'])) $qb->where('a.storage_location_id', (int) $f['location_id']);
        if (! empty($f['category'])) $qb->where('i.category', $f['category']);
        if (! empty($f['domain'])) $qb->where('i.domain', $f['domain']);
        if (! empty($f['tracking_mode'])) $qb->where('i.tracking_mode', $f['tracking_mode']);
        if (! empty($f['low_stock']) || (($f['stock_status'] ?? null) === 'low_stock')) {
            $qb->where('i.min_stock_level', '>', 0)->whereColumn('i.available_quantity', '<=', 'i.min_stock_level');
        }
        if (($f['stock_status'] ?? null) === 'out_of_stock') {
            $qb->where('i.available_quantity', '<=', 0);
        }
        if (! empty($f['from'])) $qb->where('a.created_at', '>=', Dates::sql($f['from']));
        if (! empty($f['to'])) $qb->where('a.created_at', '<=', Dates::sql($f['to']));
        if (! empty($f['q'])) {
            $q = $f['q'];
            $qb->where(fn ($w) => $w->where('a.asset_code', 'like', "%$q%")->orWhere('a.serial_number', 'like', "%$q%")->orWhere('i.name', 'like', "%$q%"));
        }
        return Page::paginate($qb, $page);
    }

    public static function getAsset(int $id): array
    {
        $a = DB::table('inventory_assets as a')
            ->join('items as i', 'i.id', '=', 'a.item_id')
            ->leftJoin('storage_locations as sl', 'sl.id', '=', 'a.storage_location_id')
            ->leftJoin('departments as d', 'd.id', '=', 'a.department_id')
            ->leftJoin('users as cu', 'cu.id', '=', 'a.custodian_user_id')
            ->where('a.id', $id)->whereNull('a.deleted_at')
            ->select('a.*', 'i.name as item_name', 'i.code as item_code', 'i.category', 'sl.name as location_name', 'd.name as department_name', 'cu.full_name as custodian_name')
            ->first();
        if (! $a) throw ApiError::notFound('ASSET_NOT_FOUND', 'Asset not found');
        $movements = DB::table('stock_movements')->where('asset_id', $id)->orderByDesc('id')->limit(100)->get()->all();
        $borrowings = DB::table('borrowings as b')->join('users as u', 'u.id', '=', 'b.user_id')->where('b.asset_id', $id)->orderByDesc('b.id')->limit(50)->get(['b.*', 'u.full_name as user_name'])->all();
        return (array) $a + ['movements' => $movements, 'borrowings' => $borrowings];
    }

    public static function createAsset(array $actx, array $in): array
    {
        $id = \App\Mz\Db\Locks::waitFor('mz:item-code', fn () => DB::transaction(function () use ($actx, $in) {
            $item = DB::table('items')->where('id', $in['item_id'])->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $item) throw ApiError::notFound('ITEM_NOT_FOUND', 'Parent item not found');
            if (($item->tracking_mode ?? 'quantity') !== 'asset') {
                throw ApiError::conflict('NOT_ASSET_TRACKED', 'Parent item is configured for quantity-based tracking');
            }
            $code = strtoupper(trim((string) ($in['asset_code'] ?? '')));
            if ($code === '') $code = self::nextCode($item->department_id, $item->category, $item->name, 'GA');
            if (DB::table('inventory_assets')->where('asset_code', $code)->exists() || DB::table('items')->where('code', $code)->exists()) {
                throw ApiError::conflict('ASSET_CODE_TAKEN', 'Asset code already exists');
            }
            if (! empty($in['serial_number']) && DB::table('inventory_assets')->where('serial_number', $in['serial_number'])->whereNull('deleted_at')->exists()) {
                throw ApiError::conflict('SERIAL_NUMBER_TAKEN', 'Serial number already registered');
            }
            $now = now()->format('Y-m-d H:i:s');
            $newId = DB::table('inventory_assets')->insertGetId([
                'item_id' => $item->id,
                'asset_code' => $code,
                'serial_number' => $in['serial_number'] ?? null,
                'condition' => $in['condition'] ?? $item->condition ?? 'Good',
                'acquisition_date' => $in['acquisition_date'] ?? Dates::todayLocal(),
                'purchase_cost' => $in['purchase_cost'] ?? $item->purchase_cost,
                'storage_location_id' => $in['storage_location_id'] ?? $item->storage_location_id,
                'department_id' => $in['department_id'] ?? $item->department_id,
                'custodian_user_id' => $in['custodian_user_id'] ?? null,
                'status' => ! empty($in['custodian_user_id']) ? 'assigned' : ($in['status'] ?? 'available'),
                'notes' => $in['notes'] ?? null,
                'created_by' => $actx['auth']->id,
                'updated_by' => $actx['auth']->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            self::syncAssetParentQuantities($item->id);
            self::recordMovement([
                'item_id' => $item->id,
                'asset_id' => $newId,
                'movement_type' => 'receipt',
                'quantity_delta' => 1,
                'balance_after' => (int) DB::table('items')->where('id', $item->id)->value('available_quantity'),
                'to_location_id' => $in['storage_location_id'] ?? $item->storage_location_id,
                'to_department_id' => $in['department_id'] ?? $item->department_id,
                'user_id' => $in['custodian_user_id'] ?? null,
                'reason' => 'Asset registered: ' . $code,
                'unit_cost' => $in['purchase_cost'] ?? $item->purchase_cost,
                'performed_by' => $actx['auth']->id,
            ]);
            Audit::log($actx, Audit::ASSET_CREATE, 'inventory_asset', $newId, ['code' => $code, 'item_id' => $item->id], inTrx: true);
            return $newId;
        }));
        return self::getAsset($id);
    }

    public static function updateAsset(array $actx, int $id, array $in): array
    {
        DB::transaction(function () use ($actx, $id, $in) {
            $a = DB::table('inventory_assets')->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $a) throw ApiError::notFound('ASSET_NOT_FOUND', 'Asset not found');
            $patch = array_intersect_key($in, array_flip(['serial_number', 'condition', 'acquisition_date', 'purchase_cost', 'storage_location_id', 'department_id', 'custodian_user_id', 'status', 'notes']));
            if (isset($patch['status']) && ! in_array($patch['status'], self::ASSET_STATUSES, true)) {
                throw ApiError::field('status', 'INVALID_STATUS');
            }
            $now = now()->format('Y-m-d H:i:s');
            DB::table('inventory_assets')->where('id', $id)->update($patch + ['updated_by' => $actx['auth']->id, 'updated_at' => $now]);
            self::syncAssetParentQuantities((int) $a->item_id);
            if (isset($patch['status']) && $patch['status'] !== $a->status) {
                $movType = match ($patch['status']) {
                    'under_repair' => 'repair',
                    'damaged' => 'damage',
                    'lost' => 'loss',
                    'retired' => 'write_off',
                    'assigned' => 'assignment',
                    default => 'adjustment',
                };
                self::recordMovement([
                    'item_id' => $a->item_id,
                    'asset_id' => $id,
                    'movement_type' => $movType,
                    'quantity_delta' => 0,
                    'balance_after' => (int) DB::table('items')->where('id', $a->item_id)->value('available_quantity'),
                    'from_location_id' => $a->storage_location_id,
                    'to_location_id' => $patch['storage_location_id'] ?? $a->storage_location_id,
                    'from_department_id' => $a->department_id,
                    'to_department_id' => $patch['department_id'] ?? $a->department_id,
                    'user_id' => $patch['custodian_user_id'] ?? $a->custodian_user_id,
                    'reason' => $in['reason'] ?? "Asset status changed {$a->status} -> {$patch['status']}",
                    'performed_by' => $actx['auth']->id,
                ]);
            }
            Audit::log($actx, Audit::ASSET_UPDATE, 'inventory_asset', $id, $patch, inTrx: true);
        });
        return self::getAsset($id);
    }

    public static function assignAsset(array $actx, int $id, array $in): array
    {
        DB::transaction(function () use ($actx, $id, $in) {
            $a = DB::table('inventory_assets')->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->first();
            if (! $a) throw ApiError::notFound('ASSET_NOT_FOUND', 'Asset not found');
            if (! in_array($a->status, ['available', 'assigned'], true)) {
                throw ApiError::conflict('ASSET_UNAVAILABLE', "Asset in status {$a->status} cannot be assigned");
            }
            $now = now()->format('Y-m-d H:i:s');
            DB::table('inventory_assets')->where('id', $id)->update([
                'custodian_user_id' => $in['user_id'] ?? null,
                'department_id' => $in['department_id'] ?? $a->department_id,
                'storage_location_id' => $in['storage_location_id'] ?? $a->storage_location_id,
                'status' => (! empty($in['user_id']) || ! empty($in['department_id'])) ? 'assigned' : 'available',
                'updated_by' => $actx['auth']->id,
                'updated_at' => $now,
            ]);
            self::syncAssetParentQuantities((int) $a->item_id);
            self::recordMovement([
                'item_id' => $a->item_id,
                'asset_id' => $id,
                'movement_type' => 'assignment',
                'quantity_delta' => 0,
                'balance_after' => (int) DB::table('items')->where('id', $a->item_id)->value('available_quantity'),
                'to_department_id' => $in['department_id'] ?? $a->department_id,
                'user_id' => $in['user_id'] ?? null,
                'reason' => $in['reason'] ?? 'Asset assignment updated',
                'performed_by' => $actx['auth']->id,
            ]);
            Audit::log($actx, Audit::ASSET_ASSIGN, 'inventory_asset', $id, $in, inTrx: true);
        });
        return self::getAsset($id);
    }

    /** Generate printable PDF barcode/QR label sheet for selected item/asset codes. */
    public static function labelsPdf(array $codes): string
    {
        $html = '<!doctype html><html><head><meta charset="utf-8"><style>
            body{font-family:DejaVu Sans,sans-serif;font-size:11px;margin:16px;}
            .grid{width:100%;}
            .card{display:inline-block;width:44%;border:1px solid #333;border-radius:6px;padding:10px;margin:6px;vertical-align:top;}
            .code{font-size:15px;font-weight:bold;letter-spacing:1px;margin:4px 0;}
            .name{font-size:11px;color:#333;}
            .meta{font-size:9px;color:#666;margin-top:4px;}
        </style></head><body><h3>General Items &amp; Assets Labels</h3><div class="grid">';
        foreach ($codes as $c) {
            $code = htmlspecialchars((string) ($c['code'] ?? ''), ENT_QUOTES, 'UTF-8');
            $name = htmlspecialchars((string) ($c['name'] ?? ''), ENT_QUOTES, 'UTF-8');
            $type = htmlspecialchars((string) ($c['type'] ?? 'ITEM'), ENT_QUOTES, 'UTF-8');
            $html .= "<div class=\"card\"><div class=\"meta\">$type</div><div class=\"code\">$code</div><div class=\"name\">$name</div><div class=\"meta\">MZ-INV:$code</div></div>";
        }
        $html .= '</div></body></html>';
        $opts = new Options();
        $opts->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($opts);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output();
    }

    public static function setFile(array $actx, int $id, UploadedFile $file): array
    {
        $i = DB::table('items')->where('id', $id)->whereNull('deleted_at')->first(['id', 'file_path']);
        if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
        $saved = Storage::save('book', Storage::FOLDERS['BOOKS'], $file);
        DB::table('items')->where('id', $id)->update(['file_path' => $saved['path'], 'file_mime' => $saved['mime'], 'file_size' => $saved['size'], 'kind' => 'digital', 'updated_by' => $actx['auth']->id]);
        Audit::log($actx, Audit::ITEM_UPDATE, 'item', $id, ['file' => 'replaced', 'size' => $saved['size']]);
        Storage::remove($i->file_path);
        return self::get($id);
    }

    public static function history(int $id, int $limit = 200): array
    {
        if (! DB::table('items')->where('id', $id)->exists()) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
        $out = [];
        $audits = DB::table('audit_logs as l')->leftJoin('users as a', 'a.id', '=', 'l.actor_id')->leftJoin('roles as r', 'r.id', '=', 'a.role_id')
            ->where(['l.entity_type' => 'item', 'l.entity_id' => $id])->where('l.is_hidden', false)
            ->orderByDesc('l.id')->limit($limit)->get(['l.action', 'l.metadata', 'l.created_at', Actor::hiddenName('a', 'r', 'actor_name')]);
        foreach ($audits as $a) {
            $out[] = ['at' => $a->created_at, 'kind' => 'item', 'action' => $a->action, 'by' => $a->actor_name, 'details' => is_string($a->metadata) ? json_decode($a->metadata, true) : $a->metadata];
        }
        if (Schema::hasTable('stock_movements')) {
            $moves = DB::table('stock_movements as sm')->leftJoin('users as u', 'u.id', '=', 'sm.performed_by')
                ->where('sm.item_id', $id)->orderByDesc('sm.id')->limit($limit)
                ->get(['sm.*', 'u.full_name as actor_name']);
            foreach ($moves as $m) {
                $out[] = ['at' => $m->created_at, 'kind' => 'stock_movement', 'action' => $m->movement_type, 'by' => $m->actor_name, 'details' => ['reference' => $m->reference, 'delta' => $m->quantity_delta, 'balance_after' => $m->balance_after, 'reason' => $m->reason]];
            }
        }
        $borrowings = DB::table('borrowings as b')->join('users as u', 'u.id', '=', 'b.user_id')->leftJoin('users as i', 'i.id', '=', 'b.issued_by')->leftJoin('users as t', 't.id', '=', 'b.returned_to')
            ->where('b.item_id', $id)->orderByDesc('b.id')->limit($limit)
            ->get(['b.id', 'b.quantity', 'b.status', 'b.borrowed_on', 'b.due_on', 'b.returned_on', 'b.returned_quantity', 'b.issue_condition', 'b.return_condition', 'b.fine_amount', 'b.created_at', 'b.updated_at', 'u.full_name as recipient', 'i.full_name as issued_by', 't.full_name as returned_to']);
        foreach ($borrowings as $b) {
            $out[] = ['at' => $b->created_at, 'kind' => 'borrowing', 'action' => 'issue', 'by' => $b->issued_by, 'details' => ['borrowing_id' => $b->id, 'recipient' => $b->recipient, 'quantity' => $b->quantity, 'condition' => $b->issue_condition, 'due_on' => Dates::toDateOnly($b->due_on), 'status' => $b->status]];
            if ($b->returned_on) {
                $out[] = ['at' => $b->updated_at, 'kind' => 'borrowing', 'action' => 'return', 'by' => $b->returned_to, 'details' => ['borrowing_id' => $b->id, 'recipient' => $b->recipient, 'quantity' => $b->returned_quantity, 'condition' => $b->return_condition, 'returned_on' => Dates::toDateOnly($b->returned_on), 'fine' => Num::n($b->fine_amount)]];
            }
        }
        $requests = DB::table('property_request_events as e')->join('property_requests as r', 'r.id', '=', 'e.request_id')->join('departments as d', 'd.id', '=', 'r.department_id')->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->where('r.item_id', $id)->whereIn('e.action', ['issue', 'return'])->orderByDesc('e.id')->limit($limit)
            ->get(['e.action', 'e.quantity', 'e.note', 'e.created_at', 'r.id as request_id', 'd.name as department', 'u.full_name as actor']);
        foreach ($requests as $e) {
            $out[] = ['at' => $e->created_at, 'kind' => 'property_request', 'action' => $e->action, 'by' => $e->actor, 'details' => ['request_id' => $e->request_id, 'department' => $e->department, 'quantity' => $e->quantity, 'note' => $e->note]];
        }
        usort($out, fn ($a, $b) => Dates::ms($b['at']) <=> Dates::ms($a['at']));
        return array_slice($out, 0, $limit);
    }

    public static function setImage(array $actx, int $id, UploadedFile $file): array
    {
        $i = DB::table('items')->where('id', $id)->whereNull('deleted_at')->first(['id', 'image']);
        if (! $i) throw ApiError::notFound('ITEM_NOT_FOUND', 'Item not found');
        $saved = Storage::save('image', Storage::FOLDERS['ITEM_IMAGES'], $file);
        DB::table('items')->where('id', $id)->update(['image' => $saved['path'], 'updated_by' => $actx['auth']->id]);
        Audit::log($actx, Audit::ITEM_UPDATE, 'item', $id, ['image' => 'replaced']);
        Storage::remove($i->image);
        return self::get($id);
    }
}
