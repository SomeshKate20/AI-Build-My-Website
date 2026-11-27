<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectSource extends Model
{
    protected $fillable = [
        'project_id', 'type', 'raw_input', 'extracted_data', 'status', 'status_note',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}