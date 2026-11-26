<?php

namespace App\Models\Concerns;

use App\Exceptions\ImmutableRecordException;

trait IsImmutable
{
    protected static function bootIsImmutable(): void
    {
        static::updating(function (): void {
            throw new ImmutableRecordException(static::class . ' records are append-only and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new ImmutableRecordException(static::class . ' records cannot be deleted.');
        });
    }
}
