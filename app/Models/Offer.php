<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Offer extends Model
{
    use HasPublicId;

    protected $fillable = [
        'public_id',
        'candidate_id',
        'previous_offer_id',
        'proposal_version',
        'proposed_ctc',
        'proposal_notes',
        'proposed_by_user_id',
        'proposed_at',
        'status',
        'decided_by_user_id',
        'decided_at',
        'decision_notes',
    ];

    protected $casts = [
        'proposal_version' => 'integer',
        'proposed_ctc' => 'decimal:2',
        'proposed_at' => 'datetime',
        'decided_at' => 'datetime',
    ];

    protected static function publicIdPrefix(): string
    {
        return 'OFR';
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function previousOffer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_offer_id');
    }

    public function nextProposal(): HasOne
    {
        return $this->hasOne(self::class, 'previous_offer_id');
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by_user_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_user_id');
    }
}
