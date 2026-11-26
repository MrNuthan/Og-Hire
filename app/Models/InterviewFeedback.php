<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InterviewFeedback extends Model
{
    protected $table = 'interview_feedback';

    public $timestamps = false;

    protected $fillable = ['interview_id', 'panel_user_id', 'verdict', 'notes', 'submitted_at'];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    public function interview(): BelongsTo
    {
        return $this->belongsTo(Interview::class);
    }

    public function panelUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'panel_user_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(FeedbackScore::class, 'interview_feedback_id');
    }
}
