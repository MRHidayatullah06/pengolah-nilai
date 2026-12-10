<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinalGrade extends Model
{
    protected $fillable = [
        'teaching_assignment_id',
        'student_id',
        'avg_pretest',
        'avg_formative',
        'avg_slm',
        'avg_additional',
        'asas_used_score',
        'final_score',
        'predikat',
        'competency_description',
        'status',
        'locked_at',
        'locked_by',
    ];

    protected function casts(): array
    {
        return [
            'avg_pretest' => 'float',
            'avg_formative' => 'float',
            'avg_slm' => 'float',
            'avg_additional' => 'float',
            'asas_used_score' => 'float',
            'final_score' => 'float',
            'locked_at' => 'datetime',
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

    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }
}