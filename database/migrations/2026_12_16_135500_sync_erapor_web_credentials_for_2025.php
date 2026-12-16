<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pastikan URL resmi e-Rapor SMA & kredensial default administrator1 tersinkron aman di database.
     */
    public function up(): void
    {
        if (! Schema::hasTable('kurnas_settings')
            || ! Schema::hasColumn('kurnas_settings', 'erapor_web_url')
            || ! Schema::hasColumn('kurnas_settings', 'erapor_web_password')) {
            return;
        }

        $rows = DB::table('kurnas_settings')->get();
        foreach ($rows as $row) {
            $updates = [];
            $currentUrl = trim((string) ($row->erapor_web_url ?? ''));
            if ($currentUrl === '' || str_contains($currentUrl, 'erapor.sissma1le.school')) {
                $updates['erapor_web_url'] = 'https://erapor.sman1lengkong.school';
            }

            $rawPassword = (string) ($row->erapor_web_password ?? '');
            $decrypted = '';
            if ($rawPassword !== '') {
                try {
                    $decrypted = Crypt::decryptString($rawPassword);
                } catch (Throwable) {
                    $decrypted = $rawPassword;
                }
            }

            if ($decrypted === '' || $decrypted === 'administrator') {
                $updates['erapor_web_password'] = Crypt::encryptString('administrator1');
            }

            if (empty(trim((string) ($row->erapor_web_username ?? '')))) {
                $updates['erapor_web_username'] = 'administrator';
            }

            if (! empty($updates)) {
                DB::table('kurnas_settings')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Tidak membalikkan URL aktif atau kredensial produksi.
    }
};
