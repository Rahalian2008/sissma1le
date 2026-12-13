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
                if (! Schema::hasColumn('cbt_exams', 'enable_attendance_signature')) {
                    $table->boolean('enable_attendance_signature')->default(true)->after('enable_camera');
                }
            });
        }

        if (Schema::hasTable('cbt_sessions')) {
            Schema::table('cbt_sessions', function (Blueprint $table): void {
                if (! Schema::hasColumn('cbt_sessions', 'attendance_signature_data')) {
                    $table->mediumText('attendance_signature_data')->nullable()->after('room_name');
                }
                if (! Schema::hasColumn('cbt_sessions', 'attendance_signed_at')) {
                    $table->timestamp('attendance_signed_at')->nullable()->after('attendance_signature_data');
                }
                if (! Schema::hasColumn('cbt_sessions', 'attendance_validated')) {
                    $table->boolean('attendance_validated')->default(false)->after('attendance_signed_at')->index();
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
                if (Schema::hasColumn('cbt_exams', 'enable_attendance_signature')) {
                    $table->dropColumn('enable_attendance_signature');
                }
            });
        }

        if (Schema::hasTable('cbt_sessions')) {
            Schema::table('cbt_sessions', function (Blueprint $table): void {
                $cols = [];
                foreach (['attendance_signature_data', 'attendance_signed_at', 'attendance_validated'] as $col) {
                    if (Schema::hasColumn('cbt_sessions', $col)) {
                        $cols[] = $col;
                    }
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
