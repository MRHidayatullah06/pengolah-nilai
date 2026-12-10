@extends('layouts.app')

@section('title', 'ASAS & Katrol Nilai')
@section('page_title', '5. Asesmen Sumatif Akhir Semester (ASAS) & Katrol Nilai')

@section('content')
@php
    $policy = $gradingScheme?->katrol_policy ?? ['min_floor' => 0, 'max_cap' => 100, 'allow_teacher' => true];
    $studentRows = $students->map(function ($st) use ($asasScores) {
        $row = $asasScores->get($st->id);
        return [
            'id' => $st->id,
            'nis' => $st->nis,
            'nama' => $st->nama_lengkap,
            'jk' => $st->jenis_kelamin,
            'raw' => ($row && $row->raw_score !== null) ? (string) ((float) $row->raw_score) : '',
            'db_adjusted' => ($row && $row->is_katrol_applied && $row->adjusted_score !== null) ? (float) $row->adjusted_score : null,
            'is_katrol' => (bool) ($row?->is_katrol_applied ?? false),
        ];
    })->values();
@endphp

<div x-data="asasKatrolPage()" class="space-y-6">

    <!-- Filter Kelas & Mata Pelajaran -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Masukkan skor ASAS asli (0–100), lalu gunakan Simulator Katrol Nilai secara transparan tanpa menghapus nilai asli siswa.
            </p>
            @if($selectedAssignment)
                <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                    <span class="px-2.5 py-0.5 rounded-lg font-bold bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                        Kelas {{ $selectedAssignment->schoolClass->nama_kelas }} (Fase {{ $selectedAssignment->schoolClass->fase }})
                    </span>
                    <span class="font-semibold text-slate-700 dark:text-slate-200">
                        {{ $selectedAssignment->subject->nama_mapel }}
                    </span>
                    <span class="text-slate-400">• Bobot ASAS: {{ number_format($gradingScheme?->bobot_asas ?? 30, 0) }}%</span>
                    @if($isLocked)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                            <i class="fa-solid fa-lock mr-1"></i> Final / Terkunci
                        </span>
                    @endif
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('asas.index') }}" class="flex items-center gap-2 text-xs">
            <select name="assignment_id" onchange="this.form.submit()"
                    class="px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold min-w-[230px]">
                @forelse($assignments as $ta)
                    <option value="{{ $ta->id }}" @selected($selectedAssignment && (int) $selectedAssignment->id === (int) $ta->id)>
                        {{ $ta->schoolClass->nama_kelas }} — {{ $ta->subject->nama_mapel }}
                    </option>
                @empty
                    <option value="">Belum ada penugasan kelas/mapel</option>
                @endforelse
            </select>
        </form>
    </div>

    @if(! $selectedAssignment)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-12 text-center text-xs text-slate-500">
            Belum ada penugasan kelas dan mata pelajaran aktif.
        </div>
    @else
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- KOLOM KIRI (7/12): TABEL NILAI ASAS MENTAH & PERBANDINGAN TERKATROL -->
            <div class="xl:col-span-7 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden h-fit">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">Daftar Nilai ASAS Siswa</h2>
                        <p class="text-[11px] text-slate-500">Kolom kanan menampilkan preview katrol instan maupun nilai katrol yang sudah diterapkan.</p>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-semibold">
                            Rata Asli: <strong x-text="rawStats.avg"></strong>
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-semibold">
                            Rata Simulasi: <strong x-text="simStats.avg"></strong>
                        </span>
                    </div>
                </div>

                <form id="asas-raw-form" action="{{ route('asas.raw.save', $selectedAssignment) }}" method="POST">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                                    <th class="py-3 px-3.5 w-10">No</th>
                                    <th class="py-3 px-3.5">Nama Siswa</th>
                                    <th class="py-3 px-3.5 w-28 text-center">ASAS Asli</th>
                                    <th class="py-3 px-3.5 w-28 text-center">Tersimpan</th>
                                    <th class="py-3 px-3.5 w-32 text-center">Simulasi Katrol</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="(row, idx) in simulatedRows" :key="row.id">
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                        <td class="py-2.5 px-3.5 text-slate-400" x-text="idx + 1"></td>
                                        <td class="py-2.5 px-3.5">
                                            <p class="font-bold text-slate-900 dark:text-white" x-text="row.nama"></p>
                                            <p class="text-[10px] font-mono text-slate-400" x-text="row.nis"></p>
                                        </td>
                                        <td class="py-2.5 px-3.5 text-center">
                                            <input type="number" step="0.01" min="0" max="100"
                                                   :id="'asas-input-' + idx"
                                                   :name="'scores[' + row.id + ']'"
                                                   x-model="rows[idx].raw"
                                                   @keydown.enter.prevent="focusNext(idx, 1)"
                                                   @keydown.arrow-down.prevent="focusNext(idx, 1)"
                                                   @keydown.arrow-up.prevent="focusNext(idx, -1)"
                                                   @disabled($isLocked)
                                                   placeholder="0-100"
                                                   class="w-24 text-center font-extrabold px-2 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:ring-2 focus:ring-brand-500">
                                        </td>
                                        <td class="py-2.5 px-3.5 text-center">
                                            <template x-if="row.is_katrol && row.db_adjusted !== null">
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300"
                                                      x-text="row.db_adjusted"></span>
                                            </template>
                                            <template x-if="!row.is_katrol">
                                                <span class="text-slate-400 text-[11px]" x-text="row.raw !== '' ? row.raw + ' (Asli)' : '-'"></span>
                                            </template>
                                        </td>
                                        <td class="py-2.5 px-3.5 text-center">
                                            <template x-if="row.sim_score !== null">
                                                <div class="inline-flex items-center gap-1">
                                                    <span class="font-extrabold text-emerald-600 dark:text-emerald-400" x-text="row.sim_score"></span>
                                                    <span x-show="row.delta > 0"
                                                          class="text-[10px] font-bold px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300"
                                                          x-text="'+' + row.delta"></span>
                                                </div>
                                            </template>
                                            <template x-if="row.sim_score === null">
                                                <span class="text-slate-400">-</span>
                                            </template>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    @if(! $isLocked)
                        <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
                            <span class="text-[11px] text-slate-400">Simpan nilai ASAS asli terlebih dahulu sebelum menerapkan katrol.</span>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition">
                                <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Nilai ASAS Asli
                            </button>
                        </div>
                    @endif
                </form>
            </div>

            <!-- KOLOM KANAN (5/12): SIMULATOR & EKSEKUTOR KATROL NILAI -->
            <div class="xl:col-span-5 space-y-6">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            <i class="fa-solid fa-wand-magic-sparkles text-rose-500 mr-1.5"></i> Simulator Katrol Nilai ASAS
                        </h3>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500">
                            Plafon Kebijakan: {{ $policy['min_floor'] ?? 0 }}–{{ $policy['max_cap'] ?? 100 }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mb-4">Ubah parameter di bawah untuk melihat simulasi kenaikan nilai siswa secara langsung.</p>

                    <!-- Perbandingan Statistik Real-Time -->
                    <div class="grid grid-cols-3 gap-2 mb-4 text-center text-xs">
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700">
                            <span class="block text-[10px] text-slate-400">Rata-Rata</span>
                            <span class="font-bold" x-text="rawStats.avg"></span>
                            <i class="fa-solid fa-arrow-right text-[10px] text-emerald-500 mx-0.5"></i>
                            <strong class="text-emerald-600 dark:text-emerald-400" x-text="simStats.avg"></strong>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700">
                            <span class="block text-[10px] text-slate-400">Terendah</span>
                            <span class="font-bold" x-text="rawStats.min"></span>
                            <i class="fa-solid fa-arrow-right text-[10px] text-emerald-500 mx-0.5"></i>
                            <strong class="text-emerald-600 dark:text-emerald-400" x-text="simStats.min"></strong>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700">
                            <span class="block text-[10px] text-slate-400">Tertinggi</span>
                            <span class="font-bold" x-text="rawStats.max"></span>
                            <i class="fa-solid fa-arrow-right text-[10px] text-emerald-500 mx-0.5"></i>
                            <strong class="text-emerald-600 dark:text-emerald-400" x-text="simStats.max"></strong>
                        </div>
                    </div>

                    <form id="katrol-apply-form" action="{{ route('asas.katrol.apply', $selectedAssignment) }}" method="POST" class="space-y-3.5 text-xs">
                        @csrf

                        <div>
                            <label class="block font-bold mb-1">Metode Katrol Nilai *</label>
                            <select name="method" x-model="method"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold">
                                <option value="linear_minmax">1. Linear / Min-Max Scaling (Rentang Batas Bawah–Atas)</option>
                                <option value="bonus_cap">2. Tambah Poin / Bonus Tetap (+Poin & Plafon Maks)</option>
                                <option value="target_average">3. Target Rata-Rata Kelas Proporsional</option>
                            </select>
                        </div>

                        <!-- Parameter Metode 1: Linear Min-Max -->
                        <div x-show="method === 'linear_minmax'" class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                            <div>
                                <label class="block font-bold mb-1">Batas Bawah Baru</label>
                                <input type="number" step="0.5" name="target_min" x-model.number="targetMin" :min="policyMin" :max="policyMax"
                                       class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Batas Atas Baru</label>
                                <input type="number" step="0.5" name="target_max" x-model.number="targetMax" :min="policyMin" :max="policyMax"
                                       class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            </div>
                        </div>

                        <!-- Parameter Metode 2: Bonus Cap -->
                        <div x-show="method === 'bonus_cap'" x-cloak class="space-y-3 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold mb-1">Tambah Poin (+Δ)</label>
                                    <input type="number" step="0.5" min="0" max="100" name="bonus_points" x-model.number="bonusPoints"
                                           class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                </div>
                                <div>
                                    <label class="block font-bold mb-1">Plafon Maksimal</label>
                                    <input type="number" step="0.5" name="cap_max" x-model.number="capMax" :min="policyMin" :max="policyMax"
                                           class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold mb-1">Sasaran Siswa</label>
                                    <select name="apply_mode" x-model="applyMode"
                                            class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                        <option value="all">Semua Siswa</option>
                                        <option value="below_threshold">Di Bawah Ambang</option>
                                    </select>
                                </div>
                                <div x-show="applyMode === 'below_threshold'">
                                    <label class="block font-bold mb-1">Ambang Batas</label>
                                    <input type="number" step="0.5" min="0" max="100" name="threshold" x-model.number="threshold"
                                           class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                </div>
                            </div>
                        </div>

                        <!-- Parameter Metode 3: Target Rata-Rata -->
                        <div x-show="method === 'target_average'" x-cloak class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                            <div>
                                <label class="block font-bold mb-1">Target Rata-Rata</label>
                                <input type="number" step="0.5" name="target_avg" x-model.number="targetAvg" :min="policyMin" :max="policyMax"
                                       class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Plafon Maksimal</label>
                                <input type="number" step="0.5" name="cap_max" x-model.number="capMax" :min="policyMin" :max="policyMax"
                                       class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                            </div>
                        </div>

                        @if($canKatrol)
                            <div>
                                <label class="block font-bold mb-1">Alasan / Catatan Akademik Katrol *</label>
                                <textarea name="reason" x-model="reason" rows="2" required
                                          placeholder="Contoh: Penyesuaian distribusi tingkat kesukaran soal ASAS sesuai kesepakatan MGMP..."
                                          class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></textarea>
                            </div>

                            <div class="flex flex-wrap gap-2 pt-1">
                                <button type="button" @click="confirmApplyKatrol()"
                                        class="flex-1 py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-sm transition">
                                    <i class="fa-solid fa-check-double mr-1"></i> Terapkan Katrol Nilai
                                </button>
                            </div>
                        @else
                            <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 text-[11px]">
                                Eksekusi katrol tidak tersedia (nilai sudah dikunci atau dibatasi kebijakan Admin).
                            </div>
                        @endif
                    </form>

                    @if($canKatrol && $asasScores->contains(fn ($s) => $s->is_katrol_applied))
                        <form id="katrol-reset-form" action="{{ route('asas.katrol.reset', $selectedAssignment) }}" method="POST" class="mt-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                            @csrf
                            <button type="button" @click="confirmResetKatrol()"
                                    class="w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 text-xs font-semibold transition">
                                <i class="fa-solid fa-rotate-left mr-1"></i> Reset ke Nilai ASAS Asli (Batalkan Katrol)
                            </button>
                        </form>
                    @endif
                </div>

                <!-- Riwayat Eksekusi Katrol -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Riwayat Katrol Kelas Ini</h4>
                    @if($katrolLogs->isEmpty())
                        <p class="text-xs text-slate-400">Belum ada riwayat katrol nilai.</p>
                    @else
                        <div class="space-y-2.5 text-xs">
                            @foreach($katrolLogs as $log)
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="font-bold uppercase text-[10px] px-2 py-0.5 rounded bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                                            {{ $log->method }}
                                        </span>
                                        <span class="text-[11px] text-slate-400">{{ $log->created_at?->format('d M Y H:i') }}</span>
                                    </div>
                                    <p class="text-slate-700 dark:text-slate-300">{{ $log->reason }}</p>
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        Oleh: {{ $log->applier->name ?? '-' }} • Terdampak: {{ $log->affected_students_count }} siswa
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('asasKatrolPage', () => ({
            rows: @js($studentRows),
            policyMin: {{ (float) ($policy['min_floor'] ?? 0) }},
            policyMax: {{ (float) ($policy['max_cap'] ?? 100) }},
            method: 'linear_minmax',
            targetMin: 75,
            targetMax: 95,
            bonusPoints: 10,
            applyMode: 'all',
            threshold: 75,
            capMax: {{ (float) ($policy['max_cap'] ?? 100) }},
            targetAvg: 78,
            reason: '',

            get validRawNumbers() {
                return this.rows
                    .map(r => r.raw === '' || r.raw === null ? null : Number(r.raw))
                    .filter(v => v !== null && !Number.isNaN(v) && v >= 0 && v <= 100);
            },
            get rawStats() {
                const nums = this.validRawNumbers;
                if (!nums.length) return { avg: '-', min: '-', max: '-' };
                const sum = nums.reduce((a, b) => a + b, 0);
                return {
                    avg: (sum / nums.length).toFixed(1),
                    min: Math.min(...nums).toFixed(1),
                    max: Math.max(...nums).toFixed(1),
                };
            },
            get simulatedRows() {
                const nums = this.validRawNumbers;
                const xMin = nums.length ? Math.min(...nums) : 0;
                const xMax = nums.length ? Math.max(...nums) : 0;
                const xAvg = nums.length ? (nums.reduce((a, b) => a + b, 0) / nums.length) : 0;

                return this.rows.map(r => {
                    if (r.raw === '' || r.raw === null || Number.isNaN(Number(r.raw))) {
                        return { ...r, sim_score: null, delta: 0 };
                    }

                    const x = Number(r.raw);
                    let y = x;

                    if (this.method === 'linear_minmax') {
                        const yMin = Math.max(this.policyMin, Math.min(this.policyMax, Number(this.targetMin || 0)));
                        const yMax = Math.max(yMin, Math.min(this.policyMax, Number(this.targetMax || 100)));
                        y = xMax > xMin ? yMin + ((x - xMin) / (xMax - xMin)) * (yMax - yMin) : yMin;
                    } else if (this.method === 'bonus_cap') {
                        const bonus = Math.max(0, Number(this.bonusPoints || 0));
                        const cap = Math.max(this.policyMin, Math.min(this.policyMax, Number(this.capMax || 100)));
                        const thr = Number(this.threshold || 75);
                        if (this.applyMode === 'all' || x < thr) {
                            y = Math.max(x, Math.min(cap, x + bonus));
                        }
                    } else if (this.method === 'target_average') {
                        const cap = Math.max(this.policyMin, Math.min(this.policyMax, Number(this.capMax || 100)));
                        const tAvg = Math.min(cap, Math.max(this.policyMin, Number(this.targetAvg || 78)));
                        if (xAvg < tAvg && xAvg < cap) {
                            const factor = (tAvg - xAvg) / (cap - xAvg);
                            y = Math.max(x, Math.min(cap, x + factor * (cap - x)));
                        }
                    }

                    const yRounded = Math.round(Math.max(this.policyMin, Math.min(100, y)) * 100) / 100;
                    const delta = Math.round((yRounded - x) * 100) / 100;

                    return { ...r, sim_score: yRounded, delta };
                });
            },
            get simStats() {
                const nums = this.simulatedRows
                    .map(r => r.sim_score)
                    .filter(v => v !== null);
                if (!nums.length) return { avg: '-', min: '-', max: '-' };
                const sum = nums.reduce((a, b) => a + b, 0);
                return {
                    avg: (sum / nums.length).toFixed(1),
                    min: Math.min(...nums).toFixed(1),
                    max: Math.max(...nums).toFixed(1),
                };
            },
            focusNext(idx, delta) {
                const el = document.getElementById('asas-input-' + (idx + delta));
                if (el) {
                    el.focus();
                    el.select();
                }
            },
            confirmApplyKatrol() {
                if (!this.reason || this.reason.trim().length < 5) {
                    window.SwalKM.fire({
                        icon: 'warning',
                        title: 'Alasan Katrol Wajib Diisi',
                        text: 'Tuliskan alasan akademik katrol nilai minimal 5 karakter sebelum menerapkan.'
                    });
                    return;
                }
                window.SwalKM.fire({
                    title: 'Terapkan Katrol Nilai ASAS?',
                    text: 'Nilai efektif ASAS akan diperbarui sesuai simulasi. Nilai ASAS asli tetap tersimpan.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Terapkan Katrol',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        document.getElementById('katrol-apply-form').submit();
                    }
                });
            },
            confirmResetKatrol() {
                window.SwalKM.fire({
                    title: 'Reset ke Nilai Asli?',
                    text: 'Seluruh nilai ASAS terkatrol pada kelas ini akan dikembalikan ke skor asli.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Reset',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        document.getElementById('katrol-reset-form').submit();
                    }
                });
            }
        }));
    });
</script>
@endpush