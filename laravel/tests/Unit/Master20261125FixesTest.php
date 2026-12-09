<?php

namespace Tests\Unit;

use App\Mz\Auth\AuthContext;
use App\Mz\Services\Borrowings;
use App\Mz\Services\Items;
use App\Mz\Services\Library;
use App\Mz\Services\LibraryCirculation;
use App\Mz\Services\MediaMigration;
use App\Mz\Services\Synaxarium;
use App\Mz\Support\ApiError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Master20261125FixesTest extends TestCase
{
    private AuthContext $adminAuth;
    private AuthContext $memberAuth;
    private AuthContext $otherMemberAuth;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchema();

        $this->adminAuth = new AuthContext();
        $this->adminAuth->id = 1;
        $this->adminAuth->fullName = 'Admin User';
        $this->adminAuth->status = 'active';
        $this->adminAuth->accountType = 'admin';
        $this->adminAuth->isAdmin = true;
        $this->adminAuth->isSystem = true;

        $this->memberAuth = new AuthContext();
        $this->memberAuth->id = 2;
        $this->memberAuth->fullName = 'Member One';
        $this->memberAuth->status = 'active';
        $this->memberAuth->accountType = 'user';
        $this->memberAuth->isAdmin = false;

        $this->otherMemberAuth = new AuthContext();
        $this->otherMemberAuth->id = 3;
        $this->otherMemberAuth->fullName = 'Member Two';
        $this->otherMemberAuth->status = 'active';
        $this->otherMemberAuth->accountType = 'user';
        $this->otherMemberAuth->isAdmin = false;
    }

    private function setUpSchema(): void
    {
        foreach ([
            'CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT, phone TEXT, role_id INTEGER NULL, member_no INTEGER NULL, member_group TEXT NULL, status TEXT DEFAULT "active", account_type TEXT DEFAULT "user", profile_image TEXT NULL, deleted_at TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS roles (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT, name TEXT, is_hidden INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1)',
            'CREATE TABLE IF NOT EXISTS permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, key TEXT)',
            'CREATE TABLE IF NOT EXISTS role_permissions (role_id INTEGER, permission_id INTEGER)',
            'CREATE TABLE IF NOT EXISTS user_permissions (user_id INTEGER, permission_id INTEGER)',
            'CREATE TABLE IF NOT EXISTS user_permission_revocations (user_id INTEGER, permission_id INTEGER)',
            'CREATE TABLE IF NOT EXISTS department_admins (user_id INTEGER, role_id INTEGER, department_id INTEGER)',
            'CREATE TABLE IF NOT EXISTS departments (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, name_en TEXT)',
            'CREATE TABLE IF NOT EXISTS item_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, key TEXT, name TEXT, name_en TEXT, code TEXT, sort_order INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1, built_in INTEGER DEFAULT 0)',
            'CREATE TABLE IF NOT EXISTS library_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, parent_id INTEGER NULL, domain TEXT DEFAULT "timhirt", category_type TEXT DEFAULT "physical", name TEXT, name_en TEXT NULL, description TEXT NULL, code TEXT NULL, sort_order INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, subtitle TEXT NULL, author TEXT NULL, publisher TEXT NULL, publication_year INTEGER NULL, language TEXT DEFAULT "am", code TEXT, category TEXT, library_category_id INTEGER NULL, description TEXT NULL, quantity INTEGER DEFAULT 1, available_quantity INTEGER DEFAULT 1, condition TEXT NULL, status TEXT DEFAULT "active", image TEXT NULL, location TEXT NULL, notes TEXT NULL, domain TEXT DEFAULT "mezmur", kind TEXT DEFAULT "physical", department_id INTEGER NULL, direct_borrowable INTEGER DEFAULT 1, max_quantity INTEGER NULL, max_days INTEGER NULL, renewable INTEGER DEFAULT 1, file_path TEXT NULL, file_mime TEXT NULL, file_size INTEGER NULL, narration_path TEXT NULL, narration_mime TEXT NULL, narration_duration INTEGER NULL, downloads INTEGER DEFAULT 0, created_by INTEGER NULL, updated_by INTEGER NULL, created_at TEXT NULL, updated_at TEXT NULL, deleted_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS books (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, subtitle TEXT NULL, author TEXT NULL, publisher TEXT NULL, publication_year INTEGER NULL, language TEXT DEFAULT "am", code TEXT, category TEXT DEFAULT "books", library_category_id INTEGER NULL, course_id INTEGER NULL, subject_id INTEGER NULL, unit_id INTEGER NULL, lesson_id INTEGER NULL, magazine_id INTEGER NULL, description TEXT NULL, quantity INTEGER DEFAULT 1, available_quantity INTEGER DEFAULT 1, condition TEXT NULL, status TEXT DEFAULT "active", image TEXT NULL, location TEXT NULL, notes TEXT NULL, created_by INTEGER NULL, updated_by INTEGER NULL, created_at TEXT NULL, updated_at TEXT NULL, deleted_at TEXT NULL, domain TEXT DEFAULT "timhirt", kind TEXT DEFAULT "physical", department_id INTEGER NULL, file_path TEXT NULL, file_mime TEXT NULL, file_size INTEGER NULL, narration_path TEXT NULL, narration_mime TEXT NULL, narration_duration INTEGER NULL, downloads INTEGER DEFAULT 0)',
            'CREATE TABLE IF NOT EXISTS library_copies (id INTEGER PRIMARY KEY AUTOINCREMENT, item_id INTEGER, copy_no INTEGER, copy_code TEXT, condition TEXT DEFAULT "good", location TEXT NULL, status TEXT DEFAULT "available", created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS library_loans (id INTEGER PRIMARY KEY AUTOINCREMENT, copy_id INTEGER, user_id INTEGER, checked_out_at TEXT, due_on TEXT, returned_at TEXT NULL, condition_out TEXT DEFAULT "good", condition_in TEXT NULL, issued_by INTEGER, received_by INTEGER NULL, signature_path TEXT NULL, sha256 TEXT NULL, notes TEXT NULL, status TEXT DEFAULT "active", created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS library_requests (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, item_id INTEGER, copy_id INTEGER NULL, quantity INTEGER DEFAULT 1, note TEXT NULL, needed_on TEXT NULL, status TEXT DEFAULT "requested", review_note TEXT NULL, reviewed_by INTEGER NULL, reviewed_at TEXT NULL, borrowing_id INTEGER NULL, loan_id INTEGER NULL, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS library_favorites (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, item_id INTEGER, created_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS library_progress (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, item_id INTEGER, page INTEGER DEFAULT 1, page_count INTEGER NULL, audio_position_ms INTEGER DEFAULT 0, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS borrowings (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, item_id INTEGER, batch_id TEXT NULL, quantity INTEGER DEFAULT 1, borrowed_on TEXT, due_on TEXT, status TEXT DEFAULT "active", notes TEXT NULL, issued_by INTEGER NULL, returned_on TEXT NULL, returned_quantity INTEGER DEFAULT 0, return_condition TEXT NULL, return_notes TEXT NULL, returned_to INTEGER NULL, fine_amount REAL DEFAULT 0, fine_overridden INTEGER DEFAULT 0, fine_override_reason TEXT NULL, fine_overridden_by INTEGER NULL, fine_status TEXT DEFAULT "none", approved_by INTEGER NULL, approved_at TEXT NULL, rejection_reason TEXT NULL, renewals INTEGER DEFAULT 0, issue_condition TEXT NULL, property_request_id INTEGER NULL, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS borrowing_signatures (id INTEGER PRIMARY KEY AUTOINCREMENT, borrowing_id INTEGER, path TEXT, sha256 TEXT, signed_at TEXT)',
            'CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT)',
            'CREATE TABLE IF NOT EXISTS notifications (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, type TEXT, title TEXT, body TEXT, entity_type TEXT NULL, entity_id INTEGER NULL, dedupe_key TEXT NULL, read_at TEXT NULL, created_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS audit_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id INTEGER NULL, is_hidden INTEGER DEFAULT 0, action TEXT, entity_type TEXT NULL, entity_id INTEGER NULL, metadata TEXT NULL, ip TEXT NULL, user_agent TEXT NULL, created_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS media_conversions (id INTEGER PRIMARY KEY AUTOINCREMENT, media_type TEXT, entity_type TEXT, entity_id INTEGER NULL, source_column TEXT NULL, original_path TEXT, original_format TEXT NULL, original_size INTEGER DEFAULT 0, source_hash TEXT NULL, converted_path TEXT NULL, converted_format TEXT NULL, compression_profile TEXT DEFAULT "v1", converted_size INTEGER DEFAULT 0, output_hash TEXT NULL, status TEXT DEFAULT "pending", worker_token TEXT NULL, retry_count INTEGER DEFAULT 0, error_message TEXT NULL, started_at TEXT NULL, completed_at TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL, UNIQUE(original_path, converted_format))',
            'CREATE TABLE IF NOT EXISTS pdf_document_pages (id INTEGER PRIMARY KEY AUTOINCREMENT, document_type TEXT, document_id INTEGER NULL, original_pdf_path TEXT, page_number INTEGER, webp_path TEXT, width INTEGER DEFAULT 0, height INTEGER DEFAULT 0, file_size INTEGER DEFAULT 0, status TEXT DEFAULT "completed", created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS mezmurs (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, audio_path TEXT NULL, audio_mime TEXT NULL, audio_size INTEGER NULL, cover_image TEXT NULL, content_version INTEGER DEFAULT 1, deleted_at TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS edu_magazines (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, cover_image TEXT NULL, pdf_path TEXT NULL, pdf_size INTEGER NULL, deleted_at TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, image TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS synaxarium_entries (id INTEGER PRIMARY KEY AUTOINCREMENT, month INTEGER, day INTEGER, unique_code TEXT, title TEXT, date_heading TEXT, summary TEXT, body_am TEXT, annual_feasts TEXT NULL, monthly_feasts TEXT NULL, verses TEXT NULL, source_book_id TEXT NULL, char_count INTEGER DEFAULT 0, word_count INTEGER DEFAULT 0, editorial_status TEXT DEFAULT "imported", is_editorially_verified INTEGER DEFAULT 0, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS synaxarium_daily_saints (id INTEGER PRIMARY KEY AUTOINCREMENT, month INTEGER, day INTEGER, title TEXT, section_text_clean TEXT, commemoration_lines_count INTEGER DEFAULT 0, is_editorially_verified INTEGER DEFAULT 0, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS synaxarium_saints (id INTEGER PRIMARY KEY AUTOINCREMENT, month INTEGER, day INTEGER, order_index INTEGER DEFAULT 1, name TEXT, type TEXT DEFAULT "annual", feast_type TEXT DEFAULT "annual", biography TEXT NULL, source_reference TEXT NULL, is_editorially_verified INTEGER DEFAULT 0, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS sinksar_daily (id INTEGER PRIMARY KEY AUTOINCREMENT, gregorian_date TEXT, ethiopian_date TEXT, ethiopian_year INTEGER, ethiopian_month INTEGER, ethiopian_day INTEGER, month_name_am TEXT, weekday_am TEXT, weekday_en TEXT, is_fasting INTEGER DEFAULT 0, fasting_reason TEXT NULL, summary TEXT NULL, annual_feasts TEXT NULL, monthly_feasts TEXT NULL, full_text_available INTEGER DEFAULT 0, refreshed_at TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL)',
            'CREATE TABLE IF NOT EXISTS sinksar_narratives (id INTEGER PRIMARY KEY AUTOINCREMENT, ethiopian_month INTEGER, ethiopian_day INTEGER, title TEXT, source TEXT NULL, summary TEXT NULL, body TEXT, verified INTEGER DEFAULT 0, created_at TEXT NULL, updated_at TEXT NULL)',
        ] as $sql) {
            DB::statement($sql);
        }

        DB::table('users')->insertOrIgnore([
            ['id' => 1, 'full_name' => 'Admin User', 'phone' => '0911000001', 'status' => 'active', 'account_type' => 'admin'],
            ['id' => 2, 'full_name' => 'Member One', 'phone' => '0911000002', 'status' => 'active', 'account_type' => 'user'],
            ['id' => 3, 'full_name' => 'Member Two', 'phone' => '0911000003', 'status' => 'active', 'account_type' => 'user'],
        ]);
        DB::table('library_categories')->insertOrIgnore([
            ['id' => 1, 'domain' => 'timhirt', 'category_type' => 'physical', 'name' => 'ነገረ መለኮት', 'code' => 'THEO', 'is_active' => 1],
        ]);
    }

    // ------------------------------------------------------------------
    // Area 1 & 2: Physical Books Admin Catalog -> Member Borrowing & My Borrowed Books
    // ------------------------------------------------------------------
    public function test_physical_book_end_to_end_catalog_request_issue_return_and_isolation(): void
    {
        $actxAdmin = ['auth' => $this->adminAuth];
        $actxMember = ['auth' => $this->memberAuth];

        // 1. Admin creates physical book (defaults to timhirt, auto-creates 2 library_copies)
        $book = Library::savePhysicalBook($actxAdmin, [
            'name' => 'መጽሐፈ ቅዳሴ',
            'author' => 'ሊቃውንት',
            'library_category_id' => 1,
            'quantity' => 2,
        ]);
        $this->assertEquals('timhirt', $book['domain']);
        $this->assertEquals('physical', $book['kind']);
        $this->assertEquals(2, $book['quantity']);
        $this->assertEquals(2, $book['available']);
        $this->assertCount(2, $book['copies']);

        // 2. Member sees the physical book in the catalog
        $catalog = Library::books($this->memberAuth, ['domain' => 'timhirt', 'kind' => 'physical'], ['page' => 1, 'per_page' => 20]);
        $this->assertCount(1, $catalog['items']);
        $this->assertEquals($book['id'], $catalog['items'][0]['id']);

        // 3. Generic Items::list() does NOT include this book
        $genericItems = Items::list([], ['page' => 1, 'per_page' => 20]);
        $this->assertCount(0, $genericItems['items']);

        // 4. Member selects first copy and submits borrowing request
        $copyId = $book['copies'][0]['id'];
        $req = Library::request($actxMember, $book['id'], [
            'copy_id' => $copyId,
            'note' => 'For Sunday School study',
        ]);
        $this->assertEquals('requested', $req['status']);
        $this->assertEquals($copyId, $req['copy_id']);

        // Pending request appears in My Requests, NEVER in My Borrowed Books (myLoans)
        $myReqs = Library::myRequests($this->memberAuth, ['page' => 1, 'per_page' => 20]);
        $this->assertCount(1, $myReqs['items']);
        $myActiveLoans = LibraryCirculation::myLoans($this->memberAuth->id, ['status' => 'active'], ['page' => 1, 'per_page' => 20]);
        $this->assertCount(0, $myActiveLoans['items']);

        // Duplicate request is idempotent (returns same request, does not create second row)
        $dupReq = Library::request($actxMember, $book['id'], ['copy_id' => $copyId]);
        $this->assertEquals($req['id'], $dupReq['id']);
        $this->assertEquals(1, DB::table('library_requests')->count());

        // 5. Admin approves and issues the book
        $approved = Library::approve($actxAdmin, $req['id'], 'Ready at desk');
        $this->assertEquals('approved', $approved['status']);

        // 1x1 transparent PNG data URL for signature
        $sig = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
        $issued = Library::issue($actxAdmin, $req['id'], ['signature' => $sig, 'loan_days' => 14]);
        $this->assertEquals('issued', $issued['status']);
        $this->assertNotNull($issued['loan_id']);

        // 6. Member sees it under My Borrowed Books
        $myActiveLoansAfter = LibraryCirculation::myLoans($this->memberAuth->id, ['status' => 'active'], ['page' => 1, 'per_page' => 20]);
        $this->assertCount(1, $myActiveLoansAfter['items']);
        $loan = $myActiveLoansAfter['items'][0];
        $this->assertEquals($book['id'], $loan['book_id']);
        $this->assertEquals($book['copies'][0]['copy_code'], $loan['copy_code']);

        // 7. Member isolation: Member 2 cannot see Member 1's loans or loan detail
        $otherLoans = LibraryCirculation::myLoans($this->otherMemberAuth->id, ['status' => 'active'], ['page' => 1, 'per_page' => 20]);
        $this->assertCount(0, $otherLoans['items']);
        $this->expectException(ApiError::class);
        try {
            LibraryCirculation::myLoanDetail($this->otherMemberAuth->id, $loan['id']);
        } finally {
            // 8. Admin returns the copy -> moves into Borrowing History
            $returned = LibraryCirculation::returnCopy($actxAdmin, ['loan_id' => $loan['id'], 'condition_in' => 'good']);
            $this->assertEquals('returned', $returned['status']);
            $activeNow = LibraryCirculation::myLoans($this->memberAuth->id, ['status' => 'active'], ['page' => 1, 'per_page' => 20]);
            $historyNow = LibraryCirculation::myLoans($this->memberAuth->id, ['status' => 'history'], ['page' => 1, 'per_page' => 20]);
            $this->assertCount(0, $activeNow['items']);
            $this->assertCount(1, $historyNow['items']);
        }
    }

    // ------------------------------------------------------------------
    // Area 3: REP-20261125-23160 (404 BORROWING_NOT_FOUND)
    // ------------------------------------------------------------------
    public function test_rep_20261125_23160_borrowing_lookup_does_not_404_on_legacy_equipment_or_books(): void
    {
        // Legacy equipment item with library_category_id = 1 (like item_id 4 "ልብሰ ስብሐት" on production)
        $equipId = DB::table('items')->insertGetId([
            'name' => 'ልብሰ ስብሐት',
            'code' => 'EQ-001',
            'category' => 'equipment',
            'library_category_id' => 1,
            'kind' => 'physical',
            'status' => 'active',
        ]);
        $b1 = DB::table('borrowings')->insertGetId([
            'user_id' => 2,
            'item_id' => $equipId,
            'quantity' => 1,
            'borrowed_on' => '2026-10-01',
            'due_on' => '2026-10-15',
            'status' => 'active',
        ]);

        // Historical book borrowing in borrowings table (like borrowings 11 & 12 on production)
        $legacyBookId = DB::table('items')->insertGetId([
            'name' => 'መጽሓፍ 2',
            'code' => 'BK-002',
            'category' => 'books',
            'kind' => 'physical',
            'status' => 'active',
        ]);
        $b2 = DB::table('borrowings')->insertGetId([
            'user_id' => 2,
            'item_id' => $legacyBookId,
            'quantity' => 1,
            'borrowed_on' => '2026-10-26',
            'due_on' => '2026-11-09',
            'status' => 'active',
        ]);

        // Generic equipment borrowing appears in listForUser / adminList
        $memberList = Borrowings::listForUser(2, [], ['page' => 1, 'per_page' => 20]);
        $this->assertCount(1, $memberList['items']);
        $this->assertEquals($b1, $memberList['items'][0]['id']);

        // Direct ID lookup (adminGet & getForUser) resolves both without 404 BORROWING_NOT_FOUND
        $detail1 = Borrowings::getForUser(2, $b1);
        $this->assertEquals($b1, $detail1['id']);
        $detail2 = Borrowings::adminGet($b2);
        $this->assertEquals($b2, $detail2['id']);
    }

    // ------------------------------------------------------------------
    // Area 4: Media Migration Idempotency (all 8 scenarios)
    // ------------------------------------------------------------------
    public function test_media_migration_idempotency_and_output_exclusion(): void
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagewebp')) {
            $this->markTestSkipped('GD imagewebp extension required for real image compression test.');
        }

        $relDir = 'public/images/test_mig_' . uniqid();
        $absDir = \App\Mz\Services\Storage::resolveInside($relDir);
        @mkdir($absDir, 0775, true);
        $srcRel = $relDir . '/sample.png';
        $srcAbs = \App\Mz\Services\Storage::resolveInside($srcRel);
        $im = imagecreatetruecolor(10, 10);
        imagepng($im, $srcAbs);
        imagedestroy($im);

        $mezmurId = DB::table('mezmurs')->insertGetId([
            'title' => 'Test Mezmur',
            'cover_image' => $srcRel,
            'content_version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            // 1. First scan & runBatch compresses once
            $scan1 = MediaMigration::scan();
            $this->assertEquals(1, $scan1['image']);
            $run1 = MediaMigration::runBatch(['type' => 'image']);
            $this->assertEquals(1, $run1['processed']);
            $this->assertEquals('completed', $run1['items'][0]['status']);

            $row = DB::table('media_conversions')->where('original_path', $srcRel)->first();
            $this->assertNotNull($row->source_hash);
            $this->assertNotNull($row->output_hash);
            $this->assertEquals('webp_q85_v1', $row->compression_profile);

            // 2. Re-running scan & runBatch does NOT recompress
            $scan2 = MediaMigration::scan();
            $this->assertEquals(0, $scan2['total']);
            $run2 = MediaMigration::runBatch(['type' => 'image']);
            $this->assertEquals(0, $run2['processed']);

            // 3. Compressed output (.webp) is excluded from source discovery even if pointed to directly
            $scan3 = MediaMigration::scan(['force' => true]);
            $this->assertEquals(0, $scan3['image']);

            // 4. Concurrent worker claim: if status is 'processing', runBatch skips it
            DB::table('media_conversions')->where('id', $row->id)->update(['status' => 'processing']);
            $this->assertEquals(0, MediaMigration::scan()['image']);
            $this->assertEquals(0, MediaMigration::runBatch(['type' => 'image'])['processed']);

            // 5. Failed item is retried cleanly
            DB::table('media_conversions')->where('id', $row->id)->update(['status' => 'failed']);
            $this->assertEquals(1, MediaMigration::retryFailed());
            $runRetry = MediaMigration::runBatch(['type' => 'image']);
            $this->assertEquals(1, $runRetry['processed']);
            $this->assertEquals('completed', $runRetry['items'][0]['status']);

            // 6. Missing/corrupted output triggers recovery on scan() when source still points to original
            $outAbs = \App\Mz\Services\Storage::resolveInside($row->converted_path);
            @unlink($outAbs);
            DB::table('mezmurs')->where('id', $mezmurId)->update(['cover_image' => $srcRel]);
            $scanMissing = MediaMigration::scan();
            $this->assertEquals(1, $scanMissing['image']);
            $runRecover = MediaMigration::runBatch(['type' => 'image']);
            $this->assertEquals(1, $runRecover['processed']);
            $this->assertTrue(is_file($outAbs));
        } finally {
            foreach (glob($absDir . '/*') ?: [] as $f) @unlink($f);
            @rmdir($absDir);
        }
    }

    // ------------------------------------------------------------------
    // Area 5: Synaxarium Stray 'd' Cleanup
    // ------------------------------------------------------------------
    public function test_synaxarium_stray_d_cleanup_preserves_legitimate_text(): void
    {
        $dirty = "d አንድ አምላክ በሚሆን dit* በአብ ወወልድ d* ቅዱስ ጊዮርጊስ n*** እና Saint David and Peter (A.D. 325) d";
        $cleaned = Synaxarium::cleanText($dirty);

        $this->assertSame('አንድ አምላክ በሚሆን በአብ ወወልድ ቅዱስ ጊዮርጊስ እና Saint David and Peter (A.D. 325)', $cleaned);

        DB::table('synaxarium_entries')->insert([
            'month' => 3,
            'day' => 14,
            'unique_code' => 'M03D14',
            'title' => 'd የኅዳር ፲፬ ስንክሳር',
            'date_heading' => 'ኅዳር 14',
            'summary' => 'dit* መታሰቢያ d',
            'body_am' => 'd በስመ አብ ወወልድ d*',
        ]);
        DB::table('synaxarium_saints')->insert([
            'month' => 3,
            'day' => 14,
            'order_index' => 1,
            'name' => 'd አባ ዳንኤል',
            'biography' => 'ቅዱስ d አባት',
        ]);

        $entry = Synaxarium::getEntry(3, 14);
        $this->assertSame('የኅዳር ፲፬ ስንክሳር', $entry['title']);
        $this->assertSame('መታሰቢያ', $entry['summary']);
        $this->assertSame('በስመ አብ ወወልድ', $entry['body_am']);
        $this->assertSame('አባ ዳንኤል', $entry['saints'][0]['name']);
        $this->assertSame('ቅዱስ አባት', $entry['saints'][0]['biography']);

        $stats = Synaxarium::cleanDatabaseStrayD(false);
        $this->assertEquals(1, $stats['synaxarium_entries']);
        $this->assertEquals(1, $stats['synaxarium_saints']);
    }
}
