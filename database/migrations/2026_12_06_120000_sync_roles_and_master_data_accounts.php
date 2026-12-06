<?php

use App\Services\UserRoleSyncService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('users') || ! Schema::hasTable('user_has_roles')) {
            return;
        }

        app(UserRoleSyncService::class)->syncAll();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Sinkronisasi role bersifat non-destruktif; tidak perlu rollback skema.
    }
};
