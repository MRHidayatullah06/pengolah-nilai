<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsasScore extends Model
{
    protected $fillable = [
        'teaching_assignment_id',
        'student_id',
        'raw_score',
        'adjusted_score',
        'is_katrol_applied',
    ];

    protected function casts(): array
    {
        return [
            'raw_score' => 'float',
            'adjusted_score' => 'float',
            'is_katrol_applied' => 'boolean',
        ];
    }

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function getEffectiveScoreAttribute(): ?float
    {
        if ($this->is_katrol_applied && $this->adjusted_score !== null) {
            return $this->adjusted_score;
        }

        return $this->raw_score;
    }
}