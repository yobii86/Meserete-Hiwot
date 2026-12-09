<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('member_profiles')) {
            return;
        }

        Schema::table('member_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('member_profiles', 'sub_city')) {
                $table->string('sub_city', 100)->nullable();
            }
            if (! Schema::hasColumn('member_profiles', 'neighborhood')) {
                $table->string('neighborhood', 150)->nullable();
            }
            if (! Schema::hasColumn('member_profiles', 'abinet_detail')) {
                $table->text('abinet_detail')->nullable();
            }
            if (! Schema::hasColumn('member_profiles', 'priesthood_ranks')) {
                $table->text('priesthood_ranks')->nullable();
            }
            if (! Schema::hasColumn('member_profiles', 'spiritual_institution')) {
                $table->string('spiritual_institution', 150)->nullable();
            }
            if (! Schema::hasColumn('member_profiles', 'pledge_confirmed')) {
                $table->boolean('pledge_confirmed')->default(false);
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE member_profiles MODIFY COLUMN theology_education VARCHAR(40) NULL DEFAULT NULL');
            DB::statement('ALTER TABLE member_profiles MODIFY COLUMN secular_education VARCHAR(40) NULL DEFAULT NULL');
            DB::statement('ALTER TABLE member_profiles MODIFY COLUMN employer_type VARCHAR(40) NULL DEFAULT NULL');
            DB::statement('ALTER TABLE member_profiles MODIFY COLUMN field_of_study TEXT NULL');
            DB::statement('ALTER TABLE member_profiles MODIFY COLUMN experience_profession TEXT NULL');
            DB::statement('ALTER TABLE member_profiles MODIFY COLUMN church_service TEXT NULL');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('member_profiles')) {
            return;
        }
        Schema::table('member_profiles', function (Blueprint $table) {
            foreach (['sub_city', 'neighborhood', 'abinet_detail', 'priesthood_ranks', 'spiritual_institution', 'pledge_confirmed'] as $col) {
                if (Schema::hasColumn('member_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
