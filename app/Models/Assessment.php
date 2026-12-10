<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    protected $fillable = [
        'teaching_assignment_id',
        'category',
        'title',
        'assessment_date',
        'additional_type_id',
        'focus_tags',
        'calculation_role',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'focus_tags' => 'array',
        ];
    }

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function additionalType(): BelongsTo
    {
        return $this->belongsTo(AdditionalAssessmentType::class, 'additional_type_id');
    }

    public function tujuanPembelajarans(): BelongsToMany
    {
        return $this->belongsToMany(TujuanPembelajaran::class, 'assessment_tp');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}