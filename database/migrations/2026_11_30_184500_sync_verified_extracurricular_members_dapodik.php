<?php

use App\Services\ExtracurricularSyncService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        try {
            ExtracurricularSyncService::syncAll();
        } catch (Throwable $e) {
            // Non-critical fallback
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
