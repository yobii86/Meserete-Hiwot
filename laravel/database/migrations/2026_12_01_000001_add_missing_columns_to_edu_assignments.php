<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('edu_assignments')) {
            return;
        }

        Schema::table('edu_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('edu_assignments', 'class_id')) {
                $table->unsignedInteger('class_id')->nullable()->index()->after('course_id');
            }
            if (! Schema::hasColumn('edu_assignments', 'subject_id')) {
                $table->unsignedInteger('subject_id')->nullable()->index()->after('class_id');
            }
            if (! Schema::hasColumn('edu_assignments', 'grade')) {
                $table->unsignedTinyInteger('grade')->nullable()->index()->after('subject_id');
            }
            if (! Schema::hasColumn('edu_assignments', 'teacher_id')) {
                $table->unsignedInteger('teacher_id')->nullable()->index()->after('grade');
            }
            if (! Schema::hasColumn('edu_assignments', 'title_en')) {
                $table->string('title_en', 255)->nullable()->after('title');
            }
            if (! Schema::hasColumn('edu_assignments', 'instructions_en')) {
                $table->text('instructions_en')->nullable()->after('instructions');
            }
            if (! Schema::hasColumn('edu_assignments', 'attachments')) {
                $table->json('attachments')->nullable()->after('instructions_en');
            }
            if (! Schema::hasColumn('edu_assignments', 'allow_late')) {
                $table->boolean('allow_late')->default(true)->after('status');
            }
            if (! Schema::hasColumn('edu_assignments', 'allow_resubmit')) {
                $table->boolean('allow_resubmit')->default(true)->after('allow_late');
            }
        });
    }

    public function down(): void
    {
        // Additive safety migration; no destructive column drops on rollback.
    }
};
