<?php

use App\Models\Election;
use App\Services\ElectionService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        try {
            if (Election::count() === 0) {
                app(ElectionService::class)->createStarterPack(null, false);
            }
        } catch (Throwable $e) {
            // Non-critical if extracurriculars not seeded yet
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
