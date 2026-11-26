<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidate extends Model
{
    use HasPublicId;

    protected $fillable = [
        'public_id',
        'name',
        'mobile_raw',
        'mobile_normalized',
        'has_missing_mobile',
        'email',
        'city',
        'designation_id',
        'stage',
        'assigned_to_user_id',
        'screening_summary',
        'current_ctc',
        'expected_ctc',
        'notice_period_days',
        'call_attempts',
        'last_called_at',
        'next_followup_date',
        'is_active',
        'inactive_reason',
        'merged_into_candidate_id',
    ];

    protected $casts = [
        'has_missing_mobile' => 'boolean',
        'current_ctc' => 'decimal:2',
        'expected_ctc' => 'decimal:2',
        'notice_period_days' => 'integer',
        'call_attempts' => 'integer',
        'last_called_at' => 'datetime',
        'next_followup_date' => 'date',
        'is_active' => 'boolean',
    ];

    protected static function publicIdPrefix(): string
    {
        return 'CND';
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_candidate_id');
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(CandidateStageHistory::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(CandidateAssignment::class);
    }

    public function callLogs(): HasMany
    {
        return $this->hasMany(CallLog::class)->orderByDesc('logged_at');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class)->orderByDesc('scheduled_at');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class)->orderByDesc('proposal_version');
    }

    public function resumes(): HasMany
    {
        return $this->hasMany(Resume::class)->orderByDesc('version');
    }
}
