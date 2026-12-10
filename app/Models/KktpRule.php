<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KktpRule extends Model
{
    protected $fillable = [
        'tujuan_pembelajaran_id',
        'tipe',
        'batas_tuntas',
        'interval_config',
    ];

    protected function casts(): array
    {
        return [
            'batas_tuntas' => 'float',
            'interval_config' => 'array',
        ];
    }

    public function tujuanPembelajaran(): BelongsTo
    {
        return $this->belongsTo(TujuanPembelajaran::class);
    }

    /**
     * Mengevaluasi skor siswa berdasarkan aturan interval atau batas tuntas KKTP.
     */
    public function evaluateScore(float $score): array
    {
        if (! empty($this->interval_config) && is_array($this->interval_config)) {
            foreach ($this->interval_config as $range) {
                if ($score >= (float) ($range['min'] ?? 0) && $score <= (float) ($range['max'] ?? 100)) {
                    return [
                        'status' => $range['status'] ?? ($score >= $this->batas_tuntas ? 'Tercapai' : 'Belum Tercapai'),
                        'label' => $range['label'] ?? '',
                        'passed' => $score >= $this->batas_tuntas,
                    ];
                }
            }
        }

        $passed = $score >= $this->batas_tuntas;

        return [
            'status' => $passed ? 'Tercapai' : 'Belum Tercapai',
            'label' => $passed ? 'Mampu menguasai kompetensi dengan baik' : 'Perlu bimbingan pada kompetensi ini',
            'passed' => $passed,
        ];
    }
}