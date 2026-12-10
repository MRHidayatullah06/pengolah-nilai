<?php

namespace App\Imports;

use App\Models\AsasScore;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\TeachingAssignment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class NilaiImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $skippedCount = 0;

    /** @var array<int, string> */
    public array $rowErrors = [];

    public function __construct(
        private readonly TeachingAssignment $assignment,
        private readonly ?Assessment $assessment = null // null berarti targetnya adalah ASAS Raw Score
    ) {}

    public function collection(Collection $rows): void
    {
        $studentsByNis = $this->assignment->schoolClass?->students()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn ($s) => trim((string) $s->nis)) ?? collect();

        DB::transaction(function () use ($rows, $studentsByNis) {
            foreach ($rows as $index => $row) {
                $excelRowNumber = $index + 2; // Baris 1 adalah header
                $nis = trim((string) ($row['nis'] ?? ''));

                if ($nis === '') {
                    continue;
                }

                $student = $studentsByNis->get($nis);
                if (! $student) {
                    $this->skippedCount++;
                    $this->rowErrors[] = "Baris {$excelRowNumber}: NIS '{$nis}' tidak ditemukan pada kelas ini.";
                    continue;
                }

                $rawNilai = $row['nilai'] ?? null;
                if ($rawNilai === null || trim((string) $rawNilai) === '') {
                    // Baris kosong diabaikan tanpa menimpa data lama
                    continue;
                }

                $normalized = str_replace(',', '.', trim((string) $rawNilai));
                if (! is_numeric($normalized)) {
                    $this->skippedCount++;
                    $this->rowErrors[] = "Baris {$excelRowNumber} ({$student->nama_lengkap}): Nilai '{$rawNilai}' bukan angka valid.";
                    continue;
                }

                $score = round((float) $normalized, 2);
                if ($score < 0 || $score > 100) {
                    $this->skippedCount++;
                    $this->rowErrors[] = "Baris {$excelRowNumber} ({$student->nama_lengkap}): Nilai {$score} di luar rentang 0–100.";
                    continue;
                }

                $note = trim((string) ($row['catatan_observasi'] ?? $row['catatan'] ?? '')) ?: null;

                if ($this->assessment !== null) {
                    AssessmentScore::updateOrCreate(
                        [
                            'assessment_id' => $this->assessment->id,
                            'student_id' => $student->id,
                        ],
                        [
                            'score' => $score,
                            'observation_note' => $note,
                        ]
                    );
                } else {
                    $existing = AsasScore::where('teaching_assignment_id', $this->assignment->id)
                        ->where('student_id', $student->id)
                        ->first();

                    $rawChanged = ! $existing || (float) ($existing->raw_score ?? -1) !== $score;

                    AsasScore::updateOrCreate(
                        [
                            'teaching_assignment_id' => $this->assignment->id,
                            'student_id' => $student->id,
                        ],
                        [
                            'raw_score' => $score,
                            'adjusted_score' => $rawChanged ? null : $existing->adjusted_score,
                            'is_katrol_applied' => $rawChanged ? false : $existing->is_katrol_applied,
                        ]
                    );
                }

                $this->importedCount++;
            }
        });
    }
}