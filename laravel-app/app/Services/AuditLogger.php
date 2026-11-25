<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Writes one row to audit_logs. Called automatically by the Auditable trait (created / updated /
 * deleted) and explicitly for business events (sign-in, payment, void, refund, capacity override).
 */
class AuditLogger
{
    /** Never written to the log. */
    private const HIDDEN = ['password', 'remember_token', 'created_at', 'updated_at', 'active_flag'];

    public static function log(string $action, ?Model $model = null, ?string $description = null, ?array $old = null, ?array $new = null, ?int $userId = null): void
    {
        $request = app()->runningInConsole() && !app()->runningUnitTests() ? null : request();

        // auditable_id is numeric; models with a text key (e.g. Setting "school_phone") keep the key in the description
        $key = $model?->getKey();
        if ($key !== null && !is_int($key) && !ctype_digit((string) $key)) {
            $description = trim(($description ?? '') . " [{$key}]");
            $key = null;
        }

        AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'auditable_type' => $model ? class_basename($model) : null,
            'auditable_id' => $key,
            'description' => $description ? Str::limit($description, 250) : null,
            'old_values' => $old ? self::clean($old) : null,
            'new_values' => $new ? self::clean($new) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'created_at' => now(),
        ]);
    }

    private static function clean(array $values): array
    {
        $values = array_diff_key($values, array_flip(self::HIDDEN));

        // Long values (e.g. a base64 logo) are shortened so the log stays small
        return array_map(
            fn ($v) => is_string($v) && strlen($v) > 500 ? Str::limit($v, 100) . ' (' . strlen($v) . ' chars)' : $v,
            $values
        );
    }
}
