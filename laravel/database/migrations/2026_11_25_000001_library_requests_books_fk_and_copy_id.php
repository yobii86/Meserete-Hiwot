<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('library_requests')) {
            return;
        }

        // Drop foreign key lr_item_fk if it exists on MySQL so library_requests.item_id
        // can reference books.id (canonical physical books table) without FK failures.
        if (DB::getDriverName() === 'mysql') {
            $fkExists = DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', 'library_requests')
                ->where('CONSTRAINT_NAME', 'lr_item_fk')
                ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                ->exists();
            if ($fkExists) {
                Schema::table('library_requests', function (Blueprint $table) {
                    $table->dropForeign('lr_item_fk');
                });
            }
        }

        Schema::table('library_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('library_requests', 'copy_id')) {
                $table->unsignedInteger('copy_id')->nullable()->after('item_id')->index('lr_copy_idx');
            }
            if (! Schema::hasColumn('library_requests', 'loan_id')) {
                $table->unsignedInteger('loan_id')->nullable()->after('borrowing_id')->index('lr_loan_idx');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('library_requests')) {
            return;
        }
        Schema::table('library_requests', function (Blueprint $table) {
            if (Schema::hasColumn('library_requests', 'copy_id')) {
                $table->dropIndex('lr_copy_idx');
                $table->dropColumn('copy_id');
            }
            if (Schema::hasColumn('library_requests', 'loan_id')) {
                $table->dropIndex('lr_loan_idx');
                $table->dropColumn('loan_id');
            }
        });
    }
};
