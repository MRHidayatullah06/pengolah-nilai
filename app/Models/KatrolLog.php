<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KatrolLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'teaching_assignment_id',
        'method',
        'parameters',
        'reason',
        'affected_students_count',
        'applied_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'parameters' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function applier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }
}