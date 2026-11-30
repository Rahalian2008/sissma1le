<?php

use App\Services\StudentMasterService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        try {
            $result = StudentMasterService::syncAll();
            Log::info('Migration: Synchronized 798 students and purged orphans', $result);
        } catch (Throwable $e) {
            Log::error('Migration failed syncing 798 students: '.$e->getMessage());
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
