<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallOutcome extends Model
{
    protected $fillable = ['code', 'label', 'is_connected', 'requires_followup_date', 'stage_action', 'is_active'];

    protected $casts = [
        'is_connected' => 'boolean',
        'requires_followup_date' => 'boolean',
        'is_active' => 'boolean',
    ];
}
