<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['name', 'slug', 'is_system'];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function capabilities(): HasMany
    {
        return $this->hasMany(RoleCapability::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
