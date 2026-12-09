<?php

use App\Mz\Auth\Audit;
use App\Mz\Http\Ctx;
use App\Mz\Http\Middleware;
use App\Mz\Http\Upload;
use App\Mz\Services\Borrowings;
use App\Mz\Services\Fines;
use App\Mz\Services\Items;
use App\Mz\Services\Reports;
use App\Mz\Services\Settings;
use App\Mz\Support\BorrowSchemas;
use App\Mz\Support\Http;
use App\Mz\Support\Page;
use App\Mz\Support\V;
use App\Mz\Support\Z;
use Illuminate\Support\Facades\Route;

// General Items, Inventory Assets, Stock Movements, Borrowings, Return Inspection & Fines
Route::prefix('inventory')->middleware('mz')->group(function () {
    Route::get('dashboard', fn () => Http::ok(Reports::inventoryDashboard()))
        ->middleware('mz:any,items.view,items.manage,stock.view,borrowing.manage,fines.view,fines.manage,reports.view');
});

Route::prefix('items')->middleware('mz')->group(function () {
    $itemSchema = fn () => Z::object([
        'name' => V::text(1, 200),
        'kind' => Z::enum(['physical', 'digital'])->optional(),
        'tracking_mode' => Z::enum(['quantity', 'asset'])->optional(),
        'code' => Z::string()->trim()->max(60)->regex('#^([A-Za-z0-9_./-]+)?$#', 'INVALID_CODE')->optional(),
        'category' => V::optionalText(100),
        'domain' => Z::enum(['mezmur', 'timhirt'])->optional(),
        'description' => V::optionalText(1000),
        'quantity' => Z::number()->int()->min(0)->max(100000)->optional(),
        'unit_id' => V::id()->nullable()->optional(),
        'storage_location_id' => V::id()->nullable()->optional(),
        'min_stock_level' => Z::number()->int()->min(0)->max(100000)->optional(),
        'purchase_cost' => Z::number()->min(0)->max(100000000)->nullable()->optional(),
        'replacement_cost' => Z::number()->min(0)->max(100000000)->nullable()->optional(),
        'condition' => V::optionalText(100),
        'status' => Z::enum(['active', 'inactive', 'retired'])->optional(),
        'location' => V::optionalText(200),
        'notes' => V::optionalText(1000),
        'department_id' => V::id()->nullable()->optional(),
        'direct_borrowable' => Z::boolean()->optional(),
        'is_borrowable' => Z::boolean()->optional(),
        'is_issuable' => Z::boolean()->optional(),
        'is_consumable' => Z::boolean()->optional(),
        'requires_return' => Z::boolean()->optional(),
        'requires_inspection' => Z::boolean()->optional(),
        'requires_approval' => Z::boolean()->optional(),
        'deposit_required' => Z::boolean()->optional(),
        'deposit_amount' => Z::number()->min(0)->max(10000000)->nullable()->optional(),
        'fine_applicable' => Z::boolean()->optional(),
        'fine_amount_override' => Z::number()->min(0)->max(100000)->nullable()->optional(),
        'fine_period_override' => Z::enum(['day', 'week'])->nullable()->optional(),
        'grace_days_override' => Z::number()->int()->min(0)->max(365)->nullable()->optional(),
        'max_quantity' => Z::number()->int()->min(1)->max(100000)->nullable()->optional(),
        'max_days' => Z::number()->int()->min(1)->max(365)->nullable()->optional(),
        'renewable' => Z::boolean()->optional(),
    ]);

    $readItems = function () {
        $a = Ctx::auth();
        if (! ($a->can('items.manage') || $a->can('items.view') || $a->can('stock.view') || $a->can('property.request') || $a->can('property.review') || $a->can('borrowing.request'))) {
            Middleware::requireAll('borrowing.manage');
        }
    };

    Route::get('/', function () use ($readItems) {
        $readItems();
        $q = Ctx::q();
        $direct = ($q['direct'] ?? null) === 'true' ? true : (($q['direct'] ?? null) === 'false' ? false : null);
        $filter = [
            'q' => $q['q'] ?? null,
            'category' => $q['category'] ?? null,
            'status' => $q['status'] ?? null,
            'tracking_mode' => in_array($q['tracking_mode'] ?? null, ['quantity', 'asset'], true) ? $q['tracking_mode'] : null,
            'low_stock' => ($q['low_stock'] ?? null) === 'true',
            'available' => ($q['available'] ?? null) === 'true',
            'domain' => in_array($q['domain'] ?? null, ['mezmur', 'timhirt'], true) ? $q['domain'] : null,
            'department_id' => (int) ($q['department_id'] ?? 0) ?: null,
            'kind' => in_array($q['kind'] ?? null, ['physical', 'digital'], true) ? $q['kind'] : null,
        ];
        if ($direct !== null) $filter['direct'] = $direct;
        return Http::page(Items::list($filter, Page::params($q)));
    });

    // Categories, Units, Locations
    Route::get('categories', function () use ($readItems) {
        $readItems();
        return Http::ok(Items::categories((bool) (Ctx::q()['all'] ?? false) && (Ctx::auth()->can('items.manage') || Ctx::auth()->can('item_categories.manage'))));
    });
    $categorySchema = fn () => Z::object([
        'key' => Z::string()->trim()->max(40)->regex('/^[a-z0-9_]+$/', 'INVALID_KEY')->optional(),
        'name' => V::text(1, 100)->optional(),
        'name_en' => V::optionalText(100),
        'code' => Z::string()->trim()->min(1)->max(6)->regex('/^[A-Za-z0-9]+$/', 'INVALID_CODE')->optional(),
        'sort_order' => Z::number()->int()->min(0)->max(999)->optional(),
        'is_active' => Z::boolean()->optional(),
        'parent_key' => V::optionalText(40),
        'default_tracking_mode' => Z::enum(['quantity', 'asset'])->nullable()->optional(),
        'is_borrowable' => Z::boolean()->optional(),
        'is_issuable' => Z::boolean()->optional(),
        'is_consumable' => Z::boolean()->optional(),
        'requires_return' => Z::boolean()->optional(),
        'requires_inspection' => Z::boolean()->optional(),
        'requires_approval' => Z::boolean()->optional(),
        'fine_applicable' => Z::boolean()->optional(),
        'fine_amount' => Z::number()->min(0)->max(100000)->nullable()->optional(),
        'fine_period' => Z::enum(['day', 'week'])->nullable()->optional(),
        'grace_days' => Z::number()->int()->min(0)->max(365)->nullable()->optional(),
        'max_fine_amount' => Z::number()->min(0)->max(1000000)->nullable()->optional(),
        'max_days' => Z::number()->int()->min(1)->max(365)->nullable()->optional(),
        'max_quantity' => Z::number()->int()->min(1)->max(100000)->nullable()->optional(),
    ])->strict();
    Route::post('categories', fn () => Http::created(Items::saveCategory(Ctx::actx(), null, Ctx::body($categorySchema()))))->middleware('mz:any,items.manage,item_categories.manage');
    Route::patch('categories/{key}', fn (string $key) => Http::ok(Items::saveCategory(Ctx::actx(), $key, Ctx::body($categorySchema()))))->middleware('mz:any,items.manage,item_categories.manage');
    Route::delete('categories/{key}', fn (string $key) => Http::ok(Items::deleteCategory(Ctx::actx(), $key)))->middleware('mz:any,items.manage,item_categories.manage');

    Route::get('units', function () use ($readItems) {
        $readItems();
        return Http::ok(Items::units((bool) (Ctx::q()['all'] ?? false)));
    });
    Route::post('units', function () {
        $b = Ctx::body(Z::object(['name' => V::text(1, 80), 'name_en' => V::optionalText(80), 'abbreviation' => V::text(1, 20), 'sort_order' => Z::number()->int()->min(0)->optional(), 'is_active' => Z::boolean()->optional()]));
        return Http::created(Items::saveUnit(Ctx::actx(), null, $b));
    })->middleware('mz:any,items.manage,item_categories.manage');
    Route::patch('units/{id}', function () {
        $b = Ctx::body(Z::object(['name' => V::text(1, 80)->optional(), 'name_en' => V::optionalText(80), 'abbreviation' => V::text(1, 20)->optional(), 'sort_order' => Z::number()->int()->min(0)->optional(), 'is_active' => Z::boolean()->optional()]));
        return Http::ok(Items::saveUnit(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,items.manage,item_categories.manage');

    Route::get('locations', function () use ($readItems) {
        $readItems();
        return Http::ok(Items::locations((bool) (Ctx::q()['all'] ?? false)));
    });
    Route::post('locations', function () {
        $b = Ctx::body(Z::object(['name' => V::text(1, 120), 'name_en' => V::optionalText(120), 'code' => Z::string()->trim()->min(1)->max(20), 'department_id' => V::id()->nullable()->optional(), 'description' => V::optionalText(500), 'is_active' => Z::boolean()->optional()]));
        return Http::created(Items::saveLocation(Ctx::actx(), null, $b));
    })->middleware('mz:any,items.manage,item_categories.manage');
    Route::patch('locations/{id}', function () {
        $b = Ctx::body(Z::object(['name' => V::text(1, 120)->optional(), 'name_en' => V::optionalText(120), 'code' => Z::string()->trim()->min(1)->max(20)->optional(), 'department_id' => V::id()->nullable()->optional(), 'description' => V::optionalText(500), 'is_active' => Z::boolean()->optional()]));
        return Http::ok(Items::saveLocation(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,items.manage,item_categories.manage');

    Route::get('next-code', function () {
        $q = Ctx::q();
        return Http::ok(['code' => Items::nextCode((int) ($q['department_id'] ?? 0) ?: null, $q['category'] ?? null, $q['name'] ?? null, $q['prefix'] ?? 'GI')]);
    })->middleware('mz:any,items.manage,assets.manage');

    Route::get('movements', function () {
        $q = Ctx::q();
        return Http::page(Items::movements([
            'item_id' => $q['item_id'] ?? null,
            'asset_id' => $q['asset_id'] ?? null,
            'movement_type' => $q['movement_type'] ?? null,
        ], Page::params($q)));
    })->middleware('mz:any,items.manage,stock.view,reports.view');

    Route::post('labels', function () {
        $b = Ctx::body(Z::object(['codes' => Z::array(Z::object(['code' => V::text(1, 60), 'name' => V::text(1, 200), 'type' => V::optionalText(40)]))->min(1)->max(100)]));
        $pdf = Items::labelsPdf($b['codes']);
        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="inventory-labels.pdf"']);
    })->middleware('mz:any,items.manage,assets.manage');

    // Individual Assets Register
    Route::get('assets', function () {
        $q = Ctx::q();
        return Http::page(Items::assets(['item_id' => $q['item_id'] ?? null, 'status' => $q['status'] ?? null, 'department_id' => $q['department_id'] ?? null, 'q' => $q['q'] ?? null], Page::params($q)));
    })->middleware('mz:any,items.manage,assets.manage,items.view,borrowing.manage');
    Route::get('assets/{id}', fn () => Http::ok(Items::getAsset(Ctx::id())))->middleware('mz:any,items.manage,assets.manage,items.view,borrowing.manage');
    Route::post('assets', function () {
        $b = Ctx::body(Z::object([
            'item_id' => V::id(),
            'asset_code' => Z::string()->trim()->max(60)->optional(),
            'serial_number' => V::optionalText(120),
            'condition' => V::optionalText(100),
            'acquisition_date' => V::dateOnly()->optional(),
            'purchase_cost' => Z::number()->min(0)->max(100000000)->nullable()->optional(),
            'storage_location_id' => V::id()->nullable()->optional(),
            'department_id' => V::id()->nullable()->optional(),
            'custodian_user_id' => V::id()->nullable()->optional(),
            'status' => Z::enum(Items::ASSET_STATUSES)->optional(),
            'notes' => V::optionalText(1000),
        ]));
        return Http::created(Items::createAsset(Ctx::actx(), $b));
    })->middleware('mz:any,items.manage,assets.manage');
    Route::patch('assets/{id}', function () {
        $b = Ctx::body(Z::object([
            'serial_number' => V::optionalText(120),
            'condition' => V::optionalText(100),
            'acquisition_date' => V::dateOnly()->optional(),
            'purchase_cost' => Z::number()->min(0)->max(100000000)->nullable()->optional(),
            'storage_location_id' => V::id()->nullable()->optional(),
            'department_id' => V::id()->nullable()->optional(),
            'custodian_user_id' => V::id()->nullable()->optional(),
            'status' => Z::enum(Items::ASSET_STATUSES)->optional(),
            'reason' => V::optionalText(500),
            'notes' => V::optionalText(1000),
        ]));
        return Http::ok(Items::updateAsset(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,items.manage,assets.manage');
    Route::post('assets/{id}/assign', function () {
        $b = Ctx::body(Z::object([
            'user_id' => V::id()->nullable()->optional(),
            'department_id' => V::id()->nullable()->optional(),
            'storage_location_id' => V::id()->nullable()->optional(),
            'reason' => V::optionalText(500),
        ]));
        return Http::ok(Items::assignAsset(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,items.manage,assets.manage,borrowing.manage');

    // Stock Operations on Quantity Items
    Route::post('{id}/receive', function () {
        $b = Ctx::body(Z::object(['quantity' => Z::number()->int()->min(1)->max(100000), 'movement_type' => Z::enum(['opening_balance', 'purchase', 'donation', 'receipt'])->optional(), 'unit_cost' => Z::number()->min(0)->max(100000000)->nullable()->optional(), 'storage_location_id' => V::id()->nullable()->optional(), 'reason' => V::optionalText(500), 'notes' => V::optionalText(1000)]));
        return Http::ok(Items::receiveStock(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,items.manage,stock.receive');
    Route::post('{id}/consume', function () {
        $b = Ctx::body(Z::object(['quantity' => Z::number()->int()->min(1)->max(100000), 'department_id' => V::id()->nullable()->optional(), 'user_id' => V::id()->nullable()->optional(), 'reason' => V::text(3, 500), 'notes' => V::optionalText(1000)]));
        return Http::ok(Items::consumeStock(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,items.manage,borrowing.manage,stock.adjust');
    Route::post('{id}/adjust', function () {
        $b = Ctx::body(Z::object(['quantity_delta' => Z::number()->int()->min(-100000)->max(100000), 'movement_type' => Z::enum(['adjustment', 'write_off', 'damage', 'loss'])->optional(), 'reason' => V::text(3, 500), 'notes' => V::optionalText(1000)]));
        return Http::ok(Items::adjustStock(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,items.manage,stock.adjust,stock.record_loss');
    Route::post('{id}/transfer', function () {
        $b = Ctx::body(Z::object(['quantity' => Z::number()->int()->min(1)->max(100000)->optional(), 'to_location_id' => V::id()->nullable()->optional(), 'to_department_id' => V::id()->nullable()->optional(), 'reason' => V::text(3, 500)]));
        return Http::ok(Items::transferStock(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,items.manage,stock.transfer');

    Route::get('{id}/history', fn () => Http::ok(Items::history(Ctx::id())))->middleware('mz:any,items.manage,borrowing.manage,property.review,stock.view');
    Route::get('{id}', function () use ($readItems) {
        $readItems();
        return Http::ok(Items::get(Ctx::id()));
    });
    Route::post('/', fn () => Http::created(Items::create(Ctx::actx(), Ctx::body($itemSchema()))))->middleware('mz:all,items.manage');
    Route::patch('{id}', function () use ($itemSchema) {
        $id = Ctx::id();
        return Http::ok(Items::update(Ctx::actx(), $id, Ctx::body($itemSchema()->partial()->strict())));
    })->middleware('mz:all,items.manage');
    Route::delete('{id}', function () {
        Items::remove(Ctx::actx(), Ctx::id());
        return Http::ok(null);
    })->middleware('mz:all,items.manage');
    Route::post('{id}/file', function () {
        $id = Ctx::id();
        return Http::ok(Items::setFile(Ctx::actx(), $id, Upload::single('book')));
    })->middleware('mz:all,items.manage');
    Route::post('{id}/image', function () {
        $id = Ctx::id();
        return Http::ok(Items::setImage(Ctx::actx(), $id, Upload::single('image')));
    })->middleware('mz:all,items.manage');
});

Route::prefix('borrowings')->middleware('mz')->group(function () {
    $manage = 'mz:all,borrowing.manage';
    Route::get('me', function () {
        $q = Ctx::q();
        $status = in_array($q['status'] ?? null, ['open', 'returned', 'lost', 'overdue', 'pending_approval'], true) ? $q['status'] : null;
        $domain = in_array($q['domain'] ?? null, ['mezmur', 'timhirt'], true) ? $q['domain'] : null;
        return Http::page(Borrowings::listForUser(Ctx::auth()->id, ['status' => $status, 'domain' => $domain], Page::params($q)));
    });
    Route::get('me/{id}', fn () => Http::ok(Borrowings::getForUser(Ctx::auth()->id, Ctx::id())));
    Route::post('request', fn () => Http::created(Borrowings::requestBorrowing(Ctx::actx(), Ctx::body(BorrowSchemas::memberRequest()))));
    Route::post('{id}/confirm-receipt', fn () => Http::ok(Borrowings::confirmReceipt(Ctx::actx(), Ctx::id())));
    Route::get('{id}/signature', function () {
        $abs = Borrowings::signatureFile(Ctx::auth(), Ctx::id());
        return response()->file($abs, ['Cache-Control' => 'private, no-store']);
    });

    Route::get('/', function () {
        $q = Ctx::query(Z::object([
            'page' => Z::coerceNumber()->int()->positive()->optional(),
            'limit' => Z::coerceNumber()->int()->positive()->max(100)->optional(),
            'q' => Z::string()->trim()->max(100)->optional(),
            'status' => Z::enum(['open', 'overdue', 'pending', 'active', 'returned', 'partially_returned', 'lost', 'rejected'])->optional(),
            'transaction_type' => Z::enum(['borrowing', 'issuing', 'consumption', 'assignment'])->optional(),
            'user_id' => Z::coerceNumber()->int()->positive()->optional(),
            'item_id' => Z::coerceNumber()->int()->positive()->optional(),
            'batch_id' => Z::coerceNumber()->int()->positive()->optional(),
            'due_from' => V::dateOnly()->optional(),
            'due_to' => V::dateOnly()->optional(),
            'fine_status' => Z::enum(['none', 'pending', 'paid', 'waived'])->optional(),
            'domain' => Z::enum(['mezmur', 'timhirt'])->optional(),
            'department_id' => Z::coerceNumber()->int()->positive()->optional(),
            'category' => Z::string()->trim()->max(60)->optional(),
        ]));
        $page = Page::params(['page' => $q['page'] ?? null, 'limit' => $q['limit'] ?? null]);
        unset($q['page'], $q['limit']);
        return Http::page(Borrowings::adminList($q, $page));
    })->middleware($manage);
    Route::get('return-conditions', fn () => Http::ok(Borrowings::listConditions((Ctx::q()['all'] ?? null) === 'true' && Ctx::auth()->can('borrowing.manage'))));
    Route::post('return-conditions', function () {
        $b = Ctx::body(Z::object([
            'label' => V::text(1, 100),
            'marks_lost' => Z::boolean()->default(false),
            'restock' => Z::boolean()->default(true),
            'display_order' => Z::number()->int()->min(0)->default(0),
            'is_active' => Z::boolean()->default(true),
        ]));
        return Http::created(Borrowings::upsertCondition(Ctx::actx(), null, $b));
    })->middleware($manage);
    Route::patch('return-conditions/{id}', function () {
        $id = Ctx::id();
        $b = Ctx::body(Z::object([
            'label' => V::text(1, 100)->optional(),
            'marks_lost' => Z::boolean()->optional(),
            'restock' => Z::boolean()->optional(),
            'display_order' => Z::number()->int()->min(0)->optional(),
            'is_active' => Z::boolean()->optional(),
        ])->strict());
        return Http::ok(Borrowings::upsertCondition(Ctx::actx(), $id, $b));
    })->middleware($manage);

    Route::get('direct-policy', fn () => Http::ok(Settings::directBorrowingPolicy()))->middleware($manage);
    Route::put('direct-policy', function () {
        $b = Ctx::body(Settings::schema('borrowing.direct'));
        $before = Settings::directBorrowingPolicy();
        $saved = Settings::set('borrowing.direct', $b, Ctx::auth()->id);
        Audit::log(Ctx::actx(), Audit::SETTINGS_UPDATE, 'setting', null, ['key' => 'borrowing.direct', 'before' => $before, 'after' => $saved]);
        return Http::ok($saved);
    })->middleware('mz:all,borrowing.configure');
    Route::get('{id}', fn () => Http::ok(Borrowings::adminGet(Ctx::id())))->middleware($manage);
    Route::post('{id}/approve', fn () => Http::ok(Borrowings::approve(Ctx::actx(), Ctx::id())))->middleware('mz:all,borrowing.approve');
    Route::post('{id}/reject', function () {
        $id = Ctx::id();
        $b = Ctx::body(Z::object(['reason' => V::text(3, 500)]));
        return Http::ok(Borrowings::reject(Ctx::actx(), $id, $b['reason']));
    })->middleware('mz:all,borrowing.approve');
    Route::post('{id}/renew', function () {
        $id = Ctx::id();
        $b = Ctx::body(Z::object(['due_on' => V::dateOnly(), 'reason' => V::optionalText(500)])->strict());
        return Http::ok(Borrowings::renew(Ctx::actx(), $id, $b['due_on'], $b['reason'] ?? null));
    })->middleware($manage);
    Route::post('/', fn () => Http::created(Borrowings::create(Ctx::actx(), Ctx::body(BorrowSchemas::create()))))->middleware($manage);
    Route::post('bulk', function () {
        $b = Ctx::body(Z::object([
            'target' => V::bulkTarget(),
            'items' => Z::array(Z::object(['item_id' => V::id(), 'quantity' => Z::number()->int()->min(1)->max(1000), 'issue_condition' => V::optionalText(100)]))->min(1)->max(20),
            'borrowed_on' => V::dateOnly()->optional(),
            'due_on' => V::dateOnly()->optional(),
            'loan_days' => Z::number()->int()->min(0)->max(365)->optional(),
            'notes' => V::optionalText(500),
            'batch_notes' => V::optionalText(500),
            'signatures' => Z::record(BorrowSchemas::signature(), Z::string()->regex('/^\d+$/'))->optional(),
        ])
            ->refine(fn ($v) => ! (isset($v['due_on'], $v['borrowed_on'])) || $v['due_on'] >= $v['borrowed_on'], ['message' => 'DEADLINE_BEFORE_BORROW', 'path' => ['due_on']])
            ->refine(fn ($v) => count(array_unique(array_column($v['items'], 'item_id'))) === count($v['items']), ['message' => 'DUPLICATE_ITEM', 'path' => ['items']]));
        return Http::created(Borrowings::bulkCreate(Ctx::actx(), $b));
    })->middleware($manage);
    Route::post('{id}/signature', function () {
        $id = Ctx::id();
        $b = Ctx::body(Z::object(['signature' => BorrowSchemas::signature()]));
        return Http::ok(Borrowings::addSignature(Ctx::actx(), $id, $b['signature']));
    })->middleware($manage);
    Route::post('{id}/return', function () {
        $id = Ctx::id();
        return Http::ok(Borrowings::returnItem(Ctx::actx(), $id, Ctx::body(Z::object(BorrowSchemas::returnShape()))));
    })->middleware('mz:any,borrowing.manage,borrowing.return');

    $fines = 'mz:all,fines.manage';
    Route::put('{id}/fine', function () {
        $id = Ctx::id();
        $b = Ctx::body(Z::object(['amount' => Z::number()->min(0, 'NEGATIVE_AMOUNT')->max(1000000), 'reason' => V::text(3, 500)]));
        return Http::ok(Borrowings::overrideFine(Ctx::actx(), $id, $b['amount'], $b['reason']));
    })->middleware($fines);
    Route::delete('{id}/fine', fn () => Http::ok(Borrowings::clearFineOverride(Ctx::actx(), Ctx::id())))->middleware($fines);
    Route::post('{id}/fine/status', function () {
        $id = Ctx::id();
        $b = Ctx::body(Z::object(['status' => Z::enum(['pending', 'paid', 'waived'])]));
        return Http::ok(Borrowings::setFineStatus(Ctx::actx(), $id, $b['status']));
    })->middleware($fines);
});

Route::prefix('fines')->middleware('mz')->group(function () {
    Route::get('policy', fn () => Http::ok(Settings::get('fines.policy')));
    Route::put('policy', function () {
        $b = Ctx::body(Settings::schema('fines.policy'));
        $before = Settings::get('fines.policy');
        $after = Settings::set('fines.policy', $b, Ctx::auth()->id);
        Audit::log(Ctx::actx(), Audit::FINE_POLICY, 'setting', null, ['before' => $before, 'after' => $after]);
        return Http::ok($after);
    })->middleware('mz:all,fines.manage');
    Route::get('summary', fn () => Http::ok(Borrowings::fineSummary()))->middleware('mz:any,fines.manage,fines.view');

    // Fine Assessments, Payments & Adjustments
    Route::get('assessments', function () {
        $q = Ctx::q();
        return Http::page(Fines::listAssessments([
            'status' => $q['status'] ?? null,
            'fine_type' => $q['fine_type'] ?? null,
            'user_id' => $q['user_id'] ?? null,
            'borrowing_id' => $q['borrowing_id'] ?? null,
            'q' => $q['q'] ?? null,
        ], Page::params($q)));
    })->middleware('mz:any,fines.manage,fines.view');
    Route::get('assessments/{id}', fn () => Http::ok(Fines::getAssessment(Ctx::id())))->middleware('mz:any,fines.manage,fines.view');
    Route::post('assessments', function () {
        $b = Ctx::body(Z::object([
            'user_id' => V::id(),
            'borrowing_id' => V::id()->nullable()->optional(),
            'item_id' => V::id()->nullable()->optional(),
            'asset_id' => V::id()->nullable()->optional(),
            'fine_type' => Z::enum(Fines::TYPES),
            'amount' => Z::number()->min(0)->max(1000000),
            'reason' => V::text(3, 500),
            'require_approval' => Z::boolean()->optional(),
        ]));
        return Http::created(Fines::assess(Ctx::actx(), $b));
    })->middleware('mz:any,fines.manage,fines.assess');
    Route::post('assessments/{id}/approve', function () {
        $b = Ctx::body(Z::object(['note' => V::optionalText(500)]));
        return Http::ok(Fines::approve(Ctx::actx(), Ctx::id(), $b['note'] ?? null));
    })->middleware('mz:any,fines.manage,fines.approve');
    Route::post('assessments/{id}/adjust', function () {
        $b = Ctx::body(Z::object(['amount' => Z::number()->min(0)->max(1000000), 'reason' => V::text(3, 500)]));
        return Http::ok(Fines::adjust(Ctx::actx(), Ctx::id(), $b['amount'], $b['reason']));
    })->middleware('mz:any,fines.manage,fines.waive');
    Route::post('assessments/{id}/waive', function () {
        $b = Ctx::body(Z::object(['reason' => V::text(3, 500)]));
        return Http::ok(Fines::waive(Ctx::actx(), Ctx::id(), $b['reason']));
    })->middleware('mz:any,fines.manage,fines.waive');
    Route::post('assessments/{id}/dispute', function () {
        $b = Ctx::body(Z::object(['reason' => V::text(3, 500)]));
        return Http::ok(Fines::dispute(Ctx::actx(), Ctx::id(), $b['reason']));
    })->middleware('mz:any,fines.manage,fines.view');
    Route::post('assessments/{id}/reverse', function () {
        $b = Ctx::body(Z::object(['reason' => V::text(3, 500)]));
        return Http::ok(Fines::reverse(Ctx::actx(), Ctx::id(), $b['reason']));
    })->middleware('mz:any,fines.manage,fines.waive');
    Route::post('assessments/{id}/payments', function () {
        $b = Ctx::body(Z::object([
            'amount' => Z::number()->min(0.01)->max(1000000),
            'payment_method' => Z::enum(Fines::PAYMENT_METHODS)->default('cash'),
            'receipt_reference' => V::optionalText(100),
            'paid_on' => V::dateOnly()->optional(),
            'notes' => V::optionalText(500),
        ]));
        return Http::created(Fines::recordPayment(Ctx::actx(), Ctx::id(), $b));
    })->middleware('mz:any,fines.manage,fines.record_payment');
});
