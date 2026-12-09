<?php

namespace Tests\Unit;

use App\Mz\Auth\AuthContext;
use App\Mz\Auth\Tokens;
use App\Mz\Services\EduLearning;
use App\Mz\Services\EduScores;
use App\Mz\Services\Library;
use App\Mz\Services\LibraryCirculation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MasterLaunchAuditRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('roles', function (Blueprint $t) {
            $t->increments('id');
            $t->string('slug')->unique();
            $t->string('name');
            $t->integer('level')->default(10);
            $t->boolean('is_system')->default(false);
            $t->boolean('is_hidden')->default(false);
            $t->boolean('is_active')->default(true);
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->increments('id');
            $t->string('key')->unique();
        });
        Schema::create('role_permissions', function (Blueprint $t) {
            $t->unsignedInteger('role_id');
            $t->unsignedInteger('permission_id');
        });
        Schema::create('user_permissions', function (Blueprint $t) {
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('permission_id');
        });
        Schema::create('departments', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('name_en')->nullable();
            $t->boolean('is_active')->default(true);
        });
        Schema::create('department_admins', function (Blueprint $t) {
            $t->unsignedInteger('department_id');
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('role_id')->nullable();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('full_name');
            $t->string('phone')->unique();
            $t->string('account_type')->default('user');
            $t->unsignedInteger('role_id')->nullable();
            $t->string('status')->default('active');
            $t->string('member_group')->default('youth_adult');
            $t->integer('member_no')->nullable();
            $t->integer('token_version')->default(1);
            $t->string('device_id')->nullable();
            $t->boolean('must_change_password')->default(false);
            $t->dateTime('deleted_at')->nullable();
        });
        Schema::create('user_departments', function (Blueprint $t) {
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('department_id');
            $t->unsignedInteger('role_id')->nullable();
        });
        Schema::create('user_department_permissions', function (Blueprint $t) {
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('department_id');
            $t->unsignedInteger('permission_id');
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('actor_id')->nullable();
            $t->string('action');
            $t->string('entity_type')->nullable();
            $t->unsignedInteger('entity_id')->nullable();
            $t->text('details')->nullable();
            $t->text('metadata')->nullable();
            $t->string('ip')->nullable();
            $t->string('user_agent')->nullable();
            $t->boolean('is_hidden')->default(false);
            $t->dateTime('created_at')->useCurrent();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
            $t->unsignedInteger('updated_by')->nullable();
            $t->dateTime('updated_at')->nullable();
        });
        Schema::create('items', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('author')->nullable();
            $t->string('code')->nullable();
            $t->integer('quantity')->default(10);
            $t->integer('available_quantity')->default(10);
            $t->dateTime('deleted_at')->nullable();
        });
        Schema::create('revoked_access_tokens', function (Blueprint $t) {
            $t->string('jti')->primary();
            $t->dateTime('expires_at')->nullable();
        });
        Schema::create('refresh_tokens', function (Blueprint $t) {
            $t->increments('id');
            $t->string('family_id')->nullable();
            $t->dateTime('revoked_at')->nullable();
        });
        Schema::create('books', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('subtitle')->nullable();
            $t->string('author')->nullable();
            $t->string('publisher')->nullable();
            $t->integer('publication_year')->nullable();
            $t->string('language')->default('am');
            $t->string('description')->nullable();
            $t->string('code')->unique();
            $t->string('category')->default('books');
            $t->unsignedInteger('library_category_id')->nullable();
            $t->string('kind')->default('physical');
            $t->string('status')->default('active');
            $t->integer('quantity')->default(1);
            $t->integer('available_quantity')->default(1);
            $t->string('condition')->nullable();
            $t->string('location')->nullable();
            $t->string('notes')->nullable();
            $t->string('domain')->default('timhirt');
            $t->unsignedInteger('created_by')->nullable();
            $t->unsignedInteger('updated_by')->nullable();
            $t->dateTime('created_at')->useCurrent();
            $t->dateTime('updated_at')->useCurrent();
            $t->dateTime('deleted_at')->nullable();
        });
        Schema::create('library_categories', function (Blueprint $t) {
            $t->increments('id');
            $t->string('code')->default('GEN');
            $t->string('name');
        });
        Schema::create('library_copies', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('item_id');
            $t->integer('copy_no');
            $t->string('copy_code')->unique();
            $t->string('condition')->default('good');
            $t->string('location')->nullable();
            $t->string('status')->default('available');
            $t->dateTime('created_at')->useCurrent();
            $t->dateTime('updated_at')->useCurrent();
        });
        Schema::create('library_loans', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('copy_id');
            $t->unsignedInteger('user_id');
            $t->dateTime('checked_out_at')->nullable();
            $t->date('due_on')->nullable();
            $t->string('condition_out')->nullable();
            $t->unsignedInteger('issued_by')->nullable();
            $t->string('signature_path')->nullable();
            $t->string('sha256')->nullable();
            $t->text('notes')->nullable();
            $t->string('status')->default('active');
            $t->dateTime('created_at')->useCurrent();
            $t->dateTime('updated_at')->useCurrent();
        });
        Schema::create('library_favorites', function (Blueprint $t) {
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('item_id');
        });
        Schema::create('library_progress', function (Blueprint $t) {
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('item_id');
            $t->integer('page')->default(1);
            $t->integer('page_count')->nullable();
            $t->integer('audio_position_ms')->default(0);
        });
        Schema::create('library_requests', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('item_id');
            $t->string('status')->default('pending');
        });
        Schema::create('edu_lesson_progress', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('lesson_id');
            $t->dateTime('completed_at')->nullable();
        });
        Schema::create('edu_units', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('subject_id');
            $t->string('title');
            $t->string('title_en')->nullable();
            $t->string('description')->nullable();
        });
        Schema::create('edu_academic_years', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
        });
        Schema::create('edu_terms', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
        });
        Schema::create('edu_classes', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('academic_year_id')->nullable();
            $t->unsignedInteger('term_id')->nullable();
            $t->string('name');
            $t->string('term')->nullable();
            $t->string('status')->default('active');
        });
        Schema::create('edu_course_enrollments', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('course_id');
            $t->unsignedInteger('user_id');
            $t->string('status')->default('enrolled');
        });
        Schema::create('edu_enrollments', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('class_id');
            $t->unsignedInteger('user_id');
            $t->string('status')->default('active');
        });
        Schema::create('edu_courses', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('class_id')->nullable();
            $t->unsignedInteger('subject_id')->nullable();
            $t->string('name');
            $t->string('code')->nullable();
            $t->string('description')->nullable();
            $t->unsignedInteger('teacher_user_id')->nullable();
        });
        Schema::create('edu_course_outcomes', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('course_id');
            $t->unsignedInteger('user_id');
            $t->decimal('percent', 5, 2)->nullable();
            $t->string('result')->nullable();
            $t->string('status')->default('finalized');
        });
        Schema::create('edu_quizzes', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('course_id')->nullable();
            $t->unsignedInteger('lesson_id')->nullable();
            $t->string('title');
            $t->string('title_en')->nullable();
            $t->string('status')->default('published');
            $t->decimal('max_score', 6, 2)->nullable();
            $t->string('review_policy')->default('immediate');
            $t->dateTime('results_release_at')->nullable();
        });
        Schema::create('edu_quiz_questions', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('quiz_id');
            $t->decimal('points', 6, 2)->default(1);
        });
        Schema::create('edu_quiz_attempts', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('quiz_id');
            $t->unsignedInteger('user_id');
            $t->integer('attempt_no')->default(1);
            $t->string('status')->default('graded');
            $t->decimal('auto_score', 6, 2)->default(0);
            $t->decimal('manual_score', 6, 2)->default(0);
            $t->decimal('max_score', 6, 2)->default(1);
            $t->boolean('needs_grading')->default(false);
            $t->text('question_ids')->nullable();
            $t->dateTime('started_at')->nullable();
            $t->dateTime('submitted_at')->nullable();
            $t->dateTime('expires_at')->nullable();
        });
        Schema::create('edu_quiz_answers', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('attempt_id');
            $t->unsignedInteger('question_id');
            $t->boolean('is_correct')->default(false);
            $t->text('feedback')->nullable();
        });
        Schema::create('edu_categories', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('name_en')->nullable();
            $t->boolean('is_active')->default(true);
        });
        Schema::create('edu_subjects', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('category_id')->nullable();
            $t->string('name');
            $t->string('name_en')->nullable();
            $t->string('description')->nullable();
            $t->string('visibility')->default('public');
            $t->integer('sort_order')->default(0);
            $t->string('status')->default('published');
        });
        Schema::create('edu_lessons', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('subject_id')->nullable();
            $t->unsignedInteger('unit_id')->nullable();
            $t->string('title');
            $t->string('summary')->nullable();
            $t->string('objectives')->nullable();
            $t->string('scripture_refs')->nullable();
            $t->integer('sort_order')->default(0);
            $t->string('status')->default('published');
        });
        Schema::create('edu_lesson_materials', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('lesson_id')->nullable();
            $t->string('title');
            $t->string('original_name')->nullable();
            $t->string('kind')->default('pdf');
            $t->string('mime')->nullable();
        });
        Schema::create('edu_materials', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('lesson_id')->nullable();
            $t->string('title');
        });
        Schema::create('edu_magazines', function (Blueprint $t) {
            $t->increments('id');
            $t->string('title');
            $t->string('description')->nullable();
            $t->string('issue_number')->nullable();
            $t->string('cover_image')->nullable();
            $t->string('pdf_path')->nullable();
            $t->string('status')->default('published');
        });
        Schema::create('edu_assignments', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('course_id')->nullable();
            $t->unsignedInteger('class_id')->nullable();
            $t->string('title');
            $t->string('status')->default('published');
        });

        DB::table('roles')->insert(['id' => 1, 'slug' => 'superadmin', 'name' => 'Super Admin', 'level' => 100]);
        DB::table('users')->insert([
            ['id' => 1, 'full_name' => 'Admin', 'phone' => '+251900000001', 'account_type' => 'admin', 'role_id' => 1, 'device_id' => null],
            ['id' => 2, 'full_name' => 'Student', 'phone' => '+251900000002', 'account_type' => 'user', 'role_id' => null, 'device_id' => 'dev-1'],
        ]);
    }

    public function test_pdf_and_media_migration_routes_require_auth_and_admin(): void
    {
        $this->getJson('/api/v1/pdf/document/book/1/pages')->assertStatus(401);
        $this->getJson('/api/v1/pdf/page/1')->assertStatus(401);
        $this->postJson('/api/v1/pdf/document/book/1/render')->assertStatus(401);
        $this->getJson('/api/v1/admin/media-migration/summary')->assertStatus(401);

        $token = Tokens::signAccess((object) [
            'id' => 2,
            'account_type' => 'user',
            'token_version' => 1,
        ], 'app', 'dev-1', null)['token'];

        $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/admin/media-migration/summary')
            ->assertStatus(403);
        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/pdf/document/book/1/render')
            ->assertStatus(403);
    }

    public function test_library_delete_copy_does_not_corrupt_general_items_table(): void
    {
        DB::table('items')->insert(['id' => 1, 'name' => 'ልብሰ ስብሐት', 'quantity' => 10, 'available_quantity' => 10]);
        $actx = ['actorId' => 1, 'auth' => AuthContext::load(1), 'ip' => '127.0.0.1', 'userAgent' => 'Test'];
        $book = Library::savePhysicalBook($actx, ['name' => 'Book 1', 'quantity' => 0]);
        $copy = LibraryCirculation::addCopy($actx, (int) $book['id'], []);
        LibraryCirculation::deleteCopy($actx, (int) $copy['id']);

        $item = DB::table('items')->where('id', 1)->first();
        $this->assertSame(10, (int) $item->quantity);
        $this->assertSame(10, (int) $item->available_quantity);
    }

    public function test_quiz_score_percent_computes_1_of_1_and_3_of_6_correctly(): void
    {
        DB::table('edu_courses')->insert(['id' => 1, 'name' => 'Course 1']);
        DB::table('edu_quizzes')->insert([
            ['id' => 1, 'course_id' => 1, 'title' => 'Q 1/1', 'max_score' => 100, 'status' => 'published'],
            ['id' => 2, 'course_id' => 1, 'title' => 'Q 3/6', 'max_score' => 100, 'status' => 'published'],
        ]);
        DB::table('edu_quiz_attempts')->insert([
            ['quiz_id' => 1, 'user_id' => 2, 'attempt_no' => 1, 'status' => 'graded', 'auto_score' => 1, 'manual_score' => 0, 'max_score' => 1],
            ['quiz_id' => 2, 'user_id' => 2, 'attempt_no' => 1, 'status' => 'graded', 'auto_score' => 3, 'manual_score' => 0, 'max_score' => 6],
        ]);

        $res = EduScores::forStudent(AuthContext::load(2), 2);
        $byQuiz = collect($res['quiz_attempts'])->keyBy('quiz_id');
        $this->assertEquals(100.0, (float) $byQuiz[1]['score_percent']);
        $this->assertEquals(50.0, (float) $byQuiz[2]['score_percent']);
    }

    public function test_edu_learning_search_queries_books_name_without_error(): void
    {
        DB::table('books')->insert(['name' => 'Gospel of John', 'author' => 'St. John', 'code' => 'BK-001']);
        $res = EduLearning::search(AuthContext::load(1), 'Gospel');
        $this->assertCount(1, $res['books']);
        $this->assertSame('Gospel of John', $res['books'][0]->title);
    }
}
