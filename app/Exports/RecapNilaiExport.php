<?php

namespace App\Exports;

use App\Models\TeachingAssignment;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RecapNilaiExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(
        private readonly TeachingAssignment $assignment,
        private readonly array $recap
    ) {}

    public function title(): string
    {
        $kelas = preg_replace('/[^A-Za-z0-9\-]/', '_', $this->assignment->schoolClass->nama_kelas ?? 'Kelas');
        return substr("Rekap_{$kelas}", 0, 31);
    }

    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'NISN',
            'Nama Lengkap Siswa',
            'L/P',
            'Rata-Rata Pre-Test',
            'Rata-Rata Formatif',
            'Rata-Rata SLM',
            'Rata-Rata Tambahan',
            'ASAS Asli',
            'Status Katrol',
            'ASAS Efektif',
            'Nilai Akhir',
            'Predikat',
            'Status Rapor',
            'Deskripsi Capaian Kompetensi',
        ];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->recap['rows'] ?? [] as $idx => $row) {
            $st = $row['student'];
            $rows[] = [
                $idx + 1,
                $st->nis,
                $st->nisn ?? '-',
                $st->nama_lengkap,
                $st->jenis_kelamin,
                $row['avg_pretest'] ?? '-',
                $row['avg_formative'] ?? '-',
                $row['avg_slm'] ?? '-',
                $row['avg_additional'] ?? '-',
                $row['asas_raw'] ?? '-',
                $row['is_katrol'] ? 'Ya (Dikatrol)' : 'Tidak (Asli)',
                $row['asas_used'] ?? '-',
                $row['final_score'],
                $row['predikat'],
                strtoupper($row['status'] ?? 'draft'),
                $row['description'],
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4F46E5'],
                ],
            ],
        ];
    }
}