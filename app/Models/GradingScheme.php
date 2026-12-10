<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradingScheme extends Model
{
    protected $fillable = [
        'academic_year_id',
        'subject_id',
        'bobot_pretest',
        'bobot_formatif',
        'bobot_slm',
        'bobot_tambahan',
        'bobot_asas',
        'rounding_mode',
        'katrol_policy',
    ];

    protected function casts(): array
    {
        return [
            'bobot_pretest' => 'float',
            'bobot_formatif' => 'float',
            'bobot_slm' => 'float',
            'bobot_tambahan' => 'float',
            'bobot_asas' => 'float',
            'katrol_policy' => 'array',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Mengambil skema bobot khusus mapel atau fallback ke skema global tahun ajaran.
     */
    public static function resolveFor(int $academicYearId, ?int $subjectId = null): ?self
    {
        if ($subjectId !== null) {
            $specific = static::where('academic_year_id', $academicYearId)
                ->where('subject_id', $subjectId)
                ->first();

            if ($specific) {
                return $specific;
            }
        }

        return static::where('academic_year_id', $academicYearId)
            ->whereNull('subject_id')
            ->first();
    }
}