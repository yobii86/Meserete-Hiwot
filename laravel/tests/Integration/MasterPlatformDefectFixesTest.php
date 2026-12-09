<?php

namespace Tests\Integration;

use App\Mz\Auth\AuthContext;
use App\Mz\Auth\Catalog;
use App\Mz\Services\Attendance;
use App\Mz\Services\ContributionReceipts;
use App\Mz\Services\Edu;
use App\Mz\Services\EduLearning;
use App\Mz\Services\EduQuizzes;
use App\Mz\Services\Payments;
use App\Mz\Services\Permissions;
use App\Mz\Services\Selections;
use App\Mz\Support\ApiError;
use Illuminate\Support\Facades\DB;

class MasterPlatformDefectFixesTest extends IntegrationTestCase
{
    private AuthContext $adminAuth;
    private AuthContext $studentAuth;
    private array $adminActx;

    protected function setUp(): void
    {
        parent::setUp();

        $adminId = DB::table('users')->insertGetId([
            'full_name' => 'Admin User',
            'phone' => '0911000001',
            'password_hash' => 'x',
            'account_type' => 'admin',
            'status' => 'active',
            'membership_status' => 'active',
            'member_group' => 'youth_adult',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $studentId = DB::table('users')->insertGetId([
            'full_name' => 'Student User',
            'phone' => '0911000002',
            'password_hash' => 'x',
            'account_type' => 'user',
            'status' => 'active',
            'membership_status' => 'active',
            'member_group' => 'youth_adult',
            'member_type' => 'student',
            'created_at' => '2026-09-01 00:00:00',
            'updated_at' => now(),
        ]);

        $this->adminAuth = new AuthContext();
        $this->adminAuth->id = $adminId;
        $this->adminAuth->fullName = 'Admin User';
        $this->adminAuth->accountType = 'admin';
        $this->adminAuth->status = 'active';
        $this->adminAuth->isAdmin = true;
        $this->adminAuth->level = 100;
        $this->adminAuth->permissions = array_fill_keys(Catalog::allKeys(), true);

        $this->studentAuth = new AuthContext();
        $this->studentAuth->id = $studentId;
        $this->studentAuth->fullName = 'Student User';
        $this->studentAuth->accountType = 'member';
        $this->studentAuth->status = 'active';
        $this->studentAuth->isAdmin = false;
        $this->studentAuth->level = 0;
        $this->studentAuth->permissions = [];

        $this->adminActx = [
            'auth' => $this->adminAuth,
            'ip' => '127.0.0.1',
            'userAgent' => 'PHPUnit',
            'requestId' => 'req-test',
            'source' => 'api',
            'offset' => 0,
        ];
    }

    public function test_lesson_locking_blocks_material_download_and_redacts_grade_content(): void
    {
        $catId = DB::table('edu_categories')->insertGetId([
            'name' => 'Doctrine-' . uniqid(),
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subjId = DB::table('edu_subjects')->insertGetId([
            'category_id' => $catId,
            'name' => 'Dogma',
            'status' => 'published',
            'visibility' => 'members',
            'sequential' => 1,
            'created_by' => $this->adminAuth->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $levelId = DB::table('edu_levels')->insertGetId([
            'code' => 'G1-' . uniqid(),
            'name' => '1ኛ ክፍል',
            'sort_order' => 1,
        ]);
        $classId = DB::table('edu_classes')->insertGetId([
            'name' => '1ኛ ክፍል',
            'level_id' => $levelId,
            'status' => 'active',
            'created_by' => $this->adminAuth->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('edu_enrollments')->insert([
            'class_id' => $classId,
            'user_id' => $this->studentAuth->id,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('edu_courses')->insert([
            'class_id' => $classId,
            'subject_id' => $subjId,
            'name' => 'Dogma G1',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $l1 = DB::table('edu_lessons')->insertGetId([
            'subject_id' => $subjId,
            'title' => 'Lesson 1',
            'status' => 'published',
            'sort_order' => 1,
            'is_locked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $l2 = DB::table('edu_lessons')->insertGetId([
            'subject_id' => $subjId,
            'title' => 'Lesson 2',
            'status' => 'published',
            'sort_order' => 2,
            'is_locked' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $relPath = 'private/files/lessons/test_locked.pdf';
        $absPath = \App\Mz\Services\Storage::privatePath($relPath);
        @mkdir(dirname($absPath), 0777, true);
        file_put_contents($absPath, '%PDF-1.4 test');

        $matId = DB::table('edu_lesson_materials')->insertGetId([
            'lesson_id' => $l2,
            'title' => 'Locked PDF',
            'kind' => 'file',
            'path' => $relPath,
            'mime' => 'application/pdf',
            'size' => 13,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            EduLearning::materialFile($this->studentAuth, $matId);
            $this->fail('Expected LESSON_LOCKED for student accessing locked lesson material');
        } catch (ApiError $e) {
            $this->assertSame('LESSON_LOCKED', $e->errorCode);
            $this->assertSame(403, $e->status);
        }

        $fileRes = EduLearning::materialFile($this->adminAuth, $matId);
        $this->assertSame('application/pdf', $fileRes['mime']);

        $gradeContent = EduLearning::subjectGradeContent($this->studentAuth, $subjId, 1);
        $matRow = collect($gradeContent['materials'])->firstWhere('id', $matId);
        $this->assertTrue($matRow['locked']);
        $this->assertNull($matRow['download_path']);

        EduLearning::setLessonLock($this->adminActx, $l1, true);
        $this->assertTrue(DB::table('audit_logs')->where('entity_type', 'edu_lesson')->where('entity_id', $l1)->exists());

        @unlink($absPath);
    }

    public function test_assessment_weights_must_total_100_to_publish_and_quiz_toggle(): void
    {
        $classId = DB::table('edu_classes')->insertGetId([
            'name' => 'Grade 2',
            'status' => 'active',
            'created_by' => $this->adminAuth->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $courseId = DB::table('edu_courses')->insertGetId([
            'class_id' => $classId,
            'name' => 'Church History',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Edu::createAssessment($this->adminAuth, $courseId, [
            'title' => 'Assignment 1',
            'assessment_type' => 'assignment',
            'max_score' => 20,
            'weight' => 20,
            'held_on' => '2026-10-10',
        ]);
        Edu::createAssessment($this->adminAuth, $courseId, [
            'title' => 'Midterm',
            'assessment_type' => 'midterm',
            'max_score' => 30,
            'weight' => 30,
            'held_on' => '2026-10-20',
        ]);

        try {
            Edu::publishAssessmentConfig($this->adminAuth, $courseId);
            $this->fail('Expected WEIGHT_TOTAL_NOT_100');
        } catch (ApiError $e) {
            $this->assertSame('VALIDATION_ERROR', $e->errorCode);
        }

        try {
            Edu::createAssessment($this->adminAuth, $courseId, [
                'title' => 'Final',
                'assessment_type' => 'final',
                'max_score' => 60,
                'weight' => 60,
            ]);
            $this->fail('Expected WEIGHT_EXCEEDS_100');
        } catch (ApiError $e) {
            $this->assertSame('VALIDATION_ERROR', $e->errorCode);
        }

        Edu::createAssessment($this->adminAuth, $courseId, [
            'title' => 'Final',
            'assessment_type' => 'final',
            'max_score' => 100,
            'weight' => 50,
            'held_on' => '2026-11-15',
        ]);
        $pub = Edu::publishAssessmentConfig($this->adminAuth, $courseId);
        $this->assertTrue($pub['published']);
        $this->assertEquals(100.0, $pub['total_weight']);

        $practiceQuiz = EduQuizzes::create($this->adminActx, $courseId, [
            'title' => 'Practice Quiz',
            'kind' => 'quiz',
            'counts_toward_result' => false,
        ]);
        $this->assertFalse($practiceQuiz['counts_toward_result']);
        $this->assertNull($practiceQuiz['assessment_id']);
    }

    public function test_holiday_selection_bonus_calculation_and_cap(): void
    {
        $catMez = DB::table('program_categories')->insertGetId([
            'name' => 'Mezmur-' . uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $catSvc = DB::table('program_categories')->insertGetId([
            'name' => 'Holiday Service Practice-' . uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $mezProg = DB::table('programs')->insertGetId([
            'title' => 'Weekly Mezmur',
            'category_id' => $catMez,
            'starts_at' => '2026-10-01 10:00:00',
            'ends_at' => '2026-10-01 12:00:00',
            'status' => 'published',
            'requires_attendance' => 1,
            'created_by' => $this->adminAuth->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $mezProg2 = DB::table('programs')->insertGetId([
            'title' => 'Weekly Mezmur 2',
            'category_id' => $catMez,
            'starts_at' => '2026-10-03 10:00:00',
            'ends_at' => '2026-10-03 12:00:00',
            'status' => 'published',
            'requires_attendance' => 1,
            'created_by' => $this->adminAuth->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $svcProg = DB::table('programs')->insertGetId([
            'title' => 'Service Rehearsal',
            'category_id' => $catSvc,
            'starts_at' => '2026-10-02 10:00:00',
            'ends_at' => '2026-10-02 12:00:00',
            'status' => 'published',
            'requires_attendance' => 1,
            'created_by' => $this->adminAuth->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('attendance')->insert([
            'program_id' => $svcProg,
            'occurrence_date' => '2026-10-02',
            'user_id' => $this->studentAuth->id,
            'status' => 'present',
            'attended_at' => '2026-10-02 10:05:00',
            'recorded_by' => $this->adminAuth->id,
        ]);
        DB::table('attendance')->insert([
            'program_id' => $mezProg,
            'occurrence_date' => '2026-10-01',
            'user_id' => $this->studentAuth->id,
            'status' => 'present',
            'attended_at' => '2026-10-01 10:05:00',
            'recorded_by' => $this->adminAuth->id,
        ]);

        $sel = Selections::create($this->adminActx, [
            'name' => 'Gena Selection',
            'from' => '2026-10-01',
            'to' => '2026-10-30',
            'config' => [
                'weights' => ['course_attendance' => 0, 'exam' => 0, 'mezmur_attendance' => 30, 'contribution' => 70, 'participation' => 0],
                'minimums' => ['course_attendance' => null, 'exam' => null, 'mezmur_attendance' => 15, 'contribution' => null, 'participation' => null],
                'total_minimum' => 20,
                'mezmur' => ['category_ids' => [$catMez], 'included_program_ids' => [], 'excluded_program_ids' => []],
                'bonus' => [
                    'enabled' => true,
                    'max' => 5,
                    'category_ids' => [$catSvc],
                    'program_ids' => [],
                    'mezmur_max_limit' => 30,
                    'use_as_eligibility' => false,
                ],
            ],
        ]);

        $selObj = DB::table('holiday_selections')->where('id', $sel['id'])->first();
        $row = Selections::evaluate($selObj, $this->studentAuth->id);
        $this->assertEquals(5.0, $row['bonus']['applied_points']);
        $this->assertEquals(20.0, $row['components']['mezmur_attendance']['points']);
    }

    public function test_guidance_manage_is_in_catalog_and_upcoming_program_permission_flow(): void
    {
        $this->assertContains('guidance.manage', Catalog::allKeys());

        $targetDt = \App\Mz\Support\Dates::now()->modify('+5 days');
        $progId = DB::table('programs')->insertGetId([
            'title' => 'Upcoming Choir',
            'starts_at' => $targetDt->format('Y-m-d 10:00:00'),
            'ends_at' => $targetDt->format('Y-m-d 12:00:00'),
            'status' => 'published',
            'requires_attendance' => 1,
            'created_by' => $this->adminAuth->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fromD = \App\Mz\Support\Dates::now()->format('Y-m-d');
        $toD = \App\Mz\Support\Dates::now()->modify('+10 days')->format('Y-m-d');
        $occBefore = Attendance::memberOccurrences($this->studentAuth->id, ['from' => $fromD, 'to' => $toD]);
        $this->assertNotEmpty($occBefore);
        $entryBefore = collect($occBefore)->firstWhere('program_id', $progId);
        $this->assertNotNull($entryBefore);
        $this->assertTrue($entryBefore['can_request_permission']);
        $this->assertNull($entryBefore['permission_status']);

        Permissions::request($this->studentAuth, $progId, 'Travel', $entryBefore['date']);

        $occAfter = Attendance::memberOccurrences($this->studentAuth->id, ['from' => $fromD, 'to' => $toD]);
        $entryAfter = collect($occAfter)->firstWhere('program_id', $progId);
        $this->assertSame('pending', $entryAfter['permission_status']);
        $this->assertFalse($entryAfter['can_request_permission']);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'permission.requested')->exists());
    }
}
