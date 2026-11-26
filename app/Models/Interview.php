<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Interview extends Model
{
    use HasPublicId;

    protected $fillable = [
        'public_id',
        'candidate_id',
        'designation_round_id',
        'scheduled_at',
        'mode',
        'status',
        'rescheduled_from_id',
        'reschedule_reason',
        'created_by_user_id',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
    ];

    protected static function publicIdPrefix(): string
    {
        return 'ITV';
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(DesignationRound::class, 'designation_round_id');
    }

    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_from_id');
    }

    public function rescheduledTo(): HasOne
    {
        return $this->hasOne(self::class, 'rescheduled_from_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function panelMembers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'interview_panel_members', 'interview_id', 'user_id')
            ->withTimestamps();
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(InterviewFeedback::class);
    }
}
