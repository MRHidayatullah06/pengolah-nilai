<?php

namespace App\Services;

use App\Models\AsasScore;
use App\Models\GradeAuditLog;
use App\Models\GradingScheme;
use App\Models\KatrolLog;
use App\Models\TeachingAssignment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KatrolService
{
    /**
     * Menghitung simulasi hasil katrol untuk koleksi skor ASAS tanpa menyimpan ke database.
     *
     * @param  Collection<int, AsasScore>  $asasRows
     * @return array<int, array{student_id: int, raw: float|null, adjusted: float|null, delta: float}>
     */
    public function simulate(Collection $asasRows, string $method, array $params, array $policy = []): array
    {
        $minFloor = max(0.0, (float) ($policy['min_floor'] ?? 0));
        $maxCap = min(100.0, (float) ($policy['max_cap'] ?? 100));

        $validScores = $asasRows
            ->filter(fn ($r) => $r->raw_score !== null)
            ->map(fn ($r) => (float) $r->raw_score)
            ->values();

        if ($validScores->isEmpty()) {
            return [];
        }

        $xMin = (float) $validScores->min();
        $xMax = (float) $validScores->max();
        $xAvg = (float) $validScores->avg();

        $results = [];

        foreach ($asasRows as $row) {
            if ($row->raw_score === null) {
                $results[(int) $row->student_id] = [
                    'student_id' => (int) $row->student_id,
                    'raw' => null,
                    'adjusted' => null,
                    'delta' => 0.0,
                ];
                continue;
            }

            $x = (float) $row->raw_score;
            $y = $x;

            if ($method === 'linear_minmax') {
                $yMin = max($minFloor, min($maxCap, (float) ($params['target_min'] ?? 75)));
                $yMax = max($yMin, min($maxCap, (float) ($params['target_max'] ?? 95)));

                if ($xMax > $xMin) {
                    $y = $yMin + (($x - $xMin) / ($xMax - $xMin)) * ($yMax - $yMin);
                } else {
                    $y = $yMin;
                }
            } elseif ($method === 'bonus_cap') {
                $bonus = max(0.0, (float) ($params['bonus_points'] ?? 0));
                $cap = max($minFloor, min($maxCap, (float) ($params['cap_max'] ?? $maxCap)));
                $applyMode = $params['apply_mode'] ?? 'all'; // all | below_threshold
                $threshold = (float) ($params['threshold'] ?? 75);

                if ($applyMode === 'all' || $x < $threshold) {
                    // Jangan pernah menurunkan nilai siswa yang sudah di atas plafon
                    $y = max($x, min($cap, $x + $bonus));
                }
            } elseif ($method === 'target_average') {
                $cap = max($minFloor, min($maxCap, (float) ($params['cap_max'] ?? $maxCap)));
                $targetAvg = min($cap, max($minFloor, (float) ($params['target_avg'] ?? 78)));

                if ($xAvg < $targetAvg && $xAvg < $cap) {
                    $factor = ($targetAvg - $xAvg) / ($cap - $xAvg);
                    $y = max($x, min($cap, $x + $factor * ($cap - $x)));
                }
            }

            $yRounded = round(max($minFloor, min(100.0, $y)), 2);
            $delta = round($yRounded - $x, 2);

            $results[(int) $row->student_id] = [
                'student_id' => (int) $row->student_id,
                'raw' => $x,
                'adjusted' => $yRounded,
                'delta' => $delta,
            ];
        }

        return $results;
    }

    /**
     * Menerapkan dan menyimpan hasil katrol ke database beserta log audit.
     */
    public function applyKatrol(
        TeachingAssignment $assignment,
        string $method,
        array $params,
        string $reason,
        int $userId
    ): int {
        $scheme = GradingScheme::resolveFor($assignment->academic_year_id, $assignment->subject_id);
        $policy = $scheme?->katrol_policy ?? ['min_floor' => 0, 'max_cap' => 100, 'allow_teacher' => true];

        $asasRows = AsasScore::where('teaching_assignment_id', $assignment->id)->get();
        $simulated = $this->simulate($asasRows, $method, $params, $policy);

        if (empty($simulated)) {
            return 0;
        }

        return DB::transaction(function () use ($assignment, $asasRows, $simulated, $method, $params, $reason, $userId) {
            $affected = 0;

            foreach ($asasRows as $row) {
                $sim = $simulated[(int) $row->student_id] ?? null;
                if (! $sim || $sim['raw'] === null) {
                    continue;
                }

                $row->update([
                    'adjusted_score' => $sim['adjusted'],
                    'is_katrol_applied' => true,
                ]);

                if (abs($sim['delta']) > 0.001) {
                    $affected++;
                }
            }

            $log = KatrolLog::create([
                'teaching_assignment_id' => $assignment->id,
                'method' => $method,
                'parameters' => $params,
                'reason' => $reason,
                'affected_students_count' => $affected,
                'applied_by' => $userId,
                'created_at' => now(),
            ]);

            GradeAuditLog::create([
                'auditable_type' => KatrolLog::class,
                'auditable_id' => $log->id,
                'teaching_assignment_id' => $assignment->id,
                'action' => 'katrol',
                'old_values' => null,
                'new_values' => [
                    'method' => $method,
                    'parameters' => $params,
                    'affected_students' => $affected,
                ],
                'reason' => $reason,
                'user_id' => $userId,
                'created_at' => now(),
            ]);

            return $affected;
        });
    }

    /**
     * Mereset katrol sehingga nilai efektif kembali menggunakan nilai ASAS asli (raw_score).
     */
    public function resetKatrol(TeachingAssignment $assignment, string $reason, int $userId): void
    {
        DB::transaction(function () use ($assignment, $reason, $userId) {
            AsasScore::where('teaching_assignment_id', $assignment->id)->update([
                'adjusted_score' => null,
                'is_katrol_applied' => false,
            ]);

            $log = KatrolLog::create([
                'teaching_assignment_id' => $assignment->id,
                'method' => 'reset',
                'parameters' => null,
                'reason' => $reason,
                'affected_students_count' => 0,
                'applied_by' => $userId,
                'created_at' => now(),
            ]);

            GradeAuditLog::create([
                'auditable_type' => KatrolLog::class,
                'auditable_id' => $log->id,
                'teaching_assignment_id' => $assignment->id,
                'action' => 'reset_katrol',
                'old_values' => null,
                'new_values' => ['status' => 'reset_to_raw'],
                'reason' => $reason,
                'user_id' => $userId,
                'created_at' => now(),
            ]);
        });
    }
}