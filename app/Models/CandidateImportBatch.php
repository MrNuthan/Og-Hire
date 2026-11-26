<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CandidateImportBatch extends Model
{
    use HasPublicId;

    protected $fillable = ['public_id', 'uploaded_by_user_id', 'file_name', 'file_hash', 'status', 'summary_json', 'committed_at'];

    protected $casts = [
        'summary_json' => 'array',
        'committed_at' => 'datetime',
    ];

    protected static function publicIdPrefix(): string
    {
        return 'IMP';
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(CandidateImportRow::class, 'batch_id');
    }
}
