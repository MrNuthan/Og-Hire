<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasPublicId, IsImmutable;

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'actor_user_id',
        'action',
        'object_type',
        'object_id',
        'before_json',
        'after_json',
        'created_at',
    ];

    protected $casts = [
        'before_json' => 'array',
        'after_json' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function publicIdPrefix(): string
    {
        return 'AUD';
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
