<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\IsImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallLog extends Model
{
    use HasPublicId, IsImmutable;

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'candidate_id',
        'outcome_id',
        'attempt_no',
        'remarks',
        'next_call_date',
        'logged_by_user_id',
        'logged_at',
    ];

    protected $casts = [
        'attempt_no' => 'integer',
        'next_call_date' => 'date',
        'logged_at' => 'datetime',
    ];

    protected static function publicIdPrefix(): string
    {
        return 'CAL';
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function outcome(): BelongsTo
    {
        return $this->belongsTo(CallOutcome::class, 'outcome_id');
    }

    public function loggedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'logged_by_user_id');
    }
}
