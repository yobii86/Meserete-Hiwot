<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('guidance_articles')) {
            Schema::table('guidance_articles', function (Blueprint $table) {
                if (! Schema::hasColumn('guidance_articles', 'title_en')) {
                    $table->string('title_en', 255)->nullable()->after('title');
                }
                if (! Schema::hasColumn('guidance_articles', 'summary_en')) {
                    $table->text('summary_en')->nullable()->after('summary');
                }
                if (! Schema::hasColumn('guidance_articles', 'content_en')) {
                    $table->longText('content_en')->nullable()->after('content');
                }
                if (! Schema::hasColumn('guidance_articles', 'tips_en')) {
                    $table->longText('tips_en')->nullable()->after('tips');
                }
                if (! Schema::hasColumn('guidance_articles', 'module')) {
                    $table->string('module', 40)->default('shared')->index()->after('category');
                }
                if (! Schema::hasColumn('guidance_articles', 'version')) {
                    $table->unsignedInteger('version')->default(1)->after('status');
                }
                if (! Schema::hasColumn('guidance_articles', 'tour_version')) {
                    $table->unsignedInteger('tour_version')->default(1)->after('version');
                }
            });
        }

        if (Schema::hasTable('user_guidance_progress')) {
            Schema::table('user_guidance_progress', function (Blueprint $table) {
                if (! Schema::hasColumn('user_guidance_progress', 'tour_version')) {
                    $table->unsignedInteger('tour_version')->default(1)->after('tour_id');
                }
                if (! Schema::hasColumn('user_guidance_progress', 'last_step')) {
                    $table->unsignedInteger('last_step')->default(0)->after('dismissed');
                }
                if (! Schema::hasColumn('user_guidance_progress', 'interrupted')) {
                    $table->boolean('interrupted')->default(false)->after('last_step');
                }
                if (! Schema::hasColumn('user_guidance_progress', 'completion_count')) {
                    $table->unsignedInteger('completion_count')->default(0)->after('interrupted');
                }
                if (! Schema::hasColumn('user_guidance_progress', 'history')) {
                    $table->longText('history')->nullable()->after('completed_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('guidance_articles')) {
            Schema::table('guidance_articles', function (Blueprint $table) {
                foreach (['title_en', 'summary_en', 'content_en', 'tips_en', 'module', 'version', 'tour_version'] as $col) {
                    if (Schema::hasColumn('guidance_articles', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('user_guidance_progress')) {
            Schema::table('user_guidance_progress', function (Blueprint $table) {
                foreach (['tour_version', 'last_step', 'interrupted', 'completion_count', 'history'] as $col) {
                    if (Schema::hasColumn('user_guidance_progress', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
