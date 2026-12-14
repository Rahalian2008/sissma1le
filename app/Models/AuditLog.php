<?php

namespace App\Models;

use App\Services\AuditLogPresenterService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class AuditLog extends Model
{
    use HasFactory;

    /**
     * Actions counted as genuine user logins / session entries.
     *
     * @var array<int, string>
     */
    public const LOGIN_ACTIONS = [
        'LOGIN',
        'LOGIN_2FA',
        'LOGIN_2FA_RECOVERY',
        'LOGIN_REMEMBER',
    ];

    /**
     * Actions representing session lifecycle rather than feature work.
     *
     * @var array<int, string>
     */
    public const SESSION_BOUNDARY_ACTIONS = [
        'LOGIN',
        'LOGIN_2FA',
        'LOGIN_2FA_RECOVERY',
        'LOGIN_REMEMBER',
        'LOGOUT',
        'QUICK_ROLE_SWITCH',
    ];

    protected $fillable = [
        'user_id',
        'actor_id',
        'action',
        'module',
        'auditable_type',
        'auditable_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function log(
        string $action,
        ?string $type = null,
        ?int $id = null,
        ?array $old = null,
        ?array $new = null,
        ?string $module = null,
        ?string $description = null
    ): self {
        $resolvedModule = AuditLogPresenterService::inferModule($action, $type, $module);
        $actorId = session('audit_impersonator_id') ?: auth()->id();
        $impersonatorName = session('audit_impersonator_name');

        if ($impersonatorName && auth()->id() && (int) $actorId !== (int) auth()->id()) {
            $new = $new ?? [];
            $new['impersonated_by'] = $new['impersonated_by'] ?? $impersonatorName;
        }

        $payload = [
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $type,
            'auditable_id' => $id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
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

        return static::create($payload);
    }
}
