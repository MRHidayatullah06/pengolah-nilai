<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class KurikulumMerdekaCalculationTest extends TestCase
{
    /**
     * Simulasi validasi skema bobot wajib 100% (Tahap 3)
     */
    private function isValidWeightScheme(array $weights): bool
    {
        return round(array_sum($weights), 2) === 100.00;
    }

    /**
     * Simulasi 3 Metode Katrol Nilai ASAS (Tahap 5):
     * 1. linear_minmax
     * 2. bonus_plafon
     * 3. target_rata_rata
     */
    private function hitungKatrol(float $nilaiAsli, string $metode, array $params): float
    {
        $hasil = match ($metode) {
            'linear_minmax' => $params['min_lama'] === $params['max_lama']
                ? $params['min_baru']
                : $params['min_baru'] + (($nilaiAsli - $params['min_lama']) / ($params['max_lama'] - $params['min_lama'])) * ($params['max_baru'] - $params['min_baru']),

            'bonus_plafon' => min($params['plafon'], $nilaiAsli + $params['bonus']),

            'target_rata_rata' => $nilaiAsli + ($params['target_rata'] - $params['rata_sekarang']),

            default => $nilaiAsli,
        };

        // Pastikan nilai akhir selalu berada pada rentang 0 - 100
        return round(max(0, min(100, $hasil)), 2);
    }

    public function test_validasi_skema_bobot_wajib_100_persen(): void
    {
        $this->assertTrue($this->isValidWeightScheme([
            'formatif' => 40,
            'slm' => 30,
            'asas' => 20,
            'tambahan' => 10,
        ]));

        $this->assertFalse($this->isValidWeightScheme([
            'formatif' => 40,
            'slm' => 30,
            'asas' => 20,
        ]));
    }

    public function test_katrol_metode_1_linear_minmax(): void
    {
        $params = [
            'min_lama' => 40,
            'max_lama' => 80,
            'min_baru' => 70,
            'max_baru' => 95,
        ];

        $this->assertEquals(70.00, $this->hitungKatrol(40, 'linear_minmax', $params));
        $this->assertEquals(82.50, $this->hitungKatrol(60, 'linear_minmax', $params));
        $this->assertEquals(95.00, $this->hitungKatrol(80, 'linear_minmax', $params));
    }

    public function test_katrol_metode_2_bonus_dengan_plafon(): void
    {
        $params = ['bonus' => 15, 'plafon' => 95];

        $this->assertEquals(80.00, $this->hitungKatrol(65, 'bonus_plafon', $params));
        $this->assertEquals(95.00, $this->hitungKatrol(88, 'bonus_plafon', $params)); // Tertahan plafon 95
    }

    public function test_katrol_metode_3_target_rata_rata_kelas(): void
    {
        $params = ['rata_sekarang' => 62.5, 'target_rata' => 75.0];

        $this->assertEquals(75.00, $this->hitungKatrol(62.5, 'target_rata_rata', $params));
        $this->assertEquals(100.00, $this->hitungKatrol(92.0, 'target_rata_rata', $params)); // Tidak melebihi 100
    }
}
