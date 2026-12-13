<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom konfigurasi sinkronisasi web e-Rapor SMA dan deskripsi otomatis Kokurikuler 2025.
     */
    public function up(): void
    {
        if (Schema::hasTable('kurnas_settings')) {
            Schema::table('kurnas_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_settings', 'erapor_web_url')) {
                    $table->string('erapor_web_url', 255)->nullable()->default('https://erapor.sman1lengkong.school')->after('notes');
                }
                if (! Schema::hasColumn('kurnas_settings', 'erapor_web_username')) {
                    $table->string('erapor_web_username', 120)->nullable()->default('administrator')->after('erapor_web_url');
                }
                if (! Schema::hasColumn('kurnas_settings', 'erapor_web_password')) {
                    $table->text('erapor_web_password')->nullable()->after('erapor_web_username');
                }
                if (! Schema::hasColumn('kurnas_settings', 'erapor_web_semester')) {
                    $table->string('erapor_web_semester', 20)->nullable()->after('erapor_web_password');
                }
                if (! Schema::hasColumn('kurnas_settings', 'erapor_web_beban')) {
                    $table->string('erapor_web_beban', 20)->default('SP')->after('erapor_web_semester');
                }
                if (! Schema::hasColumn('kurnas_settings', 'erapor_web_last_synced_at')) {
                    $table->timestamp('erapor_web_last_synced_at')->nullable()->after('erapor_web_beban');
                }
                if (! Schema::hasColumn('kurnas_settings', 'erapor_web_last_summary')) {
                    $table->json('erapor_web_last_summary')->nullable()->after('erapor_web_last_synced_at');
                }
            });

            DB::table('kurnas_settings')->whereNull('erapor_web_password')->update([
                'erapor_web_url' => 'https://erapor.sman1lengkong.school',
                'erapor_web_username' => 'administrator',
                'erapor_web_password' => Crypt::encryptString('administrator'),
                'erapor_web_beban' => 'SP',
            ]);
        }

        if (Schema::hasTable('kurnas_cocurricular_scores')) {
            Schema::table('kurnas_cocurricular_scores', function (Blueprint $table): void {
                if (! Schema::hasColumn('kurnas_cocurricular_scores', 'generated_description')) {
                    $table->text('generated_description')->nullable()->after('process_notes');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kurnas_cocurricular_scores') && Schema::hasColumn('kurnas_cocurricular_scores', 'generated_description')) {
            Schema::table('kurnas_cocurricular_scores', function (Blueprint $table): void {
                $table->dropColumn('generated_description');
            });
        }

        if (Schema::hasTable('kurnas_settings')) {
            Schema::table('kurnas_settings', function (Blueprint $table): void {
                $cols = [
                    'erapor_web_url',
                    'erapor_web_username',
                    'erapor_web_password',
                    'erapor_web_semester',
                    'erapor_web_beban',
                    'erapor_web_last_synced_at',
                    'erapor_web_last_summary',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('kurnas_settings', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
