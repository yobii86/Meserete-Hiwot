<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('selection_exam_scores')) {
            Schema::create('selection_exam_scores', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('selection_id');
                $table->unsignedInteger('user_id');
                $table->decimal('score', 8, 2);
                $table->decimal('max_score', 8, 2)->default(100);
                $table->string('source', 20)->default('manual'); // manual | official
                $table->string('reason', 500);
                $table->unsignedInteger('entered_by');
                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['selection_id', 'user_id'], 'uq_selection_exam_user');
                $table->index(['selection_id', 'source'], 'idx_selection_exam_source');
                $table->index('entered_by', 'idx_selection_exam_actor');
            });
        }

        if (Schema::hasTable('edu_subjects') && Schema::hasColumn('edu_subjects', 'category_id') && Schema::hasColumn('edu_subjects', 'grade')) {
            $hasDupes = DB::table('edu_subjects')
                ->whereNotNull('category_id')
                ->whereNotNull('grade')
                ->select('category_id', 'grade')
                ->groupBy('category_id', 'grade')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if (! $hasDupes) {
                try {
                    Schema::table('edu_subjects', function (Blueprint $table) {
                        $table->unique(['category_id', 'grade'], 'uq_edu_subjects_cat_grade');
                    });
                } catch (\Throwable) {
                    // Index already exists on target DB
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('selection_exam_scores');
        if (Schema::hasTable('edu_subjects')) {
            try {
                Schema::table('edu_subjects', function (Blueprint $table) {
                    $table->dropUnique('uq_edu_subjects_cat_grade');
                });
            } catch (\Throwable) {
            }
        }
    }
};
