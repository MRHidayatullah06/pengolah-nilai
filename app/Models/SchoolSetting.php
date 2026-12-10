<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'alamat',
        'logo_url',
        'kepala_sekolah',
        'nip_kepala_sekolah',
        'kota_ttd',
        'default_paper_size',
        'default_orientation',
        'default_margins',
    ];

    protected function casts(): array
    {
        return [
            'default_margins' => 'array',
        ];
    }
}