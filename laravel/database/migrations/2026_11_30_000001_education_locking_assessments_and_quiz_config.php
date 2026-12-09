<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('edu_lessons')) {
            Schema::table('edu_lessons', function (Blueprint $table) {
                if (! Schema::hasColumn('edu_lessons', 'is_locked')) {
                    $table->boolean('is_locked')->default(false);
                }
                if (! Schema::hasColumn('edu_lessons', 'locked_by')) {
                    $table->unsignedInteger('locked_by')->nullable();
                }
                if (! Schema::hasColumn('edu_lessons', 'locked_at')) {
                    $table->dateTime('locked_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('edu_assessments')) {
            Schema::table('edu_assessments', function (Blueprint $table) {
                if (! Schema::hasColumn('edu_assessments', 'assessment_type')) {
                    $table->string('assessment_type', 40)->default('other')->index();
                }
                if (! Schema::hasColumn('edu_assessments', 'academic_year_id')) {
                    $table->unsignedInteger('academic_year_id')->nullable()->index();
                }
                if (! Schema::hasColumn('edu_assessments', 'term_id')) {
                    $table->unsignedInteger('term_id')->nullable()->index();
                }
                if (! Schema::hasColumn('edu_assessments', 'grade_level')) {
                    $table->unsignedInteger('grade_level')->nullable();
                }
                if (! Schema::hasColumn('edu_assessments', 'subject_id')) {
                    $table->unsignedInteger('subject_id')->nullable()->index();
                }
                if (! Schema::hasColumn('edu_assessments', 'teacher_user_id')) {
                    $table->unsignedInteger('teacher_user_id')->nullable();
                }
                if (! Schema::hasColumn('edu_assessments', 'start_date')) {
                    $table->date('start_date')->nullable();
                }
                if (! Schema::hasColumn('edu_assessments', 'end_date')) {
                    $table->date('end_date')->nullable();
                }
                if (! Schema::hasColumn('edu_assessments', 'instructions')) {
                    $table->text('instructions')->nullable();
                }
                if (! Schema::hasColumn('edu_assessments', 'status')) {
                    $table->string('status', 20)->default('published')->index();
                }
            });
        }

        if (Schema::hasTable('edu_quizzes')) {
            Schema::table('edu_quizzes', function (Blueprint $table) {
                if (! Schema::hasColumn('edu_quizzes', 'counts_toward_result')) {
                    $table->boolean('counts_toward_result')->default(false);
                }
                if (! Schema::hasColumn('edu_quizzes', 'max_score')) {
                    $table->decimal('max_score', 8, 2)->nullable();
                }
                if (! Schema::hasColumn('edu_quizzes', 'weight')) {
                    $table->decimal('weight', 5, 2)->nullable();
                }
            });

            DB::table('edu_quizzes')
                ->whereNotNull('assessment_id')
                ->update(['counts_toward_result' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('edu_quizzes')) {
            Schema::table('edu_quizzes', function (Blueprint $table) {
                foreach (['counts_toward_result', 'max_score', 'weight'] as $col) {
                    if (Schema::hasColumn('edu_quizzes', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('edu_assessments')) {
            Schema::table('edu_assessments', function (Blueprint $table) {
                foreach ([
                    'assessment_type', 'academic_year_id', 'term_id', 'grade_level',
                    'subject_id', 'teacher_user_id', 'start_date', 'end_date',
                    'instructions', 'status',
                ] as $col) {
                    if (Schema::hasColumn('edu_assessments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('edu_lessons')) {
            Schema::table('edu_lessons', function (Blueprint $table) {
                foreach (['is_locked', 'locked_by', 'locked_at'] as $col) {
                    if (Schema::hasColumn('edu_lessons', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
