<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackScore extends Model
{
    protected $fillable = ['interview_feedback_id', 'designation_criterion_id', 'score'];

    protected $casts = [
        'score' => 'integer',
    ];

    public function feedback(): BelongsTo
    {
        return $this->belongsTo(InterviewFeedback::class, 'interview_feedback_id');
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(DesignationCriterion::class, 'designation_criterion_id');
    }
}
