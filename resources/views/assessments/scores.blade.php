@extends('layouts.app')

@section('title', 'Input Nilai — ' . $assessment->title)
@section('page_title', 'Input Skor Siswa: ' . $assessment->title)

@section('content')
@php
    $initialRows = $students->map(function ($st) use ($existingScores) {
        $row = $existingScores->get($st->id);
        return [
            'id' => $st->id,
            'nis' => $st->nis,
            'nama' => $st->nama_lengkap,
            'jk' => $st->jenis_kelamin,
            'score' => $row && $row->score !== null ? (string) ((float) $row->score) : '',
            'note' => $row?->observation_note ?? '',
        ];
    })->values();
@endphp

<div x-data="{
    rows: @js($initialRows),
    targetKktp: {{ $targetKktp }},
    isDirty: false,
    bulkFillValue: '',
    markDirty() {
        this.isDirty = true;
    },
    get validScores() {
        return this.rows
            .map(r => r.score === '' || r.score === null ? null : Number(r.score))
            .filter(v => v !== null && !Number.isNaN(v) && v >= 0 && v <= 100);
    },
    get avgScore() {
        if (this.validScores.length === 0) return '-';
        const sum = this.validScores.reduce((a, b) => a + b, 0);
        return (sum / this.validScores.length).toFixed(1);
    },
    get minScore() {
        return this.validScores.length ? Math.min(...this.validScores) : '-';
    },
    get maxScore() {
        return this.validScores.length ? Math.max(...this.validScores) : '-';
    },
    get passedCount() {
        return this.validScores.filter(v => v >= this.targetKktp).length;
    },
    focusNext(idx, delta) {
        const target = document.getElementById('score-input-' + (idx + delta));
        if (target) {
            target.focus();
            target.select();
        }
    },
    fillEmptyScores() {
        const val = Number(this.bulkFillValue);
        if (this.bulkFillValue === '' || Number.isNaN(val) || val < 0 || val > 100) {
            window.SwalKM.toast('warning', 'Masukkan angka 0–100 untuk isi massal.');
            return;
        }
        let count = 0;
        this.rows.forEach(r => {
            if (r.score === '' || r.score === null) {
                r.score = String(val);
                count++;
            }
        });
        if (count > 0) {
            this.isDirty = true;
            window.SwalKM.toast('success', count + ' baris kosong diisi nilai ' + val);
        } else {
            window.SwalKM.toast('info', 'Semua baris siswa sudah terisi.');
        }
    },
    submitScores() {
        const invalid = this.rows.some(r => r.score !== '' && (Number(r.score) < 0 || Number(r.score) > 100 || Number.isNaN(Number(r.score))));
        if (invalid) {
            window.SwalKM.fire({ icon: 'error', title: 'Nilai Tidak Valid', text: 'Pastikan seluruh nilai berada pada rentang 0 sampai 100.' });
            return;
        }
        this.isDirty = false;
        document.getElementById('bulk-scores-form').submit();
    }
}"
x-init="
    window.addEventListener('beforeunload', (e) => {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
" class="space-y-6">

    <!-- Header Informasi Sesi -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('assessments.category', ['category' => $assessment->category, 'assignment_id' => $assignment->id]) }}"
                   class="text-xs font-bold text-brand-600 hover:underline inline-flex items-center gap-1">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar {{ $meta['short'] }}
                </a>
                <span class="text-slate-300">|</span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $meta['badge_bg'] }}">
                    {{ $meta['short'] }}
                </span>
                <span class="text-xs text-slate-400">{{ $assessment->assessment_date?->format('d M Y') }}</span>
            </div>
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $assessment->title }}</h2>
            <p class="text-xs text-slate-500">
                Kelas <strong>{{ $assignment->schoolClass->nama_kelas }}</strong> • Mapel <strong>{{ $assignment->subject->nama_mapel }}</strong>
                @if($assessment->tujuanPembelajarans->isNotEmpty())
                    • TP: <strong>{{ $assessment->tujuanPembelajarans->pluck('kode_tp')->join(', ') }}</strong>
                @endif
            </p>
        </div>

        <!-- Ringkasan Statistik Langsung (Alpine.js) -->
        <div class="grid grid-cols-4 gap-2.5 text-center text-xs">
            <div class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700">
                <span class="block text-[10px] text-slate-400 uppercase">Terisi</span>
                <strong class="text-sm font-extrabold" x-text="validScores.length + '/' + rows.length"></strong>
            </div>
            <div class="px-3 py-2 rounded-xl bg-brand-50 dark:bg-brand-500/15 border border-brand-200/60 dark:border-brand-500/30">
                <span class="block text-[10px] text-brand-600 dark:text-brand-300 uppercase">Rata-Rata</span>
                <strong class="text-sm font-extrabold text-brand-700 dark:text-brand-300" x-text="avgScore"></strong>
            </div>
            <div class="px-3 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200/60 dark:border-emerald-500/30">
                <span class="block text-[10px] text-emerald-600 dark:text-emerald-300 uppercase">Tuntas ≥{{ $targetKktp }}</span>
                <strong class="text-sm font-extrabold text-emerald-700 dark:text-emerald-300" x-text="passedCount"></strong>
            </div>
            <div class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700">
                <span class="block text-[10px] text-slate-400 uppercase">Min / Max</span>
                <strong class="text-sm font-extrabold" x-text="minScore + ' / ' + maxScore"></strong>
            </div>
        </div>
    </div>

    <!-- Toolbar Bantu Input Cepat -->
    @if(! $isLocked)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2 text-slate-500">
                <i class="fa-regular fa-keyboard text-brand-500"></i>
                <span>Tips: Tekan <kbd class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">Enter</kbd> atau panah <kbd class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">↑</kbd> <kbd class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono">↓</kbd> untuk berpindah baris dengan cepat.</span>
            </div>

            <div class="flex items-center gap-2">
                <input type="number" step="0.5" min="0" max="100" x-model="bulkFillValue" placeholder="Nilai default..."
                       class="w-32 px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                <button type="button" @click="fillEmptyScores()"
                        class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 font-semibold transition">
                    Isi Baris Kosong
                </button>
            </div>
        </div>
    @endif

    <!-- Tabel Grid Input Massal -->
    <form id="bulk-scores-form" action="{{ route('assessments.scores.save', $assessment) }}" method="POST"
          class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        @csrf

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                        <th class="py-3.5 px-4 w-12">No</th>
                        <th class="py-3.5 px-4 w-28">NIS</th>
                        <th class="py-3.5 px-4">Nama Lengkap Siswa</th>
                        <th class="py-3.5 px-4 w-36 text-center">Skor (0–100)</th>
                        <th class="py-3.5 px-4 w-36 text-center">Status KKTP</th>
                        <th class="py-3.5 px-4">Catatan Observasi / Proses</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="(row, idx) in rows" :key="row.id">
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="py-2.5 px-4 text-slate-400 font-semibold" x-text="idx + 1"></td>
                            <td class="py-2.5 px-4 font-mono text-slate-500" x-text="row.nis"></td>
                            <td class="py-2.5 px-4">
                                <span class="font-bold text-slate-900 dark:text-white" x-text="row.nama"></span>
                                <span class="ml-1.5 text-[10px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500" x-text="row.jk"></span>
                            </td>
                            <td class="py-2.5 px-4 text-center">
                                <input type="number" step="0.01" min="0" max="100"
                                       :id="'score-input-' + idx"
                                       :name="'scores[' + row.id + ']'"
                                       x-model="row.score"
                                       @input="markDirty()"
                                       @keydown.enter.prevent="focusNext(idx, 1)"
                                       @keydown.arrow-down.prevent="focusNext(idx, 1)"
                                       @keydown.arrow-up.prevent="focusNext(idx, -1)"
                                       @disabled($isLocked)
                                       placeholder="0 - 100"
                                       :class="(row.score !== '' && (Number(row.score) < 0 || Number(row.score) > 100)) ? 'border-rose-500 ring-2 ring-rose-500/30' : 'border-slate-200 dark:border-slate-700'"
                                       class="w-28 text-center font-extrabold text-sm px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border focus:outline-none focus:ring-2 focus:ring-brand-500">
                            </td>
                            <td class="py-2.5 px-4 text-center">
                                <template x-if="row.score === '' || row.score === null">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-400 dark:bg-slate-800">Kosong</span>
                                </template>
                                <template x-if="row.score !== '' && row.score !== null && Number(row.score) >= targetKktp">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Tercapai</span>
                                </template>
                                <template x-if="row.score !== '' && row.score !== null && Number(row.score) < targetKktp">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Perlu Bimbingan</span>
                                </template>
                            </td>
                            <td class="py-2.5 px-4">
                                <input type="text"
                                       :name="'notes[' + row.id + ']'"
                                       x-model="row.note"
                                       @input="markDirty()"
                                       @disabled($isLocked)
                                       placeholder="Catatan keaktifan, pemahaman, atau tindak lanjut..."
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Footer Simpan -->
        <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs">
                <span x-show="isDirty" x-cloak class="inline-flex items-center gap-1.5 font-bold text-amber-600 dark:text-amber-400">
                    <i class="fa-solid fa-circle-dot"></i> Ada perubahan nilai yang belum disimpan
                </span>
                <span x-show="!isDirty" class="text-slate-400">
                    Seluruh perubahan telah tersinkronisasi.
                </span>
            </div>

            @if(! $isLocked)
                <button type="button" @click="submitScores()"
                        class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-md shadow-brand-600/20 transition inline-flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Semua Nilai Siswa</span>
                </button>
            @endif
        </div>
    </form>
</div>
@endsection