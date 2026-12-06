<?php

namespace App\Http\Middleware;

use App\Models\SchoolSetting;
use App\Services\UserRoleSyncService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureMasterRolesSynced
{
    public const SYNC_VERSION = '2026_12_06_v3';

    private static bool $checkedInProcess = false;

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::$checkedInProcess && ! app()->runningUnitTests()) {
            self::$checkedInProcess = true;
            $this->syncIfStale();
        }

        return $next($request);
    }

    public function syncIfStale(): void
    {
        try {
            if (Cache::get('roles_master_sync_version') === self::SYNC_VERSION) {
                return;
            }

            if (! Schema::hasTable('school_settings') || ! Schema::hasTable('roles') || ! Schema::hasTable('users')) {
                return;
            }

            if (SchoolSetting::get('roles_master_sync_version') === self::SYNC_VERSION) {
                Cache::forever('roles_master_sync_version', self::SYNC_VERSION);

                return;
            }

            app(UserRoleSyncService::class)->syncAll();
            SchoolSetting::set(
                'roles_master_sync_version',
                self::SYNC_VERSION,
                'system',
                'Versi sinkronisasi otomatis role Master Data & akun pengguna'
            );
            Cache::forever('roles_master_sync_version', self::SYNC_VERSION);
        } catch (\Throwable) {
            // Abaikan error transien agar tidak mengganggu ketersediaan aplikasi.
        }
    }
}
