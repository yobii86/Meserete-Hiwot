<?php

use App\Mz\Services\Synaxarium;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Synaxarium::cleanDatabaseStrayD(false);
    }

    public function down(): void
    {
        // Data sanitization migration is non-destructive and not reverted.
    }
};
