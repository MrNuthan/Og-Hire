<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignationCriterion extends Model
{
    protected $table = 'designation_criteria';

    protected $fillable = ['designation_id', 'criterion', 'description', 'weight', 'sort_order', 'is_active'];

    protected $casts = [
        'weight' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }
}
