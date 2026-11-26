<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resume extends Model
{
    use HasPublicId;

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'candidate_id',
        'version',
        'original_filename',
        'storage_filename',
        'storage_path',
        'mime_type',
        'file_size_bytes',
        'uploaded_by_user_id',
        'uploaded_at',
    ];

    protected $casts = [
        'version' => 'integer',
        'file_size_bytes' => 'integer',
        'uploaded_at' => 'datetime',
    ];

    protected static function publicIdPrefix(): string
    {
        return 'RES';
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
