<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Designation extends Model
{
    use HasPublicId;

    protected $fillable = ['public_id', 'name', 'slug', 'requires_ceo_final', 'interview_probe', 'is_active'];

    protected $casts = [
        'requires_ceo_final' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function publicIdPrefix(): string
    {
        return 'DSG';
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(DesignationCriterion::class)->orderBy('sort_order');
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(DesignationRound::class)->orderBy('round_order');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }
}
