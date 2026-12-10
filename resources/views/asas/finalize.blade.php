@extends('layouts.app')

@section('title', 'Finalisasi Nilai Akhir')
@section('page_title', 'Rekap Nilai Akhir, Penguncian Rapor & Audit Log')

@section('content')
@php
    $scheme = $recap['scheme'];
    $isLocked = $recap['is_locked'];
    $rows = $recap['rows'];
@endphp

<div x-data="finalizePage()" class="space-y-6">

    <!-- Filter Kelas & Mata Pelajaran -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Tinjau kalkulasi nilai akhir berdasarkan skema bobot aktif, sesuaikan deskripsi capaian kompetensi, lalu sahkan nilai rapor.
            </p>
            @if($selectedAssignment)
                <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                    <span class="px-2.5 py-0.5 rounded-lg font-bold bg-violet-50 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300">
                        Kelas {{ $selectedAssignment->schoolClass->nama_kelas }} • {{ $selectedAssignment->subject->nama_mapel }}
                    </span>
                    @if($isLocked)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                            <i class="fa-solid fa-lock mr-1"></i> Status: Final & Terkunci
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                            <i class="fa-solid fa-pen-to-square mr-1"></i> Status: Draft (Dapat Diedit)
                        </span>
                    @endif
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('asas.finalize') }}" class="flex items-center gap-2 text-xs">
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

    @if($selectedAssignment)
        <!-- Ringkasan Rumus Bobot Aktif -->
        @if($scheme)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-bold text-slate-700 dark:text-slate-200">Komposisi Bobot:</span>
                    <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300 font-semibold">Pre-Test {{ number_format($scheme->bobot_pretest, 0) }}%</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 font-semibold">Formatif {{ number_format($scheme->bobot_formatif, 0) }}%</span>
                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 font-semibold">SLM {{ number_format($scheme->bobot_slm, 0) }}%</span>
                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300 font-semibold">Tambahan {{ number_format($scheme->bobot_tambahan, 0) }}%</span>
                    <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300 font-semibold">ASAS {{ number_format($scheme->bobot_asas, 0) }}%</span>
                </div>
                <span class="text-slate-400">Pembulatan: <strong class="text-slate-600 dark:text-slate-300">{{ $scheme->rounding_mode }}</strong></span>
            </div>
        @endif

        <!-- Tabel Rekap Nilai Akhir -->
        <form id="finalize-form" action="{{ route('asas.finalize.store', $selectedAssignment) }}" method="POST"
              class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            @csrf

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                            <th class="py-3.5 px-3 w-10">No</th>
                            <th class="py-3.5 px-3 min-w-[160px]">Nama Siswa</th>
                            <th class="py-3.5 px-2.5 text-center">Pre</th>
                            <th class="py-3.5 px-2.5 text-center">Form</th>
                            <th class="py-3.5 px-2.5 text-center">SLM</th>
                            <th class="py-3.5 px-2.5 text-center">Tamb</th>
                            <th class="py-3.5 px-2.5 text-center">ASAS</th>
                            <th class="py-3.5 px-3 text-center">Nilai Akhir</th>
                            <th class="py-3.5 px-2.5 text-center">Pred</th>
                            <th class="py-3.5 px-3 min-w-[260px]">Deskripsi Capaian Kompetensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($rows as $idx => $row)
                            @php
                                $st = $row['student'];
                                $predBadge = match($row['predikat']) {
                                    'A' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                                    'B' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
                                    'C' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                                    default => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 align-top">
                                <td class="py-3 px-3 text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-3 px-3">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $st->nama_lengkap }}</p>
                                    <p class="text-[10px] font-mono text-slate-400">{{ $st->nis }}</p>
                                </td>
                                <td class="py-3 px-2.5 text-center text-slate-500">{{ $row['avg_pretest'] ?? '-' }}</td>
                                <td class="py-3 px-2.5 text-center font-semibold">{{ $row['avg_formative'] ?? '-' }}</td>
                                <td class="py-3 px-2.5 text-center font-semibold">{{ $row['avg_slm'] ?? '-' }}</td>
                                <td class="py-3 px-2.5 text-center text-slate-500">{{ $row['avg_additional'] ?? '-' }}</td>
                                <td class="py-3 px-2.5 text-center">
                                    <span class="font-bold">{{ $row['asas_used'] ?? '-' }}</span>
                                    @if($row['is_katrol'])
                                        <span class="block text-[9px] text-rose-500 font-semibold" title="Nilai ASAS Asli: {{ $row['asas_raw'] }}">
                                            Katrol (Asli {{ $row['asas_raw'] }})
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="text-sm font-extrabold text-brand-600 dark:text-brand-400">
                                        {{ $row['final_score'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-md font-extrabold text-xs {{ $predBadge }}">
                                        {{ $row['predikat'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <textarea name="descriptions[{{ $st->id }}]" rows="2" @disabled($isLocked)
                                              class="w-full px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] leading-relaxed">{{ $row['description'] }}</textarea>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4">
                <div class="text-xs text-slate-500">
                    @if($isLocked)
                        <i class="fa-solid fa-shield-check text-emerald-500 mr-1"></i>
                        Snapshot nilai telah dikunci. Perubahan skema bobot tidak akan mengubah nilai yang sudah disahkan.
                    @else
                        Pastikan seluruh komponen penilaian dan katrol ASAS telah sesuai sebelum mengunci nilai akhir.
                    @endif
                </div>

                @if(! $isLocked)
                    <button type="button" @click="confirmFinalize()"
                            class="px-6 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white font-bold text-xs shadow-md shadow-violet-600/20 transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-lock"></i>
                        <span>Finalisasi & Kunci Nilai Akhir</span>
                    </button>
                @endif
            </div>
        </form>

        <!-- PANEL BUKA KUNCI KHUSUS ADMINISTRATOR -->
        @if($isLocked && auth()->user()?->isAdmin())
            <div class="bg-rose-50/70 dark:bg-rose-500/10 rounded-2xl border border-rose-200 dark:border-rose-500/30 p-6">
                <h3 class="text-sm font-bold text-rose-800 dark:text-rose-300 mb-1">
                    <i class="fa-solid fa-unlock-keyhole mr-1.5"></i> Otoritas Administrator: Buka Kunci Nilai Rapor
                </h3>
                <p class="text-xs text-rose-700/80 dark:text-rose-300/80 mb-4">
                    Membuka kunci akan mengembalikan status penilaian ke <strong>Draft</strong> sehingga guru dapat melakukan revisi. Alasan wajib dicatat dalam Audit Log.
                </p>

                <form id="unlock-form" action="{{ route('asas.unlock', $selectedAssignment) }}" method="POST" class="flex flex-col sm:flex-row gap-3 text-xs">
                    @csrf
                    <input type="text" name="unlock_reason" x-model="unlockReason" required
                           placeholder="Tuliskan alasan pembukaan kunci nilai (wajib)..."
                           class="flex-1 px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-500/30">
                    <button type="button" @click="confirmUnlock()"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shrink-0">
                        Buka Kunci Nilai
                    </button>
                </form>
            </div>
        @endif

        <!-- RIWAYAT AUDIT LOG PERUBAHAN NILAI -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">
                <i class="fa-solid fa-clock-rotate-left text-slate-400 mr-1.5"></i> Audit Log Aktivitas Penilaian & Penguncian
            </h3>

            @if($auditLogs->isEmpty())
                <p class="text-xs text-slate-400">Belum ada catatan aktivitas audit.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                                <th class="pb-3">Waktu</th>
                                <th class="pb-3">Aksi</th>
                                <th class="pb-3">Pengguna</th>
                                <th class="pb-3">Keterangan / Alasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($auditLogs as $log)
                                <tr>
                                    <td class="py-2.5 text-slate-400 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                    <td class="py-2.5">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-800">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 font-semibold">{{ $log->user->name ?? '-' }}</td>
                                    <td class="py-2.5 text-slate-600 dark:text-slate-300">{{ $log->reason ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('finalizePage', () => ({
            unlockReason: '',
            confirmFinalize() {
                window.SwalKM.fire({
                    title: 'Finalisasi & Kunci Nilai Akhir?',
                    text: 'Setelah dikunci, nilai tidak dapat diubah kecuali kunci dibuka kembali oleh Administrator.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Sahkan & Kunci',
                    cancelButtonText: 'Periksa Lagi'
                }).then((res) => {
                    if (res.isConfirmed) {
                        document.getElementById('finalize-form').submit();
                    }
                });
            },
            confirmUnlock() {
                if (!this.unlockReason || this.unlockReason.trim().length < 5) {
                    window.SwalKM.fire({
                        icon: 'warning',
                        title: 'Alasan Wajib Diisi',
                        text: 'Masukkan alasan pembukaan kunci nilai minimal 5 karakter.'
                    });
                    return;
                }
                window.SwalKM.fire({
                    title: 'Buka Kunci Nilai Rapor?',
                    text: 'Status nilai akan kembali menjadi Draft dan tercatat pada Audit Log.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Buka Kunci',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        document.getElementById('unlock-form').submit();
                    }
                });
            }
        }));
    });
</script>
@endpush