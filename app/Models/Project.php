<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'slug', 'business_name', 'city', 'status', 'theme', 'selected_place',
    ];

    protected $casts = [
        'selected_place' => 'array',
    ];

    public function sources(): HasMany
    {
        return $this->hasMany(ProjectSource::class);
    }

    public function clarifications(): HasMany
    {
        return $this->hasMany(ProjectClarification::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class)->orderBy('sort_order');
    }
}