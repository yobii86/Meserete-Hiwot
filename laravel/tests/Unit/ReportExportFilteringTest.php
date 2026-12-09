<?php

namespace Tests\Unit;

use App\Mz\Auth\AuthContext;
use App\Mz\Auth\Tokens;
use App\Mz\Services\ReportExport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportExportFilteringTest extends TestCase
{
    private AuthContext $adminAuth;
    private int $adminId;
    private int $depChoirId;
    private int $depEduId;
    private int $userChoirId;
    private int $userEduId;
    private int $programId;
    private int $roleId;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->integer('level')->default(0);
            $table->boolean('is_hidden')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('password_hash')->default('x');
            $table->string('account_type')->default('user');
            $table->string('status')->default('active');
            $table->string('member_group')->default('adult');
            $table->string('member_type')->nullable();
            $table->string('membership_status')->default('active');
            $table->unsignedInteger('member_no')->nullable();
            $table->unsignedBigInteger('role_id')->nullable();
            $table->integer('token_version')->default(0);
            $table->string('device_id')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('member_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('gender')->nullable();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('slug');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('user_departments', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('department_id');
        });
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->string('recurrence')->default('once');
            $table->string('status')->default('published');
            $table->boolean('requires_attendance')->default(true);
            $table->string('audience')->default('all');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('program_id');
            $table->unsignedBigInteger('user_id');
            $table->date('occurrence_date');
            $table->string('status');
            $table->string('via')->default('manual');
            $table->unsignedBigInteger('signature_id')->nullable();
            $table->boolean('signature_exempt')->default(false);
            $table->text('notes')->nullable();
            $table->timestamp('attended_at')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamp('occurred_at')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('metadata')->nullable();
            $table->string('ip')->nullable();
            $table->string('user_agent')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->string('key');
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
        });
        Schema::create('item_units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('abbreviation')->nullable();
        });
        Schema::create('storage_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
        });
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('category')->nullable();
            $table->string('domain')->default('general');
            $table->string('kind')->default('physical');
            $table->string('tracking_mode')->default('quantity');
            $table->integer('quantity')->default(0);
            $table->integer('available_quantity')->default(0);
            $table->integer('issued_quantity')->default(0);
            $table->integer('damaged_quantity')->default(0);
            $table->integer('lost_quantity')->default(0);
            $table->integer('min_stock_level')->default(0);
            $table->decimal('purchase_cost', 10, 2)->nullable();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->unsignedBigInteger('storage_location_id')->nullable();
            $table->unsignedBigInteger('library_category_id')->nullable();
            $table->boolean('direct_borrowable')->default(true);
            $table->string('author')->nullable();
            $table->string('image')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('inventory_assets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->string('asset_code');
            $table->string('serial_number')->nullable();
            $table->string('status')->default('available');
            $table->string('condition')->default('good');
            $table->unsignedBigInteger('storage_location_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('custodian_user_id')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('library_copies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->string('copy_code');
            $table->integer('copy_no')->default(1);
            $table->string('status')->default('available');
            $table->string('condition')->default('good');
            $table->string('location')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('library_loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('copy_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('active');
            $table->timestamp('checked_out_at')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->string('condition_out')->default('good');
            $table->string('condition_in')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name')->nullable();
            $table->timestamps();
        });
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
        });
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('permission_id');
        });
        Schema::create('user_permission_revocations', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('permission_id');
        });
        Schema::create('department_admins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id')->nullable();
            $table->timestamps();
        });
        Schema::create('library_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('revoked_access_tokens', function (Blueprint $table) {
            $table->string('jti')->primary();
            $table->timestamp('expires_at')->nullable();
        });
        Schema::create('user_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('token_hash');
            $table->string('device_name')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        $this->roleId = DB::table('roles')->insertGetId([
            'name' => 'QA Role',
            'slug' => 'qa_role',
            'level' => 50,
            'is_hidden' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permId = DB::table('permissions')->insertGetId(['key' => 'reports.view', 'name' => 'View Reports']);
        DB::table('role_permissions')->insert(['role_id' => $this->roleId, 'permission_id' => $permId]);

        $this->adminId = DB::table('users')->insertGetId([
            'full_name' => 'QA Super Admin',
            'phone' => '0911000900',
            'account_type' => 'admin',
            'status' => 'active',
            'membership_status' => 'active',
            'member_group' => 'adult',
            'role_id' => $this->roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->depChoirId = DB::table('departments')->insertGetId([
            'name' => 'Choir Dept',
            'slug' => 'choir',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->depEduId = DB::table('departments')->insertGetId([
            'name' => 'Education Dept',
            'slug' => 'edu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->userChoirId = DB::table('users')->insertGetId([
            'full_name' => 'Choir Member Alpha',
            'phone' => '0911000901',
            'account_type' => 'user',
            'status' => 'active',
            'membership_status' => 'active',
            'member_group' => 'youth',
            'member_type' => 'student',
            'role_id' => $this->roleId,
            'device_id' => 'dev-1',
            'created_at' => '2026-10-10 10:00:00',
            'updated_at' => now(),
        ]);
        $this->userEduId = DB::table('users')->insertGetId([
            'full_name' => 'Edu Member Beta',
            'phone' => '0911000902',
            'account_type' => 'user',
            'status' => 'pending',
            'membership_status' => 'active',
            'member_group' => 'adult',
            'member_type' => 'worker',
            'created_at' => '2026-08-01 10:00:00',
            'updated_at' => now(),
        ]);

        DB::table('member_profiles')->insert([
            ['user_id' => $this->userChoirId, 'gender' => 'female'],
            ['user_id' => $this->userEduId, 'gender' => 'male'],
        ]);

        DB::table('user_departments')->insert([
            ['user_id' => $this->userChoirId, 'department_id' => $this->depChoirId],
            ['user_id' => $this->userEduId, 'department_id' => $this->depEduId],
        ]);

        $this->programId = DB::table('programs')->insertGetId([
            'title' => 'Sunday Choir Practice',
            'starts_at' => '2026-10-12 09:00:00',
            'ends_at' => '2026-10-12 11:00:00',
            'recurrence' => 'once',
            'status' => 'published',
            'requires_attendance' => true,
            'created_by' => $this->adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('attendance')->insert([
            [
                'program_id' => $this->programId,
                'user_id' => $this->userChoirId,
                'occurrence_date' => '2026-10-12',
                'status' => 'present',
                'via' => 'qr',
                'attended_at' => '2026-10-12 09:05:00',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'program_id' => $this->programId,
                'user_id' => $this->userEduId,
                'occurrence_date' => '2026-10-12',
                'status' => 'absent',
                'via' => 'manual',
                'attended_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->adminAuth = new AuthContext();
        $this->adminAuth->id = $this->adminId;
        $this->adminAuth->fullName = 'QA Super Admin';
        $this->adminAuth->accountType = 'admin';
        $this->adminAuth->status = 'active';
        $this->adminAuth->isAdmin = true;
        $this->adminAuth->isSystem = true;
        $this->adminAuth->level = 100;
        $this->adminAuth->role = ['id' => $this->roleId, 'slug' => 'super_admin', 'name' => 'Super Admin', 'level' => 100];
    }

    public function test_users_export_filters_by_department_status_role_gender_and_date(): void
    {
        $all = ReportExport::build($this->adminAuth, 'users', []);
        $this->assertCount(2, $all['tables'][0]['rows']);

        $choirOnly = ReportExport::build($this->adminAuth, 'users', [
            'department_id' => $this->depChoirId,
            'status' => 'active',
            'role_id' => $this->roleId,
            'gender' => 'female',
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]);
        $rows = $choirOnly['tables'][0]['rows'];
        $this->assertCount(1, $rows);
        $this->assertSame('Choir Member Alpha', $rows[0][0]);

        $empty = ReportExport::build($this->adminAuth, 'users', [
            'department_id' => $this->depChoirId,
            'status' => 'suspended',
        ]);
        $this->assertCount(0, $empty['tables'][0]['rows']);
    }

    public function test_attendance_export_filters_by_department_status_and_via(): void
    {
        $byDept = ReportExport::build($this->adminAuth, 'attendance', [
            'department_id' => $this->depChoirId,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]);
        $this->assertCount(1, $byDept['tables'][0]['rows']);
        $this->assertSame('Choir Member Alpha', $byDept['tables'][0]['rows'][0][0]);

        $byStatusAndVia = ReportExport::build($this->adminAuth, 'attendance', [
            'status' => 'absent',
            'via' => 'manual',
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]);
        $this->assertCount(1, $byStatusAndVia['tables'][0]['rows']);
        $this->assertSame('Edu Member Beta', $byStatusAndVia['tables'][0]['rows'][0][0]);
    }

    public function test_preview_and_all_export_formats_match_filtered_results(): void
    {
        $f = ['department_id' => $this->depChoirId, 'status' => 'present'];
        $preview = ReportExport::preview($this->adminAuth, 'attendance', $f);
        $this->assertSame(1, $preview['matching_records']);

        $actx = ['auth' => $this->adminAuth, 'ip' => '127.0.0.1', 'ua' => 'PHPUnit'];
        [$csvBytes, $csvType] = ReportExport::export($actx, 'attendance', 'csv', $f);
        $this->assertStringContainsString('text/csv', $csvType);
        $this->assertStringContainsString('Choir Member Alpha', $csvBytes);
        $this->assertStringNotContainsString('Edu Member Beta', $csvBytes);

        [$xlsxBytes, $xlsxType] = ReportExport::export($actx, 'attendance', 'xlsx', $f);
        $this->assertStringContainsString('spreadsheetml', $xlsxType);
        $this->assertNotEmpty($xlsxBytes);

        [$pdfBytes, $pdfType] = ReportExport::export($actx, 'attendance', 'pdf', $f);
        $this->assertSame('application/pdf', $pdfType);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
    }

    public function test_inventory_and_library_exports_enforce_filters_and_handle_empty_results(): void
    {
        DB::table('item_categories')->insert([
            'key' => 'sound',
            'name' => 'Sound Equipment',
            'name_en' => 'Sound Equipment',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        DB::table('items')->insert([
            [
                'code' => 'SND-001',
                'name' => 'Choir Microphone',
                'category' => 'sound',
                'kind' => 'physical',
                'tracking_mode' => 'quantity',
                'quantity' => 5,
                'available_quantity' => 1,
                'min_stock_level' => 2,
                'status' => 'active',
                'department_id' => $this->depChoirId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'EDU-001',
                'name' => 'Whiteboard Marker',
                'category' => 'sound',
                'kind' => 'physical',
                'tracking_mode' => 'quantity',
                'quantity' => 20,
                'available_quantity' => 20,
                'min_stock_level' => 5,
                'status' => 'active',
                'department_id' => $this->depEduId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $choirLowStock = ReportExport::build($this->adminAuth, 'inventory', [
            'department_id' => $this->depChoirId,
            'stock_status' => 'low_stock',
        ]);
        $this->assertCount(1, $choirLowStock['tables'][0]['rows']);
        $this->assertSame('Choir Microphone', $choirLowStock['tables'][0]['rows'][0][1]);

        $emptyOverdue = ReportExport::build($this->adminAuth, 'library-overdue', [
            'department_id' => $this->depChoirId,
        ]);
        $this->assertCount(0, $emptyOverdue['tables'][0]['rows']);
    }

    public function test_http_export_and_preview_enforce_permissions_and_validation(): void
    {
        $regularUser = DB::table('users')->where('id', $this->userChoirId)->first();
        ['token' => $token] = Tokens::signAccess($regularUser, 'app', 'dev-1');

        $res = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/reports/export/users/preview');
        $res->assertStatus(403);

        $adminUser = DB::table('users')->where('id', $this->adminId)->first();
        ['token' => $adminToken] = Tokens::signAccess($adminUser, 'app');

        $invalidRes = $this->withHeader('Authorization', "Bearer $adminToken")
            ->getJson('/api/v1/reports/export/attendance/preview?status=' . str_repeat('a', 50));
        $invalidRes->assertStatus(422);

        $okPreview = $this->withHeader('Authorization', "Bearer $adminToken")
            ->getJson('/api/v1/reports/export/attendance/preview?department_id=' . $this->depChoirId);
        $okPreview->assertStatus(200)
            ->assertJsonPath('data.matching_records', 1);
    }

    public function test_calculated_summaries_and_totals_exclude_filtered_out_records(): void
    {
        // 1. Users: date range must also filter by_status summary (not just members table)
        $octOnly = ReportExport::build($this->adminAuth, 'users', [
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]);
        $summaryMap = [];
        foreach ($octOnly['summary'] as [$k, $v]) {
            $summaryMap[$k] = $v;
        }
        $this->assertSame(1, $summaryMap['Matching members']);
        $this->assertSame(1, $summaryMap['Accounts: active'] ?? 0);
        $this->assertArrayNotHasKey('Accounts: pending', $summaryMap);

        // 2. Attendance: summary counts match filtered department only
        $attSummary = [];
        $attSpec = ReportExport::build($this->adminAuth, 'attendance', [
            'department_id' => $this->depChoirId,
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]);
        foreach ($attSpec['summary'] as [$k, $v]) {
            $attSummary[$k] = $v;
        }
        $this->assertSame(1, $attSummary['Total Attendance Records']);
        $this->assertSame(1, $attSummary['Present']);
        $this->assertSame(0, $attSummary['Absent']);

        // 3. Inventory: valuation_total and tracked assets respect category & department filters
        DB::table('item_categories')->insert([
            ['key' => 'sound', 'name' => 'Sound', 'name_en' => 'Sound', 'sort_order' => 1, 'is_active' => true],
            ['key' => 'furniture', 'name' => 'Furniture', 'name_en' => 'Furniture', 'sort_order' => 2, 'is_active' => true],
        ]);
        $sndId = DB::table('items')->insertGetId([
            'code' => 'SND-10', 'name' => 'Speaker', 'category' => 'sound', 'kind' => 'physical',
            'tracking_mode' => 'serialized', 'quantity' => 2, 'available_quantity' => 2, 'min_stock_level' => 1,
            'purchase_cost' => 1500.00, 'status' => 'active', 'department_id' => $this->depChoirId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $furnId = DB::table('items')->insertGetId([
            'code' => 'FRN-10', 'name' => 'Bench', 'category' => 'furniture', 'kind' => 'physical',
            'tracking_mode' => 'serialized', 'quantity' => 4, 'available_quantity' => 4, 'min_stock_level' => 1,
            'purchase_cost' => 500.00, 'status' => 'active', 'department_id' => $this->depEduId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('inventory_assets')->insert([
            ['item_id' => $sndId, 'asset_code' => 'AST-S1', 'status' => 'available', 'condition' => 'good', 'department_id' => $this->depChoirId, 'created_at' => now(), 'updated_at' => now()],
            ['item_id' => $furnId, 'asset_code' => 'AST-F1', 'status' => 'available', 'condition' => 'good', 'department_id' => $this->depEduId, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $invSpec = ReportExport::build($this->adminAuth, 'inventory', [
            'department_id' => $this->depChoirId,
            'category' => 'sound',
        ]);
        $invMap = [];
        foreach ($invSpec['summary'] as [$k, $v]) {
            $invMap[$k] = $v;
        }
        $this->assertSame(1, $invMap['Total Items']);
        $this->assertSame(1, $invMap['Tracked Assets']);
        $this->assertEquals(3000.0, $invMap['Estimated Valuation (ETB)']);
        $this->assertCount(1, $invSpec['tables'][1]['rows']);
        $this->assertSame('AST-S1', $invSpec['tables'][1]['rows'][0][0]);

        // Empty inventory filter produces 0 valuation and 0 rows
        $invEmpty = ReportExport::build($this->adminAuth, 'inventory', ['category' => 'nonexistent']);
        $invEmptyMap = [];
        foreach ($invEmpty['summary'] as [$k, $v]) {
            $invEmptyMap[$k] = $v;
        }
        $this->assertSame(0, $invEmptyMap['Total Items']);
        $this->assertSame(0, $invEmptyMap['Tracked Assets']);
        $this->assertEquals(0.0, $invEmptyMap['Estimated Valuation (ETB)']);
    }

    public function test_education_activity_empty_class_does_not_fallback_to_all_courses(): void
    {
        Schema::create('edu_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->unsignedBigInteger('term_id')->nullable();
        });
        Schema::create('edu_courses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('name');
        });
        Schema::create('edu_lessons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
            $table->string('status')->default('published');
            $table->boolean('is_mandatory')->default(true);
        });
        Schema::create('edu_units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subject_id');
        });
        Schema::create('edu_lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lesson_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('completed_at')->nullable();
        });
        Schema::create('edu_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
        });
        Schema::create('edu_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assignment_id');
        });
        Schema::create('edu_quizzes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
        });
        Schema::create('edu_quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quiz_id');
        });
        Schema::create('edu_certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->string('status')->default('valid');
        });

        $cId = DB::table('edu_classes')->insertGetId(['name' => 'Grade 1', 'academic_year_id' => 1]);
        DB::table('edu_courses')->insert(['class_id' => $cId, 'name' => 'Dogma']);

        $emptyAct = ReportExport::build($this->adminAuth, 'education-activity', ['academic_year_id' => 999]);
        $actMap = [];
        foreach ($emptyAct['summary'] as [$k, $v]) {
            $actMap[$k] = $v;
        }
        $this->assertSame(0, $actMap['Classes evaluated']);
        $this->assertSame(0, $actMap['Courses evaluated']);
        $this->assertSame(0, $actMap['Lesson opens']);
    }
}
