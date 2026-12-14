<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;

class AuditTrailService
{
    /**
     * Record an audit trail log entry.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function log(
        string $action,
        string $module,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): AuditLog {
        $user = Auth::user();
        $actorId = session('audit_impersonator_id') ?: $user?->id;
        $resolvedModule = AuditLogPresenterService::inferModule($action, null, $module);

        $enrichedNew = $newValues ?? [];
        $enrichedNew['_module'] = $module;
        $enrichedNew['_description'] = $description;
        if (session('audit_impersonator_name') && $user && (int) $actorId !== (int) $user->id) {
            $enrichedNew['impersonated_by'] = session('audit_impersonator_name');
        }

        $payload = [
            'user_id' => $user?->id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $enrichedNew,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ];

        static $hasDimensionCols = null;
        if ($hasDimensionCols === null) {
            $hasDimensionCols = Schema::hasColumns('audit_logs', ['actor_id', 'module', 'description']);
        }

        if ($hasDimensionCols) {
            $payload['actor_id'] = $actorId;
            $payload['module'] = $resolvedModule;
            $payload['description'] = $description;
        }

        return AuditLog::create($payload);
    }
}
