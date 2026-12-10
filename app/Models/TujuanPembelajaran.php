<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TujuanPembelajaran extends Model
{
    protected $fillable = [
        'capaian_pembelajaran_id',
        'academic_year_id',
        'kode_tp',
        'deskripsi',
        'urutan',
    ];

    public function capaianPembelajaran(): BelongsTo
    {
        return $this->belongsTo(CapaianPembelajaran::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function kktpRule(): HasOne
    {
        return $this->hasOne(KktpRule::class);
    }

    public function assessments(): BelongsToMany
    {
        return $this->belongsToMany(Assessment::class, 'assessment_tp');
    }
}