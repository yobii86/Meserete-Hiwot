<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('edu_certificates')) {
            Schema::create('edu_certificates', function (Blueprint $table) {
                $table->id();
                $table->string('number', 64)->unique();
                $table->string('verify_code', 16)->unique();
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('course_id');
                $table->unsignedInteger('outcome_id');
                $table->dateTime('issued_at');
                $table->unsignedInteger('issued_by');
                $table->string('status', 32)->default('valid'); // valid, revoked, replaced
                $table->unsignedBigInteger('replaced_by')->nullable();
                $table->text('revoked_reason')->nullable();
                $table->string('pdf_path', 255)->nullable();
                $table->json('snapshot');
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('course_id')->references('id')->on('edu_courses')->cascadeOnDelete();
                $table->foreign('outcome_id')->references('id')->on('edu_course_outcomes')->cascadeOnDelete();
                $table->foreign('issued_by')->references('id')->on('users')->cascadeOnDelete();

                $table->index(['course_id', 'user_id']);
                $table->index(['status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('edu_certificates');
    }
};
