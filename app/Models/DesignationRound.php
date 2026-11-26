<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DesignationRound extends Model
{
    protected $fillable = ['designation_id', 'round_name', 'round_order', 'is_deciding', 'is_ceo_final', 'is_active'];

    protected $casts = [
        'round_order' => 'integer',
        'is_deciding' => 'boolean',
        'is_ceo_final' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }
}
