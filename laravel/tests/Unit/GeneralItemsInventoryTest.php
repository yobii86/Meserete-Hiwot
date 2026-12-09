<?php

namespace Tests\Unit;

use App\Mz\Auth\AuthContext;
use App\Mz\Services\Borrowings;
use App\Mz\Services\Fines;
use App\Mz\Services\Import;
use App\Mz\Services\Items;
use App\Mz\Services\PropertyRequests;
use App\Mz\Services\ReportExport;
use App\Mz\Services\Reports;
use App\Mz\Support\ApiError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GeneralItemsInventoryTest extends TestCase
{
    private AuthContext $adminAuth;
    private AuthContext $memberAuth;
    private AuthContext $otherMemberAuth;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchema();

        $this->adminAuth = $this->makeAuth(1, 'Admin Haile', [
            'items.manage' => true,
            'items.view' => true,
            'assets.manage' => true,
            'stock.view' => true,
            'stock.receive' => true,
            'stock.adjust' => true,
            'stock.transfer' => true,
            'borrowing.manage' => true,
            'borrowing.approve' => true,
            'borrowing.return' => true,
            'fines.manage' => true,
            'fines.assess' => true,
            'fines.approve' => true,
            'fines.record_payment' => true,
            'fines.waive' => true,
            'property.request' => true,
            'property.review' => true,
            'reports.view' => true,
        ], true);
        $this->memberAuth = $this->makeAuth(2, 'Member Abebe', ['borrowing.request' => true]);
        $this->otherMemberAuth = $this->makeAuth(3, 'Member Kebede', ['borrowing.request' => true]);
    }

    private function makeAuth(int $id, string $name, array $perms = [], bool $isAdmin = false): AuthContext
    {
        $auth = new AuthContext();
        $auth->id = $id;
        $auth->fullName = $name;
        $auth->status = 'active';
        $auth->accountType = $isAdmin ? 'admin' : 'user';
        $auth->tokenVersion = 1;
        $auth->isAdmin = $isAdmin;
        $auth->isSystem = false;
        $auth->isMemberStaff = false;
        $auth->level = $isAdmin ? 100 : 10;
        $auth->permissions = $perms;
        return $auth;
    }

    private function actx(AuthContext $auth): array
    {
        return ['auth' => $auth, 'ip' => '127.0.0.1', 'userAgent' => 'PHPUnit'];
    }

    private function setUpSchema(): void
    {
        foreach ([
            'fine_adjustments', 'fine_payments', 'fine_assessments', 'borrowing_returns',
            'stock_movements', 'inventory_assets', 'borrowing_signatures', 'borrowing_batches',
            'borrowings', 'return_conditions', 'property_request_events', 'property_requests',
            'items', 'item_categories', 'storage_locations', 'item_units',
            'departments', 'department_admins', 'settings', 'audit_logs', 'activity_logs',
            'notifications', 'user_preferences', 'roles', 'users', 'permissions', 'role_permissions', 'user_permissions',
        ] as $t) {
            Schema::dropIfExists($t);
        }

        DB::statement('CREATE TABLE roles (id INTEGER PRIMARY KEY AUTOINCREMENT, slug VARCHAR(60), name VARCHAR(100), level INT DEFAULT 10, is_hidden TINYINT DEFAULT 0)');
        DB::statement('CREATE TABLE departments (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(100), name_en VARCHAR(100), code_prefix VARCHAR(8), is_active TINYINT DEFAULT 1)');
        DB::statement('CREATE TABLE department_admins (department_id INT, user_id INT, role VARCHAR(30) DEFAULT "admin")');
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, full_name VARCHAR(100), phone VARCHAR(30), email VARCHAR(100), password_hash VARCHAR(255) DEFAULT "x", account_type VARCHAR(20) DEFAULT "user", role_id INT NULL, status VARCHAR(20) DEFAULT "active", membership_status VARCHAR(20) DEFAULT "active", member_group VARCHAR(30) DEFAULT "youth_adult", member_no INT NULL, deleted_at DATETIME NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, last_login_at DATETIME NULL)');
        DB::statement('CREATE TABLE permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, `key` VARCHAR(100), group_key VARCHAR(50), description VARCHAR(255))');
        DB::statement('CREATE TABLE role_permissions (role_id INT, permission_id INT)');
        DB::statement('CREATE TABLE user_permissions (user_id INT, permission_id INT)');
        DB::statement('CREATE TABLE settings (`key` VARCHAR(100) PRIMARY KEY, value TEXT, updated_by INT NULL, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP)');
        DB::statement('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INT NULL, is_hidden TINYINT DEFAULT 0, action VARCHAR(80), entity_type VARCHAR(50) NULL, entity_id VARCHAR(50) NULL, metadata TEXT NULL, ip VARCHAR(45) NULL, user_agent VARCHAR(255) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)');
        DB::statement('CREATE TABLE activity_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, action VARCHAR(80), entity_type VARCHAR(50) NULL, entity_id INT NULL, metadata TEXT NULL, client_event_id VARCHAR(64) NULL, occurred_at DATETIME DEFAULT CURRENT_TIMESTAMP)');
        DB::statement('CREATE TABLE user_preferences (user_id INT PRIMARY KEY, notifications_enabled TINYINT DEFAULT 1, notification_topics TEXT NULL)');
        DB::statement('CREATE TABLE notifications (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, type VARCHAR(40), topic VARCHAR(20) NULL, title VARCHAR(255), body TEXT, entity_type VARCHAR(50) NULL, entity_id INT NULL, data TEXT NULL, dedupe_key VARCHAR(255) NULL, delivery_status VARCHAR(20) DEFAULT "pending", email_status VARCHAR(20) DEFAULT "none", sent_at DATETIME NULL, emailed_at DATETIME NULL, read_at DATETIME NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)');
        DB::statement('CREATE TABLE item_categories (`key` VARCHAR(40) PRIMARY KEY, name VARCHAR(100), name_en VARCHAR(100) NULL, code VARCHAR(6), sort_order INT DEFAULT 0, is_active TINYINT DEFAULT 1, built_in TINYINT DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP)');
        DB::statement('CREATE TABLE items (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(200), author VARCHAR(200) NULL, subtitle VARCHAR(200) NULL, publisher VARCHAR(200) NULL, publication_year INT NULL, language VARCHAR(10) NULL, library_category_id INT NULL, code VARCHAR(60) UNIQUE, category VARCHAR(100) NULL, description VARCHAR(1000) NULL, quantity INT DEFAULT 1, available_quantity INT DEFAULT 1, `condition` VARCHAR(100) NULL, status VARCHAR(20) DEFAULT "active", image VARCHAR(255) NULL, location VARCHAR(200) NULL, notes VARCHAR(1000) NULL, created_by INT NULL, updated_by INT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, deleted_at DATETIME NULL, domain VARCHAR(20) DEFAULT "mezmur", kind VARCHAR(20) DEFAULT "physical", department_id INT NULL, direct_borrowable TINYINT DEFAULT 0, max_quantity INT NULL, max_days INT NULL, renewable TINYINT DEFAULT 0, file_path VARCHAR(255) NULL, file_mime VARCHAR(100) NULL, file_size INT NULL, downloads INT DEFAULT 0)');
        DB::statement('CREATE TABLE borrowing_batches (id INTEGER PRIMARY KEY AUTOINCREMENT, created_by INT NULL, record_count INT DEFAULT 0, notes TEXT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)');
        DB::statement('CREATE TABLE borrowings (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, item_id INT, batch_id INT NULL, quantity INT DEFAULT 1, borrowed_on DATE, due_on DATE, status VARCHAR(30) DEFAULT "active", notes TEXT NULL, issued_by INT NULL, returned_on DATE NULL, returned_quantity INT DEFAULT 0, return_condition VARCHAR(100) NULL, return_notes TEXT NULL, returned_to INT NULL, fine_amount DECIMAL(10,2) DEFAULT 0, fine_overridden TINYINT DEFAULT 0, fine_override_reason TEXT NULL, fine_overridden_by INT NULL, fine_status VARCHAR(20) DEFAULT "none", created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP, approved_by INT NULL, approved_at DATETIME NULL, rejection_reason TEXT NULL, renewals INT DEFAULT 0, issue_condition VARCHAR(100) NULL, property_request_id INT NULL)');
        DB::statement('CREATE TABLE borrowing_signatures (id INTEGER PRIMARY KEY AUTOINCREMENT, borrowing_id INT, user_id INT, signature_path VARCHAR(255), sha256 VARCHAR(64), signed_at DATETIME, captured_by INT NULL)');
        DB::statement('CREATE TABLE return_conditions (id INTEGER PRIMARY KEY AUTOINCREMENT, label VARCHAR(100), marks_lost TINYINT DEFAULT 0, restock TINYINT DEFAULT 1, display_order INT DEFAULT 0, is_active TINYINT DEFAULT 1)');
        DB::statement('CREATE TABLE property_requests (id INTEGER PRIMARY KEY AUTOINCREMENT, department_id INT, item_id INT NULL, item_name VARCHAR(200) NULL, quantity INT NULL, purpose VARCHAR(1000), needed_on DATE NULL, return_on DATE NULL, status VARCHAR(30) DEFAULT "submitted", issued_quantity INT DEFAULT 0, returned_quantity INT DEFAULT 0, requested_by INT NULL, reviewed_by INT NULL, review_note TEXT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP)');
        DB::statement('CREATE TABLE property_request_events (id INTEGER PRIMARY KEY AUTOINCREMENT, request_id INT, action VARCHAR(30), from_status VARCHAR(20) NULL, to_status VARCHAR(20) NULL, quantity INT NULL, note TEXT NULL, actor_id INT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)');

        // Run our new additive migration directly
        $migration = require __DIR__ . '/../../database/migrations/2026_11_29_000001_general_items_inventory_architecture.php';
        $migration->up();

        // Seed test data
        DB::table('roles')->insert(['id' => 1, 'slug' => 'admin', 'name' => 'Admin', 'level' => 50]);
        DB::table('departments')->insert([
            ['id' => 1, 'name' => 'ፋይናንስ እና ንብረት', 'name_en' => 'Finance and Property', 'code_prefix' => 'FIN'],
            ['id' => 2, 'name' => 'መዝሙር ክፍል', 'name_en' => 'Hymns Department', 'code_prefix' => 'HYM'],
        ]);
        DB::table('users')->insert([
            ['id' => 1, 'full_name' => 'Admin Haile', 'phone' => '0911000001', 'account_type' => 'admin', 'role_id' => 1, 'member_group' => 'youth_adult'],
            ['id' => 2, 'full_name' => 'Member Abebe', 'phone' => '0911000002', 'account_type' => 'user', 'role_id' => null, 'member_group' => 'youth_adult'],
            ['id' => 3, 'full_name' => 'Member Kebede', 'phone' => '0911000003', 'account_type' => 'user', 'role_id' => null, 'member_group' => 'youth_adult'],
        ]);
        DB::table('item_categories')->insert([
            ['key' => 'electronics', 'name' => 'ኤሌክትሮኒክስ', 'name_en' => 'Electronics', 'code' => 'ELE', 'sort_order' => 1, 'built_in' => 1],
            ['key' => 'office', 'name' => 'የቢሮ ዕቃዎች', 'name_en' => 'Office materials', 'code' => 'OFF', 'sort_order' => 2, 'built_in' => 1],
        ]);
        DB::table('return_conditions')->insert([
            ['id' => 1, 'label' => 'Good', 'marks_lost' => 0, 'restock' => 1, 'display_order' => 1, 'is_active' => 1],
            ['id' => 2, 'label' => 'Damaged', 'marks_lost' => 0, 'restock' => 0, 'display_order' => 2, 'is_active' => 1],
            ['id' => 3, 'label' => 'Lost', 'marks_lost' => 1, 'restock' => 0, 'display_order' => 3, 'is_active' => 1],
        ]);
        DB::table('settings')->insert([
            ['key' => 'fines.policy', 'value' => json_encode(['enabled' => true, 'amount' => 10, 'period' => 'day', 'grace_days' => 2, 'max_amount' => 100, 'currency' => 'ETB'])],
            ['key' => 'borrowing.direct', 'value' => json_encode(['member_groups' => ['youth_adult', 'married'], 'approval_required' => false, 'max_quantity' => null, 'max_days' => 30])],
            ['key' => 'borrowing.reminders', 'value' => json_encode(['days_before' => 3, 'overdue_repeat_days' => 7, 'default_loan_days' => 14])],
        ]);
    }

    public function test_quantity_and_asset_inventory_codes_and_stock_ledger(): void
    {
        $a = $this->actx($this->adminAuth);

        // 1. Quantity-based item + GI-OFF-000001
        $notebook = Items::create($a, [
            'name' => 'A4 Notebook',
            'category' => 'office',
            'tracking_mode' => 'quantity',
            'quantity' => 10,
            'min_stock_level' => 5,
            'direct_borrowable' => true,
        ]);
        $this->assertSame('GI-OFF-000001', $notebook['code']);
        $this->assertSame(10, $notebook['quantity']);
        $this->assertSame(10, $notebook['available_quantity']);

        // Direct quantity edit is forbidden
        try {
            Items::update($a, $notebook['id'], ['quantity' => 50]);
            $this->fail('Expected DIRECT_QUANTITY_EDIT_FORBIDDEN');
        } catch (ApiError $e) {
            $this->assertSame('DIRECT_QUANTITY_EDIT_FORBIDDEN', $e->errorCode);
        }

        // Purchase, Donation, Consumption, Transfer, Adjustment
        $notebook = Items::receiveStock($a, $notebook['id'], ['quantity' => 5, 'movement_type' => 'purchase', 'unit_cost' => 100, 'reason' => 'Purchased 5']);
        $this->assertSame(15, $notebook['available_quantity']);
        $notebook = Items::consumeStock($a, $notebook['id'], ['quantity' => 3, 'reason' => 'Used in office']);
        $this->assertSame(12, $notebook['available_quantity']);
        $this->assertSame(3, $notebook['consumed_quantity']);
        $notebook = Items::transferStock($a, $notebook['id'], ['quantity' => 12, 'to_department_id' => 2, 'reason' => 'Moved to Hymns']);
        $this->assertSame(2, $notebook['department_id']);
        $notebook = Items::adjustStock($a, $notebook['id'], ['quantity_delta' => -2, 'movement_type' => 'adjustment', 'reason' => 'Count correction']);
        $this->assertSame(10, $notebook['available_quantity']);

        // 2. Individually tracked asset + GA-ELE-000001
        $projItem = Items::create($a, [
            'name' => 'Epson Projector',
            'category' => 'electronics',
            'tracking_mode' => 'asset',
            'direct_borrowable' => true,
        ]);
        $this->assertSame('GI-ELE-000001', $projItem['code']);
        $asset1 = Items::createAsset($a, ['item_id' => $projItem['id'], 'serial_number' => 'EPS-001', 'purchase_cost' => 45000]);
        $this->assertSame('GA-ELE-000001', $asset1['asset_code']);
        $projReloaded = Items::get($projItem['id']);
        $this->assertSame(1, $projReloaded['quantity']);
        $this->assertSame(1, $projReloaded['available_quantity']);

        // Code immutability & tracking mode lock after transactions
        try {
            Items::update($a, $projItem['id'], ['tracking_mode' => 'quantity']);
            $this->fail('Expected TRACKING_MODE_LOCKED');
        } catch (ApiError $e) {
            $this->assertSame('TRACKING_MODE_LOCKED', $e->errorCode);
        }
        try {
            Items::update($a, $projItem['id'], ['code' => 'NEW-CODE']);
            $this->fail('Expected CODE_IMMUTABLE');
        } catch (ApiError $e) {
            $this->assertSame('CODE_IMMUTABLE', $e->errorCode);
        }

        // Physical Books rejected
        try {
            Items::create($a, ['name' => 'Book', 'category' => 'books', 'quantity' => 1]);
            $this->fail('Expected BOOKS_NOT_GENERIC_ITEM');
        } catch (ApiError $e) {
            $this->assertSame('BOOKS_NOT_GENERIC_ITEM', $e->errorCode);
        }

        // PDF Labels generation
        $pdf = Items::labelsPdf([['code' => $projItem['code'], 'name' => $projItem['name'], 'type' => 'ITEM'], ['code' => $asset1['asset_code'], 'name' => $projItem['name'], 'type' => 'ASSET']]);
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_borrowing_mixed_returns_fines_payments_and_property_requests(): void
    {
        $a = $this->actx($this->adminAuth);
        $m = $this->actx($this->memberAuth);

        $chair = Items::create($a, [
            'name' => 'Plastic Chair',
            'category' => 'office',
            'tracking_mode' => 'quantity',
            'quantity' => 10,
            'direct_borrowable' => true,
        ]);

        // Member submits request -> Admin approves (reserves/issues) -> Member confirms receipt
        $req = Borrowings::requestBorrowing($m, ['item_id' => $chair['id'], 'quantity' => 4, 'borrowed_on' => '2026-11-01', 'due_on' => '2026-11-10']);
        $this->assertSame('pending_approval', $req['status']);
        $approved = Borrowings::approve($a, $req['id']);
        $this->assertSame('active', $approved['status']);
        $this->assertSame(6, Items::get($chair['id'])['available_quantity']);

        $confirmed = Borrowings::confirmReceipt($m, $req['id']);
        $this->assertNotNull($confirmed['received_confirmed_at']);

        // Legitimate repeated borrowing by same member on quantity item
        $second = Borrowings::create($a, ['user_id' => 2, 'item_id' => $chair['id'], 'quantity' => 1, 'borrowed_on' => '2026-11-02', 'due_on' => '2026-11-12']);
        $this->assertSame('active', $second['status']);
        $this->assertSame(5, Items::get($chair['id'])['available_quantity']);

        // Mixed return on 4-unit borrowing: 2 Good, 1 Damaged, 1 Lost (5 days late -> 3 chargeable days * 10 * 4 = 120 ETB) + 200 damage + 500 replacement
        $ret = Borrowings::returnItem($a, $req['id'], [
            'returned_on' => '2026-11-15',
            'quantity_good' => 2,
            'quantity_damaged' => 1,
            'quantity_missing' => 0,
            'quantity_lost' => 1,
            'return_condition' => 'Damaged',
            'damage_description' => '1 leg cracked, 1 chair lost',
            'damage_charge' => 200,
            'replacement_charge' => 500,
        ]);

        // Verify exact P0 fix: returned_quantity = 3 (2 good + 1 damaged), lost = 1, status = 'returned' (NOT 'lost'), outstanding = 0
        $this->assertSame('returned', $ret['status']);
        $this->assertSame(3, $ret['returned_quantity']);
        $this->assertSame(1, $ret['damaged_quantity']);
        $this->assertSame(1, $ret['lost_quantity']);
        $this->assertSame(0, $ret['outstanding_quantity']);

        $chairAfter = Items::get($chair['id']);
        // 5 avail + 2 good = 7 avail; 1 damaged; 1 lost; 1 still issued (from $second) -> total quantity = 9
        $this->assertSame(7, $chairAfter['available_quantity']);
        $this->assertSame(1, $chairAfter['damaged_quantity']);
        $this->assertSame(1, $chairAfter['lost_quantity']);
        $this->assertSame(9, $chairAfter['quantity']);

        // Verify 3 separate fine assessments (overdue 120, damage 200, loss_replacement 500)
        $assessments = Fines::listAssessments(['borrowing_id' => $req['id']], ['page' => 1, 'limit' => 20, 'offset' => 0])['items'];
        $this->assertCount(3, $assessments);
        $overdueFine = collect($assessments)->firstWhere('fine_type', 'overdue');
        $this->assertEquals(120.0, $overdueFine['original_amount']);

        // Partial payment -> Full payment -> Duplicate receipt rejected
        $afterPartial = Fines::recordPayment($a, $overdueFine['id'], ['amount' => 50, 'payment_method' => 'cash', 'receipt_reference' => 'RCP-001']);
        $this->assertSame('partially_paid', $afterPartial['status']);
        $this->assertEquals(70.0, $afterPartial['remaining_balance']);

        try {
            Fines::recordPayment($a, $overdueFine['id'], ['amount' => 10, 'payment_method' => 'cash', 'receipt_reference' => 'RCP-001']);
            $this->fail('Expected DUPLICATE_RECEIPT');
        } catch (ApiError $e) {
            $this->assertSame('DUPLICATE_RECEIPT', $e->errorCode);
        }

        $afterFull = Fines::recordPayment($a, $overdueFine['id'], ['amount' => 70, 'payment_method' => 'bank_transfer', 'receipt_reference' => 'RCP-002']);
        $this->assertSame('paid', $afterFull['status']);
        $this->assertEquals(0.0, $afterFull['remaining_balance']);

        // Waive damage fine
        $damageFine = collect($assessments)->firstWhere('fine_type', 'damage');
        $waived = Fines::waive($a, $damageFine['id'], 'Covered by church maintenance');
        $this->assertSame('waived', $waived['status']);

        // PropertyRequests P0 fix: returning Damaged must NOT restock into available_quantity
        $pr = PropertyRequests::create($a, ['department_id' => 1, 'item_id' => $chair['id'], 'quantity' => 2, 'purpose' => 'Event']);
        PropertyRequests::transition($a, $pr['id'], 'approve', 'OK');
        PropertyRequests::issue($a, $pr['id'], ['quantity' => 2]);
        $this->assertSame(5, Items::get($chair['id'])['available_quantity']);
        PropertyRequests::returnItems($a, $pr['id'], ['quantity' => 2, 'condition' => 'Damaged', 'note' => 'Broken during event']);
        $chairAfterPr = Items::get($chair['id']);
        $this->assertSame(5, $chairAfterPr['available_quantity']); // NOT restocked!
        $this->assertSame(3, $chairAfterPr['damaged_quantity']); // 1 + 2 = 3

        // Dashboard, Reports & Bulk Import dry-run + execute
        $dash = Reports::inventoryDashboard();
        $this->assertSame(1, $dash['totals']['total_items']);
        $this->assertEquals(500.0, $dash['totals']['outstanding_fines']);
        $this->assertEquals(120.0, $dash['totals']['paid_fines']);
        $this->assertEquals(200.0, $dash['totals']['waived_fines']);

        $invReport = Reports::inventory([]);
        $this->assertCount(1, $invReport['items']);
        $export = ReportExport::build($this->adminAuth, 'inventory', []);
        $this->assertSame('General Items & Inventory Report', $export['title']);

        $csv = "name,category,tracking_mode,quantity,min_stock_level\nWhiteboard Marker,office,quantity,30,5\n";
        $dry = Import::items($a, $csv, true, 'csv');
        $this->assertSame(1, $dry['ok']);
        $exec = Import::items($a, $csv, false, 'csv');
        $this->assertSame(1, $exec['ok']);
        $this->assertSame('GI-OFF-000002', $exec['rows'][0]['code']);
    }
}
