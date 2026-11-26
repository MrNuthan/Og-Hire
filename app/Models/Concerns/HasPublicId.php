<?php

namespace App\Models\Concerns;

use App\Support\PublicId;
use Illuminate\Database\Eloquent\Model;

trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->public_id)) {
                $model->public_id = PublicId::generate(static::publicIdPrefix());
            }
        });
    }

    abstract protected static function publicIdPrefix(): string;
}
