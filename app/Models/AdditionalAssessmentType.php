<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdditionalAssessmentType extends Model
{
    protected $fillable = [
        'nama_tipe',
        'default_focuses',
        'is_system',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_focuses' => 'array',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'additional_type_id');
    }
}