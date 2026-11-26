<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateImportRow extends Model
{
    public $timestamps = false;

    protected $fillable = ['batch_id', 'row_number', 'action', 'raw_json', 'candidate_id', 'error_message', 'created_at'];

    protected $casts = [
        'row_number' => 'integer',
        'raw_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(CandidateImportBatch::class, 'batch_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
