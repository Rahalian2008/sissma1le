<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('cbt_exams')) {
            Schema::table('cbt_exams', function (Blueprint $table): void {
                if (! Schema::hasColumn('cbt_exams', 'enable_camera')) {
                    $table->boolean('enable_camera')->default(true)->after('enable_security_block');
                }
            });
        }

        if (Schema::hasTable('cbt_sessions')) {
            Schema::table('cbt_sessions', function (Blueprint $table): void {
                if (! Schema::hasColumn('cbt_sessions', 'camera_status')) {
                    $table->string('camera_status', 30)->default('inactive')->after('is_allowed');
                }
                if (! Schema::hasColumn('cbt_sessions', 'last_camera_snapshot_path')) {
                    $table->string('last_camera_snapshot_path', 255)->nullable()->after('camera_status');
                }
                if (! Schema::hasColumn('cbt_sessions', 'last_camera_at')) {
                    $table->timestamp('last_camera_at')->nullable()->after('last_camera_snapshot_path');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cbt_exams')) {
            Schema::table('cbt_exams', function (Blueprint $table): void {
                if (Schema::hasColumn('cbt_exams', 'enable_camera')) {
                    $table->dropColumn('enable_camera');
                }
            });
        }

        if (Schema::hasTable('cbt_sessions')) {
            Schema::table('cbt_sessions', function (Blueprint $table): void {
                $cols = array_values(array_filter([
                    Schema::hasColumn('cbt_sessions', 'camera_status') ? 'camera_status' : null,
                    Schema::hasColumn('cbt_sessions', 'last_camera_snapshot_path') ? 'last_camera_snapshot_path' : null,
                    Schema::hasColumn('cbt_sessions', 'last_camera_at') ? 'last_camera_at' : null,
                ]));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
