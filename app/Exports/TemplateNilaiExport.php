<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TemplateNilaiExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(
        private readonly string $sheetTitle,
        private readonly Collection $students,
        private readonly array $existingMap = []
    ) {}

    public function title(): string
    {
        $clean = preg_replace('/[^A-Za-z0-9\-_ ]/', '', $this->sheetTitle);
        return substr($clean ?: 'Template_Nilai', 0, 31);
    }

    public function headings(): array
    {
        return [
            'no',
            'nis',
            'nama_siswa',
            'nilai',
            'catatan_observasi',
        ];
    }

    public function array(): array
    {
        $data = [];

        foreach ($this->students as $idx => $student) {
            $existing = $this->existingMap[$student->id] ?? null;
            $data[] = [
                $idx + 1,
                $student->nis,
                $student->nama_lengkap,
                $existing['score'] ?? '',
                $existing['note'] ?? '',
            ];
        }

        return $data;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0F766E'],
                ],
            ],
        ];
    }
}