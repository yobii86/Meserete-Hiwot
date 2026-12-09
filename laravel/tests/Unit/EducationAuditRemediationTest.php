<?php

namespace Tests\Unit;

use App\Mz\Auth\AuthContext;
use App\Mz\Services\AcademicGradingEngine;
use App\Mz\Services\Edu;
use App\Mz\Services\EduCertificates;
use App\Mz\Services\EduDashboard;
use App\Mz\Services\EduMagazines;
use App\Mz\Services\EduQuizzes;
use App\Mz\Services\EduReportCard;
use App\Mz\Services\EduScores;
use App\Mz\Services\EduTeachers;
use App\Mz\Services\Selections;
use App\Mz\Support\ApiError;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EducationAuditRemediationTest extends TestCase
{
    private AuthContext $superAdmin;
    private AuthContext $eduAdmin;
    private AuthContext $libraryAdmin;
    private AuthContext $teacher;
    private AuthContext $studentA;
    private AuthContext $studentB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchema();

        $this->superAdmin = $this->makeAuth(1, 'Super Admin', [], isSystem: true, isAdmin: true);
        $this->eduAdmin = $this->makeAuth(2, 'Edu Admin', ['education.manage' => true, 'education.certify' => true, 'education.reports' => true], isAdmin: true);
        $this->libraryAdmin = $this->makeAuth(3, 'Library Admin', ['library.circulate' => true], isAdmin: true);
        $this->teacher = $this->makeAuth(4, 'Course Teacher', []);
        $this->studentA = $this->makeAuth(10, 'Student A', []);
        $this->studentB = $this->makeAuth(11, 'Student B', []);
    }

    private function makeAuth(int $id, string $name, array $perms, bool $isSystem = false, bool $isAdmin = false): AuthContext
    {
        $a = new AuthContext();
        $a->id = $id;
        $a->fullName = $name;
        $a->status = 'active';
        $a->accountType = $isSystem ? 'system' : ($isAdmin ? 'admin' : 'user');
        $a->tokenVersion = 1;
        $a->mustChangePassword = false;
        $a->isAdmin = $isAdmin;
        $a->isSystem = $isSystem;
        $a->isMemberStaff = $isAdmin && ! $isSystem;
        $a->level = $isSystem ? 100 : ($isAdmin ? 50 : 10);
        $a->permissions = $perms;
        return $a;
    }

    private function setUpSchema(): void
    {
        Schema::create('users', function ($t) {
            $t->id();
            $t->string('full_name');
            $t->string('phone')->nullable();
            $t->string('member_no')->nullable();
            $t->string('member_group')->nullable();
            $t->string('status')->default('active');
            $t->string('membership_status')->default('active');
            $t->string('account_type')->default('user');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('settings', function ($t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
        Schema::create('audit_logs', function ($t) {
            $t->id();
            $t->integer('actor_id')->nullable();
            $t->string('actor_type')->nullable();
            $t->boolean('is_hidden')->default(false);
            $t->string('action');
            $t->string('entity_type')->nullable();
            $t->integer('entity_id')->nullable();
            $t->text('metadata')->nullable();
            $t->string('ip')->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('edu_classes', function ($t) {
            $t->id();
            $t->string('name');
            $t->string('status')->default('active');
            $t->integer('academic_year_id')->nullable();
            $t->integer('term_id')->nullable();
            $t->integer('level_id')->nullable();
        });
        Schema::create('edu_courses', function ($t) {
            $t->id();
            $t->integer('class_id');
            $t->integer('subject_id')->nullable();
            $t->string('name');
            $t->integer('teacher_user_id')->nullable();
            $t->string('mode')->default('physical');
            $t->string('status')->default('active');
        });
        Schema::create('edu_course_teachers', function ($t) {
            $t->id();
            $t->integer('course_id');
            $t->integer('user_id');
            $t->string('status')->default('active');
        });
        Schema::create('edu_enrollments', function ($t) {
            $t->id();
            $t->integer('class_id');
            $t->integer('user_id');
            $t->string('status')->default('active');
            $t->string('program')->default('regular');
        });
        Schema::create('edu_course_enrollments', function ($t) {
            $t->id();
            $t->integer('user_id');
            $t->integer('course_id');
            $t->string('status')->default('added');
        });
        Schema::create('edu_class_staff', function ($t) {
            $t->integer('class_id');
            $t->integer('user_id');
            $t->string('role')->default('attendance_taker');
        });
        Schema::create('edu_assessments', function ($t) {
            $t->id();
            $t->integer('course_id');
            $t->string('title');
            $t->decimal('max_score', 8, 2)->default(100);
            $t->decimal('weight', 8, 2)->default(100);
            $t->string('held_on')->nullable();
            $t->string('status')->default('published');
            $t->timestamps();
        });
        Schema::create('edu_scores', function ($t) {
            $t->integer('assessment_id');
            $t->integer('user_id');
            $t->integer('attempt')->default(1);
            $t->decimal('score', 8, 2)->nullable();
            $t->string('status')->default('draft');
        });
        Schema::create('edu_course_outcomes', function ($t) {
            $t->id();
            $t->integer('course_id');
            $t->integer('user_id');
            $t->decimal('percent', 8, 2)->default(0);
            $t->decimal('pass_mark', 8, 2)->default(50);
            $t->string('result')->default('passed');
            $t->string('status')->default('finalized');
            $t->integer('counts_for_progression')->default(1);
        });
        Schema::create('edu_certificates', function ($t) {
            $t->id();
            $t->integer('user_id');
            $t->integer('course_id');
            $t->integer('outcome_id');
            $t->string('number')->unique();
            $t->string('verify_code')->unique();
            $t->string('status')->default('valid');
            $t->integer('issued_by');
            $t->timestamp('issued_at')->nullable();
            $t->text('snapshot')->nullable();
        });
        Schema::create('edu_quizzes', function ($t) {
            $t->id();
            $t->integer('course_id')->nullable();
            $t->integer('assessment_id')->nullable();
            $t->integer('lesson_id')->nullable();
            $t->integer('magazine_id')->nullable();
            $t->string('title');
            $t->string('kind')->default('quiz');
            $t->string('status')->default('draft');
            $t->integer('counts_toward_result')->default(0);
            $t->integer('time_limit_minutes')->nullable();
            $t->string('opens_at')->nullable();
            $t->string('closes_at')->nullable();
            $t->string('results_release_at')->nullable();
            $t->integer('created_by')->nullable();
            $t->integer('shuffle')->default(0);
            $t->integer('max_attempts')->default(1);
        });
        Schema::create('edu_quiz_questions', function ($t) {
            $t->id();
            $t->integer('quiz_id')->nullable();
            $t->integer('bank_id')->nullable();
            $t->decimal('points', 8, 2)->default(1);
            $t->integer('sort_order')->default(1);
        });
        Schema::create('edu_quiz_draws', function ($t) {
            $t->id();
            $t->integer('quiz_id');
            $t->integer('bank_id');
            $t->integer('count')->default(0);
            $t->decimal('points_each', 8, 2)->default(1);
        });
        Schema::create('payments', function ($t) {
            $t->id();
            $t->integer('user_id');
            $t->string('period');
            $t->string('status');
            $t->integer('verified_by')->nullable();
        });
        Schema::create('departments', function ($t) {
            $t->id();
            $t->string('name');
            $t->string('name_en')->nullable();
        });
        Schema::create('user_departments', function ($t) {
            $t->integer('user_id');
            $t->integer('department_id');
        });
        Schema::create('department_participation', function ($t) {
            $t->id();
            $t->integer('department_id')->default(1);
            $t->integer('user_id');
            $t->string('period');
            $t->decimal('score', 8, 2)->default(0);
            $t->string('note')->nullable();
            $t->integer('recorded_by')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('edu_quiz_attempts', function ($t) {
            $t->id();
            $t->integer('quiz_id');
            $t->integer('user_id');
            $t->integer('attempt_no')->default(1);
            $t->string('status')->default('submitted');
        });
        Schema::create('edu_schedule', function ($t) {
            $t->id();
            $t->integer('class_id');
            $t->integer('course_id')->nullable();
            $t->integer('weekday')->default(0);
            $t->string('frequency')->default('weekly');
        });
        Schema::create('edu_attendance', function ($t) {
            $t->id();
            $t->integer('class_id');
            $t->integer('user_id');
            $t->string('session_date');
            $t->string('status');
        });
        Schema::create('attendance', function ($t) {
            $t->id();
            $t->integer('program_id');
            $t->integer('user_id');
            $t->string('occurrence_date');
            $t->string('status');
            $t->string('attended_at')->nullable();
            $t->integer('elapsed_seconds')->nullable();
            $t->integer('recorded_by')->nullable();
        });
        Schema::create('attendance_edu_classes', function ($t) {
            $t->integer('attendance_id');
            $t->integer('class_id');
        });
        Schema::create('program_edu_classes', function ($t) {
            $t->integer('program_id');
            $t->integer('class_id');
        });
        Schema::create('attendance_sessions', function ($t) {
            $t->id();
            $t->integer('program_id');
            $t->string('occurrence_date');
            $t->string('status');
        });
        Schema::create('holiday_selections', function ($t) {
            $t->id();
            $t->string('name');
            $t->string('from_date');
            $t->string('to_date');
            $t->string('status')->default('open');
            $t->text('config')->nullable();
            $t->integer('is_published')->default(0);
            $t->integer('created_by')->nullable();
            $t->integer('finalized_by')->nullable();
        });
        Schema::create('program_categories', function ($t) {
            $t->id();
            $t->string('name');
            $t->string('name_en')->nullable();
            $t->string('color')->nullable();
        });
        Schema::create('programs', function ($t) {
            $t->id();
            $t->string('name');
            $t->integer('category_id')->nullable();
            $t->string('status')->default('published');
            $t->integer('requires_attendance')->default(1);
            $t->string('audience')->default('all');
            $t->string('member_groups')->nullable();
            $t->string('starts_at')->nullable();
            $t->string('ends_at')->nullable();
            $t->string('recurrence')->default('none');
            $t->string('recurrence_until')->nullable();
        });
        Schema::create('program_overrides', function ($t) {
            $t->id();
            $t->integer('program_id');
            $t->string('occurrence_date');
            $t->string('action');
            $t->string('reason')->nullable();
        });
        Schema::create('program_participants', function ($t) {
            $t->id();
            $t->integer('program_id');
            $t->integer('user_id');
            $t->string('status')->default('registered');
        });
        Schema::create('permission_requests', function ($t) {
            $t->id();
            $t->integer('user_id');
            $t->integer('program_id');
            $t->string('occurrence_date');
            $t->string('status')->default('pending');
            $t->text('reason')->nullable();
            $t->text('review_note')->nullable();
            $t->text('cancel_reason')->nullable();
        });
        Schema::create('selection_results', function ($t) {
            $t->id();
            $t->integer('selection_id');
            $t->integer('user_id');
            $t->integer('qualified')->default(0);
            $t->decimal('total', 8, 2)->default(0);
            $t->text('components')->nullable();
            $t->string('override')->nullable();
            $t->text('override_reason')->nullable();
            $t->integer('overridden_by')->nullable();
            $t->timestamp('overridden_at')->nullable();
            $t->string('service_category')->nullable();
            $t->timestamps();
        });
        Schema::create('selection_exam_scores', function ($t) {
            $t->id();
            $t->integer('selection_id');
            $t->integer('user_id');
            $t->decimal('score', 8, 2);
            $t->decimal('max_score', 8, 2)->default(100);
            $t->string('source')->default('manual');
            $t->string('reason');
            $t->integer('entered_by');
            $t->integer('updated_by')->nullable();
            $t->timestamps();
        });

        DB::table('users')->insert([
            ['id' => 1, 'full_name' => 'Super Admin', 'member_no' => '1', 'member_group' => 'youth_adult', 'created_at' => '2026-01-01 00:00:00'],
            ['id' => 2, 'full_name' => 'Edu Admin', 'member_no' => '2', 'member_group' => 'youth_adult', 'created_at' => '2026-01-01 00:00:00'],
            ['id' => 3, 'full_name' => 'Library Admin', 'member_no' => '3', 'member_group' => 'youth_adult', 'created_at' => '2026-01-01 00:00:00'],
            ['id' => 4, 'full_name' => 'Course Teacher', 'member_no' => '4', 'member_group' => 'youth_adult', 'created_at' => '2026-01-01 00:00:00'],
            ['id' => 10, 'full_name' => 'Student A', 'member_no' => '10', 'member_group' => 'youth_adult', 'created_at' => '2026-01-01 00:00:00'],
            ['id' => 11, 'full_name' => 'Student B', 'member_no' => '11', 'member_group' => 'youth_adult', 'created_at' => '2026-01-01 00:00:00'],
        ]);
        DB::table('edu_classes')->insert(['id' => 1, 'name' => 'Grade 7']);
        DB::table('edu_courses')->insert(['id' => 1, 'class_id' => 1, 'name' => 'Theology', 'teacher_user_id' => 4]);
        DB::table('edu_course_teachers')->insert(['course_id' => 1, 'user_id' => 4, 'status' => 'active']);
        DB::table('edu_enrollments')->insert(['class_id' => 1, 'user_id' => 10, 'status' => 'active']);
        DB::table('edu_course_outcomes')->insert(['id' => 1, 'course_id' => 1, 'user_id' => 10, 'percent' => 88, 'result' => 'passed', 'status' => 'finalized', 'counts_for_progression' => 1]);
        DB::table('edu_certificates')->insert([
            'id' => 1, 'user_id' => 10, 'course_id' => 1, 'outcome_id' => 1,
            'number' => 'CERT-001', 'verify_code' => 'VERIFY-001', 'status' => 'valid',
            'issued_by' => 2, 'snapshot' => json_encode(['student_name' => 'Student A', 'course_name' => 'Theology', 'score_percent' => 88]),
        ]);
        DB::table('edu_quizzes')->insert(['id' => 1, 'course_id' => 1, 'title' => 'Draft Quiz', 'status' => 'draft', 'created_by' => 4]);
    }

    public function test_rem_sec_001_certificate_idors_are_blocked(): void
    {
        // Student B cannot download Student A's certificate PDF
        $this->expectException(ApiError::class);
        try {
            EduCertificates::renderPdf($this->studentB, 1);
            $this->fail('Expected FORBIDDEN on renderPdf');
        } catch (ApiError $e) {
            $this->assertSame(403, $e->status);
        }

        // Student B cannot list Student A's certificates
        try {
            EduCertificates::list($this->studentB, null, 10);
            $this->fail('Expected FORBIDDEN on list');
        } catch (ApiError $e) {
            $this->assertSame(403, $e->status);
        }

        // Student B cannot view course certificate eligibility
        EduCertificates::eligible($this->studentB, 1);
    }

    public function test_rem_sec_002_admin_quizzes_and_prerequisites_block_students(): void
    {
        try {
            EduQuizzes::allAdminQuizzes($this->studentA);
            $this->fail('Expected FORBIDDEN for student on allAdminQuizzes');
        } catch (ApiError $e) {
            $this->assertSame(403, $e->status);
        }

        try {
            EduQuizzes::checkPrerequisites($this->studentA, 1);
            $this->fail('Expected FORBIDDEN for student on checkPrerequisites');
        } catch (ApiError $e) {
            $this->assertSame(403, $e->status);
        }

        // Teacher of course 1 CAN access both
        $list = EduQuizzes::allAdminQuizzes($this->teacher);
        $this->assertCount(1, $list);
        $pre = EduQuizzes::checkPrerequisites($this->teacher, 1);
        $this->assertSame(1, $pre['quiz_id']);
    }

    public function test_rem_sec_003_library_admin_cannot_access_education_scores_or_magazines(): void
    {
        $this->assertFalse(EduMagazines::canManage($this->libraryAdmin));
        $this->assertTrue(EduMagazines::canManage($this->eduAdmin));

        try {
            EduScores::forPeriod($this->libraryAdmin);
            $this->fail('Expected FORBIDDEN for libraryAdmin on EduScores::forPeriod');
        } catch (ApiError $e) {
            $this->assertSame(403, $e->status);
        }

        try {
            EduReportCard::generateData($this->libraryAdmin, 10);
            $this->fail('Expected FORBIDDEN for libraryAdmin on EduReportCard');
        } catch (ApiError $e) {
            $this->assertSame(403, $e->status);
        }
    }

    public function test_rem_api_001_edu_teachers_course_helpers_work(): void
    {
        $this->assertSame([1], EduTeachers::myCourseIds(4));
        $this->assertSame([1], EduTeachers::myActiveCourses(4));
        $this->assertSame([], EduTeachers::myActiveCourses(10));
    }

    public function test_rem_edu_004_academic_grading_engine_and_retake_policy(): void
    {
        DB::table('edu_assessments')->insert([
            ['id' => 1, 'course_id' => 1, 'title' => 'Midterm', 'max_score' => 40, 'weight' => 40, 'status' => 'published'],
            ['id' => 2, 'course_id' => 1, 'title' => 'Final', 'max_score' => 60, 'weight' => 60, 'status' => 'published'],
        ]);
        DB::table('edu_scores')->insert([
            ['assessment_id' => 1, 'user_id' => 10, 'attempt' => 1, 'score' => 30, 'status' => 'published'], // 30/40 * 40 = 30
            ['assessment_id' => 2, 'user_id' => 10, 'attempt' => 1, 'score' => 45, 'status' => 'approved'], // unpublished!
        ]);

        $assessments = DB::table('edu_assessments')->where('course_id', 1)->get();
        // Published-only returns incomplete when Final is only 'approved'
        $inc = AcademicGradingEngine::calculateCourseOutcome(1, 10, 1, $assessments, 100.0, 50.0, publishedOnly: true, missingPolicy: 'incomplete');
        $this->assertSame('incomplete', $inc['result']);

        // Publish Final (45/60 * 60 = 45 -> total 75%)
        DB::table('edu_scores')->where('assessment_id', 2)->update(['status' => 'published']);
        $ok = AcademicGradingEngine::calculateCourseOutcome(1, 10, 1, $assessments, 100.0, 50.0, publishedOnly: true, missingPolicy: 'incomplete');
        $this->assertSame(75.0, $ok['percent']);
        $this->assertSame('passed', $ok['result']);

        // Retake policy configurability
        $o1 = (object) ['status' => 'finalized', 'percent' => 45.0, 'counts_for_progression' => 1];
        $o2 = (object) ['status' => 'finalized', 'percent' => 82.0, 'counts_for_progression' => 0];
        $this->assertSame(45.0, AcademicGradingEngine::resolveEffectiveOutcome([$o1, $o2], AcademicGradingEngine::RETAKE_MANUAL)->percent);
        $this->assertSame(82.0, AcademicGradingEngine::resolveEffectiveOutcome([$o1, $o2], AcademicGradingEngine::RETAKE_HIGHEST)->percent);
    }

    public function test_rem_att_001_edu_attendance_summary_merges_post_cutover_late_to_present(): void
    {
        DB::table('settings')->insert(['key' => 'edu.attendance_cutover', 'value' => json_encode('2026-10-20')]);
        DB::table('attendance')->insert([
            ['id' => 1, 'program_id' => 1, 'user_id' => 10, 'occurrence_date' => '2026-10-25', 'status' => 'present'],
            ['id' => 2, 'program_id' => 1, 'user_id' => 10, 'occurrence_date' => '2026-11-01', 'status' => 'late'],
        ]);
        DB::table('attendance_edu_classes')->insert([
            ['attendance_id' => 1, 'class_id' => 1],
            ['attendance_id' => 2, 'class_id' => 1],
        ]);

        $summary = Edu::attendanceSummary(1, 10);
        $this->assertSame(2, $summary['present']);
        $this->assertSame(0, $summary['late']);
        $this->assertEquals(100, $summary['rate']);
    }

    public function test_rem_sel_001_002_003_selection_rules_and_manual_exam_entry(): void
    {
        $this->assertSame(5, Selections::BONUS_MAX);
        $this->assertSame(5, Selections::DEFAULT_CONFIG['bonus']['max']);

        DB::table('holiday_selections')->insert([
            'id' => 1,
            'name' => 'Test Selection',
            'from_date' => '2026-10-01',
            'to_date' => '2026-12-30',
            'status' => 'open',
            'config' => json_encode(['weights' => ['course_attendance' => 0, 'exam' => 100, 'mezmur_attendance' => 0, 'contribution' => 0, 'participation' => 0], 'minimums' => ['exam' => 50], 'total_minimum' => 50]),
        ]);
        DB::table('edu_assessments')->insert(['id' => 1, 'course_id' => 1, 'title' => 'Final', 'max_score' => 100, 'weight' => 100, 'held_on' => '2026-11-01', 'status' => 'published']);
        // Unpublished 'approved' score must NOT be pulled into Selection
        DB::table('edu_scores')->insert(['assessment_id' => 1, 'user_id' => 10, 'attempt' => 1, 'score' => 90, 'status' => 'approved']);

        $sel = DB::table('holiday_selections')->where('id', 1)->first();
        $evalBefore = Selections::evaluate($sel, 10);
        $this->assertNull($evalBefore['components']['exam']['percent']);

        // Unauthorized user cannot enter manual selection exam score
        try {
            Selections::setManualExamScore(['auth' => $this->libraryAdmin], 1, 10, 80, 100, 'Admin override');
            $this->fail('Expected FORBIDDEN for non-edu-admin');
        } catch (ApiError $e) {
            $this->assertSame(403, $e->status);
        }

        // Edu Admin enters manual selection exam score without mutating edu_scores
        Selections::setManualExamScore(['auth' => $this->eduAdmin], 1, 10, 84, 100, 'Official marks pending');
        $evalAfter = Selections::evaluate($sel, 10);
        $this->assertSame(84.0, (float) $evalAfter['components']['exam']['percent']);
        $this->assertSame('manual', $evalAfter['components']['exam']['detail']['source']);
        $this->assertSame(90.0, (float) DB::table('edu_scores')->where(['assessment_id' => 1, 'user_id' => 10])->value('score'));

        // Audit history tracks manual entry
        $history = Selections::manualExamScoreHistory(1, 10);
        $this->assertNotNull($history['current']);
        $this->assertSame(84.0, $history['current']['score']);
        $this->assertCount(1, $history['history']);

        // Official published marks take precedence over manual entry
        DB::table('edu_scores')->where(['assessment_id' => 1, 'user_id' => 10])->update(['status' => 'published']);
        $evalOfficial = Selections::evaluate($sel, 10);
        $this->assertSame(90.0, (float) $evalOfficial['components']['exam']['percent']);
        $this->assertSame('official', $evalOfficial['components']['exam']['detail']['source']);
    }

    public function test_selection_missing_marks_policies_and_bonus_cap(): void
    {
        DB::table('edu_assessments')->insert(['id' => 1, 'course_id' => 1, 'title' => 'Final', 'max_score' => 100, 'weight' => 100, 'held_on' => '2026-11-01', 'status' => 'published']);

        // 1. Missing marks policy: incomplete vs exclude vs zero
        foreach (['incomplete' => null, 'exclude' => null, 'zero' => 0.0] as $policy => $expectedPct) {
            DB::table('holiday_selections')->updateOrInsert(['id' => 2], [
                'name' => "Policy $policy",
                'from_date' => '2026-10-01',
                'to_date' => '2026-12-30',
                'status' => 'open',
                'config' => json_encode([
                    'weights' => ['course_attendance' => 50, 'exam' => 50, 'mezmur_attendance' => 0, 'contribution' => 0, 'participation' => 0],
                    'minimums' => ['exam' => null],
                    'total_minimum' => 0,
                    'exams_required' => true,
                    'education' => ['missing_marks_policy' => $policy],
                ]),
            ]);
            $sel = DB::table('holiday_selections')->where('id', 2)->first();
            $eval = Selections::evaluate($sel, 10);
            if ($expectedPct === null) {
                $this->assertNull($eval['components']['exam']['percent']);
            } else {
                $this->assertSame($expectedPct, (float) $eval['components']['exam']['percent']);
            }
        }

        // 2. Service bonus max 5 enforced in create/config & mezmur_attendance capped at 30
        try {
            Selections::create(['auth' => $this->superAdmin], [
                'name' => 'Bad Bonus',
                'from' => '2026-10-01',
                'to' => '2026-12-30',
                'config' => ['bonus' => ['enabled' => true, 'type' => 'fixed', 'max' => 5, 'points' => 6]],
            ]);
            $this->fail('Expected BONUS_ABOVE_MAX validation error');
        } catch (ApiError $e) {
            $this->assertSame(422, $e->status);
        }

        // Mezmur attendance capped at 30 even with bonus
        DB::table('programs')->insert(['id' => 10, 'name' => 'Mezmur Rehearsal', 'category_id' => 1, 'status' => 'published', 'requires_attendance' => 1, 'audience' => 'all', 'starts_at' => '2026-11-01 09:00:00', 'ends_at' => '2026-11-01 11:00:00', 'recurrence' => 'none']);
        DB::table('attendance')->insert([
            ['id' => 10, 'program_id' => 10, 'user_id' => 10, 'occurrence_date' => '2026-11-01', 'status' => 'present'],
        ]);
        DB::table('program_categories')->insert(['id' => 2, 'name' => 'Service']);
        DB::table('programs')->insert(['id' => 11, 'name' => 'Service Prog', 'category_id' => 2, 'status' => 'published', 'requires_attendance' => 1, 'audience' => 'all', 'starts_at' => '2026-11-02 09:00:00', 'ends_at' => '2026-11-02 11:00:00', 'recurrence' => 'none']);
        DB::table('attendance')->insert([
            ['id' => 11, 'program_id' => 11, 'user_id' => 10, 'occurrence_date' => '2026-11-02', 'status' => 'present'],
        ]);
        DB::table('holiday_selections')->updateOrInsert(['id' => 3], [
            'name' => 'Bonus Cap Test',
            'from_date' => '2026-10-01',
            'to_date' => '2026-12-30',
            'status' => 'open',
            'config' => json_encode([
                'weights' => ['course_attendance' => 0, 'exam' => 0, 'mezmur_attendance' => 30, 'contribution' => 0, 'participation' => 0],
                'minimums' => ['mezmur_attendance' => 20],
                'total_minimum' => 20,
                'mezmur' => ['category_ids' => [1], 'included_program_ids' => [], 'excluded_program_ids' => []],
                'bonus' => ['enabled' => true, 'type' => 'fixed', 'max' => 5, 'points' => 5, 'category_ids' => [2], 'program_ids' => [], 'mezmur_max_limit' => 30],
            ]),
        ]);
        $sel3 = DB::table('holiday_selections')->where('id', 3)->first();
        $eval3 = Selections::evaluate($sel3, 10);
        $this->assertLessThanOrEqual(30.0, (float) $eval3['components']['mezmur_attendance']['points']);
    }

    public function test_selection_override_review_and_member_visibility(): void
    {
        DB::table('holiday_selections')->insert([
            'id' => 4,
            'name' => 'Holiday Draft',
            'from_date' => '2026-10-01',
            'to_date' => '2026-12-30',
            'status' => 'open',
            'is_published' => 0,
            'config' => json_encode(Selections::DEFAULT_CONFIG),
        ]);
        DB::table('selection_results')->insert([
            'selection_id' => 4,
            'user_id' => 10,
            'qualified' => 0,
            'total' => 45.0,
            'components' => json_encode([]),
        ]);

        // Unpublished/draft selection is hidden from member view
        $hidden = Selections::forMember(10);
        $this->assertNull($hidden['selection']);

        // Override requires status === 'review'
        DB::table('holiday_selections')->where('id', 4)->update(['status' => 'review']);
        Selections::override(['auth' => $this->superAdmin], 4, 10, 'qualified', 'Approved by committee');
        $row = DB::table('selection_results')->where(['selection_id' => 4, 'user_id' => 10])->first();
        $this->assertSame('qualified', $row->override);

        // Finalize + publish makes it visible to member
        DB::table('holiday_selections')->where('id', 4)->update(['status' => 'finalized', 'is_published' => 1]);
        $visible = Selections::forMember(10);
        $this->assertNotNull($visible['user_id'] ?? null);
        $this->assertSame('qualified', $visible['result']);
    }

    public function test_migration_2026_12_05_is_reversible(): void
    {
        $migration = require base_path('database/migrations/2026_12_05_000001_education_integrity_and_selection_exam_scores.php');
        Schema::dropIfExists('selection_exam_scores');
        $migration->up();
        $this->assertTrue(Schema::hasTable('selection_exam_scores'));
        $migration->down();
        $this->assertFalse(Schema::hasTable('selection_exam_scores'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('selection_exam_scores'));
    }

    public function test_user_manuals_exist_and_admin_route_requires_admin(): void
    {
        foreach ([
            'MESERETE_HIWOT_MEMBER_MANUAL.html',
            'MESERETE_HIWOT_MEMBER_MANUAL.pptx',
            'MESERETE_HIWOT_ADMIN_MANUAL.html',
            'MESERETE_HIWOT_ADMIN_MANUAL.pptx',
        ] as $file) {
            $this->assertFileExists(resource_path("manuals/$file"));
        }

        // Verify Middleware::requireAny/admin rejects ordinary member
        request()->attributes->set('mz_auth', $this->studentA);
        $mw = new \App\Mz\Http\Middleware();
        try {
            $mw->handle(request(), fn () => response('ok'), 'admin');
            $this->fail('Expected FORBIDDEN for studentA on admin manual route');
        } catch (ApiError $e) {
            $this->assertSame(403, $e->status);
        }

        // Authorized admin passes
        request()->attributes->set('mz_auth', $this->eduAdmin);
        $res = $mw->handle(request(), fn () => response('ok'), 'admin');
        $this->assertSame('ok', $res->getContent());
    }
}
