<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditService
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'current_password',
        'new_password',
        'temporary_password',
        'remember_token',
        'token',
        'secret',
        'pan',
        'aadhaar',
        'bank_account',
        'account_number',
        'session',
        'credentials',
    ];

    public function record(
        ?User $actor,
        string $action,
        string $objectType,
        string|int $objectId,
        ?array $before = null,
        ?array $after = null
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => (string) $objectId,
            'before_json' => $before !== null ? $this->redact($before) : null,
            'after_json' => $after !== null ? $this->redact($after) : null,
            'created_at' => now(),
        ]);
    }

    public function redact(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            $lower = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::SENSITIVE_KEYS as $needle) {
                if (str_contains($lower, $needle)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = $this->redact($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
