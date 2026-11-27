<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectClarification extends Model
{
    protected $fillable = [
        'project_id', 'type', 'field_key', 'question', 'options', 'user_answer', 'is_resolved',
    ];

    protected $casts = [
        'options' => 'array',
        'is_resolved' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}