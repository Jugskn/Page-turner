<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;
use OwenIt\Auditing\Models\Audit;

class AuditLogger
{
    /** Morph target when no model exists (e.g. failed login for unknown email). */
    private const SYSTEM_AUDITABLE_ID = 0;

    public function record(
        string $event,
        ?Model $auditable = null,
        array $oldValues = [],
        array $newValues = [],
        ?string $tags = null,
    ): Audit {
        $user = auth()->user();
        [$auditableType, $auditableId] = $this->resolveAuditable($auditable, $event, $newValues);

        $payload = [
            'user_type' => $user ? $user::class : null,
            'user_id' => $user?->id,
            'event' => $event,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'url' => Request::fullUrl(),
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'tags' => $tags,
        ];

        $payload['checksum'] = $this->checksum($payload);

        return Audit::query()->create($payload);
    }

    /**
     * @param  array<string, mixed>  $newValues
     * @return array{0: class-string, 1: int}
     */
    protected function resolveAuditable(?Model $auditable, string $event, array $newValues): array
    {
        if ($auditable !== null) {
            return [$auditable::class, (int) $auditable->getKey()];
        }

        $actor = auth()->user();
        if ($actor instanceof Model) {
            return [$actor::class, (int) $actor->getKey()];
        }

        if ($event === 'login_failed' && ! empty($newValues['email'])) {
            $userId = User::query()->where('email', $newValues['email'])->value('id');
            if ($userId !== null) {
                return [User::class, (int) $userId];
            }
        }

        return [User::class, self::SYSTEM_AUDITABLE_ID];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function checksum(array $payload): string
    {
        return hash('sha256', json_encode([
            $payload['event'],
            $payload['auditable_type'],
            $payload['auditable_id'],
            $payload['old_values'],
            $payload['new_values'],
            $payload['ip_address'],
            now()->toIso8601String(),
        ]));
    }
}
