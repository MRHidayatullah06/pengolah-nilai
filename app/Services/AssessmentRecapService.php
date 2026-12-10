<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\FinalGrade;
use App\Models\TeachingAssignment;
use App\Models\TujuanPembelajaran;
use Illuminate\Support\Collection;

class AssessmentRecapService
{
    /**
     * Mengecek apakah penugasan mengajar sudah berstatus final atau terkunci.
     */
    public function isAssignmentLocked(int $teachingAssignmentId): bool
    {
        return FinalGrade::where('teaching_assignment_id', $teachingAssignmentId)
            ->whereIn('status', ['final', 'locked'])
            ->exists();
    }

    /**
     * Mengambil daftar Tujuan Pembelajaran (TP) yang relevan dengan mapel, fase kelas, dan tahun ajaran.
     */
    public function getRelevantTps(TeachingAssignment $assignment): Collection
    {
        $fase = $assignment->schoolClass?->fase;

        return TujuanPembelajaran::with(['capaianPembelajaran', 'kktpRule'])
            ->where('academic_year_id', $assignment->academic_year_id)
            ->whereHas('capaianPembelajaran', function ($q) use ($assignment, $fase) {
                $q->where('subject_id', $assignment->subject_id);
                if ($fase) {
                    $q->where('fase', $fase);
                }
            })
            ->orderBy('urutan')
            ->orderBy('kode_tp')
            ->get();
    }

    /**
     * Menyusun matriks ketercapaian KKTP per siswa dan per TP berdasarkan penilaian Formatif
     * (serta Penilaian Tambahan yang diatur masuk ke komponen Formatif).
     */
    public function buildTpMatrix(TeachingAssignment $assignment, Collection $students, Collection $tps): array
    {
        $assessments = Assessment::with(['tujuanPembelajarans', 'scores'])
            ->where('teaching_assignment_id', $assignment->id)
            ->where(function ($q) {
                $q->where('category', 'formative')
                    ->orWhere(function ($sub) {
                        $sub->where('category', 'additional')
                            ->where('calculation_role', 'include_formative');
                    });
            })
            ->get();

        $matrix = [];

        foreach ($students as $student) {
            $studentTpData = [];
            $passedCount = 0;
            $evaluatedCount = 0;

            foreach ($tps as $tp) {
                $tpAssessments = $assessments->filter(
                    fn (Assessment $a) => $a->tujuanPembelajarans->contains('id', $tp->id)
                );

                $scores = $tpAssessments->map(function (Assessment $a) use ($student) {
                    return $a->scores->firstWhere('student_id', $student->id)?->score;
                })->filter(fn ($val) => $val !== null);

                if ($scores->isEmpty()) {
                    $studentTpData[$tp->id] = [
                        'avg' => null,
                        'status' => 'Belum Dinilai',
                        'passed' => null,
                        'label' => 'Belum ada nilai masuk',
                    ];
                    continue;
                }

                $avg = round((float) $scores->avg(), 1);
                $evaluatedCount++;

                if ($tp->kktpRule) {
                    $eval = $tp->kktpRule->evaluateScore($avg);
                } else {
                    $passed = $avg >= 75;
                    $eval = [
                        'status' => $passed ? 'Tercapai' : 'Belum Tercapai',
                        'label' => $passed ? 'Tuntas KKTP default' : 'Perlu bimbingan',
                        'passed' => $passed,
                    ];
                }

                if ($eval['passed']) {
                    $passedCount++;
                }

                $studentTpData[$tp->id] = [
                    'avg' => $avg,
                    'status' => $eval['status'],
                    'passed' => $eval['passed'],
                    'label' => $eval['label'],
                ];
            }

            $matrix[$student->id] = [
                'tps' => $studentTpData,
                'passed_count' => $passedCount,
                'evaluated_count' => $evaluatedCount,
                'total_tps' => $tps->count(),
            ];
        }

        return $matrix;
    }

    /**
     * Menyusun rekap Penilaian Tambahan (Proses, Kemampuan, Pemahaman) per siswa.
     */
    public function buildAdditionalRecap(TeachingAssignment $assignment, Collection $students): array
    {
        $items = Assessment::with(['scores', 'additionalType', 'tujuanPembelajarans'])
            ->where('teaching_assignment_id', $assignment->id)
            ->where('category', 'additional')
            ->orderBy('assessment_date')
            ->get();

        $recap = [];

        foreach ($students as $student) {
            $focusBuckets = [
                'proses' => [],
                'kemampuan' => [],
                'pemahaman' => [],
            ];
            $allScores = [];
            $notes = [];

            foreach ($items as $item) {
                $scoreRow = $item->scores->firstWhere('student_id', $student->id);
                if (! $scoreRow) {
                    continue;
                }

                if ($scoreRow->score !== null) {
                    $val = (float) $scoreRow->score;
                    $allScores[] = $val;

                    foreach ($item->focus_tags ?? [] as $tag) {
                        if (isset($focusBuckets[$tag])) {
                            $focusBuckets[$tag][] = $val;
                        }
                    }
                }

                if (! empty($scoreRow->observation_note)) {
                    $notes[] = "[{$item->title}] {$scoreRow->observation_note}";
                }
            }

            $recap[$student->id] = [
                'participated_count' => count($allScores),
                'total_items' => $items->count(),
                'avg_overall' => count($allScores) > 0 ? round(array_sum($allScores) / count($allScores), 1) : null,
                'avg_proses' => count($focusBuckets['proses']) > 0 ? round(array_sum($focusBuckets['proses']) / count($focusBuckets['proses']), 1) : null,
                'avg_kemampuan' => count($focusBuckets['kemampuan']) > 0 ? round(array_sum($focusBuckets['kemampuan']) / count($focusBuckets['kemampuan']), 1) : null,
                'avg_pemahaman' => count($focusBuckets['pemahaman']) > 0 ? round(array_sum($focusBuckets['pemahaman']) / count($focusBuckets['pemahaman']), 1) : null,
                'notes' => $notes,
            ];
        }

        return $recap;
    }
}