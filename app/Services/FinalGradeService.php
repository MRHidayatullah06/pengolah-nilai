<?php

namespace App\Services;

use App\Models\AsasScore;
use App\Models\Assessment;
use App\Models\FinalGrade;
use App\Models\GradeAuditLog;
use App\Models\GradingScheme;
use App\Models\TeachingAssignment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinalGradeService
{
    public function __construct(
        private readonly AssessmentRecapService $recapService
    ) {}

    /**
     * Menghitung rincian nilai akhir seluruh siswa pada penugasan mengajar tertentu.
     */
    public function buildRecap(TeachingAssignment $assignment): array
    {
        $students = $assignment->schoolClass?->students()
            ->where('is_active', true)
            ->get() ?? collect();

        $scheme = GradingScheme::resolveFor($assignment->academic_year_id, $assignment->subject_id);
        $relevantTps = $this->recapService->getRelevantTps($assignment);
        $tpMatrix = $students->isNotEmpty() && $relevantTps->isNotEmpty()
            ? $this->recapService->buildTpMatrix($assignment, $students, $relevantTps)
            : [];

        $assessments = Assessment::with('scores')
            ->where('teaching_assignment_id', $assignment->id)
            ->get();

        $asasByStudent = AsasScore::where('teaching_assignment_id', $assignment->id)
            ->get()
            ->keyBy('student_id');

        $snapshots = FinalGrade::where('teaching_assignment_id', $assignment->id)
            ->get()
            ->keyBy('student_id');

        $isLocked = $snapshots->contains(fn (FinalGrade $fg) => in_array($fg->status, ['final', 'locked'], true));

        $wPre = (float) ($scheme?->bobot_pretest ?? 0);
        $wForm = (float) ($scheme?->bobot_formatif ?? 30);
        $wSlm = (float) ($scheme?->bobot_slm ?? 30);
        $wTamb = (float) ($scheme?->bobot_tambahan ?? 10);
        $wAsas = (float) ($scheme?->bobot_asas ?? 30);
        $roundingMode = $scheme?->rounding_mode ?? 'integer';

        $rows = [];

        foreach ($students as $student) {
            $sid = (int) $student->id;

            // 1. Rata-rata Pre-Test
            $avgPre = $this->averageStudentAssessments(
                $assessments->where('category', 'pretest'),
                $sid
            );

            // 2. Rata-rata Formatif (termasuk Penilaian Tambahan dengan role include_formative)
            $formativePool = $assessments->filter(function (Assessment $a) {
                return $a->category === 'formative'
                    || ($a->category === 'additional' && $a->calculation_role === 'include_formative');
            });
            $avgForm = $this->averageStudentAssessments($formativePool, $sid);

            // 3. Rata-rata SLM
            $avgSlm = $this->averageStudentAssessments(
                $assessments->where('category', 'slm'),
                $sid
            );

            // 4. Rata-rata Penilaian Tambahan tersendiri (separate_component)
            $tambahanPool = $assessments->filter(
                fn (Assessment $a) => $a->category === 'additional' && $a->calculation_role === 'separate_component'
            );
            $avgTamb = $this->averageStudentAssessments($tambahanPool, $sid);

            // 5. Skor ASAS (Asli vs Terkatrol)
            $asasRow = $asasByStudent->get($sid);
            $asasRaw = $asasRow?->raw_score !== null ? (float) $asasRow->raw_score : null;
            $asasAdj = ($asasRow && $asasRow->is_katrol_applied && $asasRow->adjusted_score !== null)
                ? (float) $asasRow->adjusted_score
                : null;
            $asasUsed = $asasAdj ?? $asasRaw;

            // 6. Kalkulasi Nilai Akhir Berbobot
            $weightedSum =
                ($wPre * ($avgPre ?? 0.0)) +
                ($wForm * ($avgForm ?? 0.0)) +
                ($wSlm * ($avgSlm ?? 0.0)) +
                ($wTamb * ($avgTamb ?? 0.0)) +
                ($wAsas * ($asasUsed ?? 0.0));

            $rawFinal = $weightedSum / 100.0;
            $finalScore = $this->applyRounding($rawFinal, $roundingMode);

            $snapshot = $snapshots->get($sid);

            // Jika sudah terkunci, gunakan nilai snapshot yang disahkan
            $displayFinal = ($isLocked && $snapshot && $snapshot->final_score !== null)
                ? (float) $snapshot->final_score
                : $finalScore;

            $predikat = ($isLocked && $snapshot && $snapshot->predikat)
                ? $snapshot->predikat
                : $this->determinePredikat($displayFinal);

            $autoDescription = $this->generateCompetencyDescription($tpMatrix[$sid] ?? null, $relevantTps);
            $description = ($snapshot && ! empty($snapshot->competency_description))
                ? $snapshot->competency_description
                : $autoDescription;

            $rows[] = [
                'student' => $student,
                'avg_pretest' => $avgPre,
                'avg_formative' => $avgForm,
                'avg_slm' => $avgSlm,
                'avg_additional' => $avgTamb,
                'asas_raw' => $asasRaw,
                'asas_adjusted' => $asasAdj,
                'is_katrol' => (bool) ($asasRow?->is_katrol_applied ?? false),
                'asas_used' => $asasUsed,
                'final_score' => $displayFinal,
                'predikat' => $predikat,
                'description' => $description,
                'status' => $snapshot?->status ?? 'draft',
            ];
        }

        return [
            'scheme' => $scheme,
            'is_locked' => $isLocked,
            'rows' => $rows,
        ];
    }

    /**
     * Mengesahkan dan mengunci snapshot Nilai Akhir ke tabel final_grades.
     */
    public function finalize(TeachingAssignment $assignment, array $customDescriptions, int $userId): int
    {
        $recap = $this->buildRecap($assignment);

        return DB::transaction(function () use ($assignment, $recap, $customDescriptions, $userId) {
            $now = now();
            $count = 0;

            foreach ($recap['rows'] as $row) {
                $sid = (int) $row['student']->id;
                $desc = trim((string) ($customDescriptions[$sid] ?? $row['description']));

                FinalGrade::updateOrCreate(
                    [
                        'teaching_assignment_id' => $assignment->id,
                        'student_id' => $sid,
                    ],
                    [
                        'avg_pretest' => $row['avg_pretest'],
                        'avg_formative' => $row['avg_formative'],
                        'avg_slm' => $row['avg_slm'],
                        'avg_additional' => $row['avg_additional'],
                        'asas_used_score' => $row['asas_used'],
                        'final_score' => $row['final_score'],
                        'predikat' => $row['predikat'],
                        'competency_description' => $desc,
                        'status' => 'locked',
                        'locked_at' => $now,
                        'locked_by' => $userId,
                    ]
                );

                $count++;
            }

            GradeAuditLog::create([
                'auditable_type' => FinalGrade::class,
                'auditable_id' => null,
                'teaching_assignment_id' => $assignment->id,
                'action' => 'finalize',
                'old_values' => ['status' => 'draft'],
                'new_values' => ['status' => 'locked', 'students_count' => $count],
                'reason' => "Finalisasi & penguncian nilai akhir ({$count} siswa)",
                'user_id' => $userId,
                'created_at' => $now,
            ]);

            return $count;
        });
    }

    /**
     * Membuka kunci nilai yang sudah difinalisasi (Khusus Admin dengan alasan wajib).
     */
    public function unlock(TeachingAssignment $assignment, string $reason, int $userId): void
    {
        DB::transaction(function () use ($assignment, $reason, $userId) {
            FinalGrade::where('teaching_assignment_id', $assignment->id)->update([
                'status' => 'draft',
                'locked_at' => null,
                'locked_by' => null,
            ]);

            GradeAuditLog::create([
                'auditable_type' => FinalGrade::class,
                'auditable_id' => null,
                'teaching_assignment_id' => $assignment->id,
                'action' => 'unlock',
                'old_values' => ['status' => 'locked'],
                'new_values' => ['status' => 'draft'],
                'reason' => $reason,
                'user_id' => $userId,
                'created_at' => now(),
            ]);
        });
    }

    private function averageStudentAssessments(Collection $pool, int $studentId): ?float
    {
        $scores = $pool->map(function (Assessment $a) use ($studentId) {
            return $a->scores->firstWhere('student_id', $studentId)?->score;
        })->filter(fn ($v) => $v !== null);

        if ($scores->isEmpty()) {
            return null;
        }

        return round((float) $scores->avg(), 2);
    }

    private function applyRounding(float $value, string $mode): float
    {
        return match ($mode) {
            'one_decimal' => round($value, 1),
            'two_decimals' => round($value, 2),
            default => (float) round($value, 0),
        };
    }

    private function determinePredikat(float $score): string
    {
        return match (true) {
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            default => 'D',
        };
    }

    private function generateCompetencyDescription(?array $studentTpRow, Collection $tps): string
    {
        if (! $studentTpRow || $tps->isEmpty()) {
            return 'Menunjukkan perkembangan penguasaan kompetensi sesuai capaian pembelajaran semester berjalan.';
        }

        $achieved = [];
        $needsSupport = [];

        foreach ($tps as $tp) {
            $cell = $studentTpRow['tps'][$tp->id] ?? null;
            if (! $cell || $cell['avg'] === null) {
                continue;
            }

            $shortDesc = mb_strtolower(rtrim($tp->deskripsi, '.'));
            if ($cell['passed'] === true) {
                $achieved[] = $shortDesc;
            } else {
                $needsSupport[] = $shortDesc;
            }
        }

        $parts = [];
        if (! empty($achieved)) {
            $parts[] = 'Menunjukkan penguasaan yang baik dalam ' . implode('; ', $achieved) . '.';
        }
        if (! empty($needsSupport)) {
            $parts[] = 'Perlu pendampingan lebih lanjut dalam ' . implode('; ', $needsSupport) . '.';
        }

        return ! empty($parts)
            ? implode(' ', $parts)
            : 'Menunjukkan perkembangan penguasaan kompetensi sesuai capaian pembelajaran semester berjalan.';
    }
}