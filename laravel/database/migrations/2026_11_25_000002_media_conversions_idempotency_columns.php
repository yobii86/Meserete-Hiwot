<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media_conversions')) {
            return;
        }

        Schema::table('media_conversions', function (Blueprint $table) {
            if (! Schema::hasColumn('media_conversions', 'source_hash')) {
                $table->string('source_hash', 64)->nullable()->after('original_size')->index('mc_source_hash_idx');
            }
            if (! Schema::hasColumn('media_conversions', 'output_hash')) {
                $table->string('output_hash', 64)->nullable()->after('converted_size');
            }
            if (! Schema::hasColumn('media_conversions', 'compression_profile')) {
                $table->string('compression_profile', 64)->default('v1')->after('converted_format')->index('mc_profile_idx');
            }
            if (! Schema::hasColumn('media_conversions', 'worker_token')) {
                $table->string('worker_token', 64)->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('media_conversions')) {
            return;
        }

        Schema::table('media_conversions', function (Blueprint $table) {
            foreach (['source_hash', 'output_hash', 'compression_profile', 'worker_token'] as $col) {
                if (Schema::hasColumn('media_conversions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
