@extends('layouts.app')

@section('title', 'Dashboard Ringkas')
@section('page_title', 'Dashboard Pengolahan Nilai')

@section('content')
<div class="space-y-6">
    <!-- Banner Sambutan -->
    <div data-motion-card class="bg-gradient-to-r from-brand-600 to-indigo-700 rounded-3xl p-6 sm:p-7 text-white shadow-lg shadow-brand-600/20 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-white/15 px-3 py-1 rounded-full mb-2">
                <i class="fa-solid fa-sparkles"></i>
                {{ $user->isAdmin() ? 'Panel Administrator Kurikulum' : 'Workspace Guru Pengampu' }}
            </span>
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">
                Halo, {{ $user->name }}!
            </h2>
            <p class="text-xs sm:text-sm text-indigo-100 mt-1 max-w-2xl">
                Pantau progres penilaian dari Pre-Test, Formatif (TP/KKTP), Sumatif Lingkup Materi (SLM), Penilaian Tambahan, hingga katrol nilai ASAS secara terpadu.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('assessments.additional') }}"
               class="px-4 py-2.5 rounded-xl bg-white text-brand-700 hover:bg-indigo-50 font-bold text-xs shadow-sm transition inline-flex items-center gap-2">
                <i class="fa-solid fa-circle-plus"></i> Tambah Penilaian
            </a>
            <a href="{{ route('asas.index') }}"
               class="px-4 py-2.5 rounded-xl bg-brand-900/50 hover:bg-brand-900/70 text-white border border-white/20 font-bold text-xs transition inline-flex items-center gap-2">
                <i class="fa-solid fa-sliders"></i> Katrol ASAS
            </a>
        </div>
    </div>

    <!-- Kartu Statistik Utama -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div data-motion-card class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Siswa Aktif</span>
                <div class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ $stats['students'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Tersebar di {{ $stats['classes'] }} rombel</p>
        </div>

        <div data-motion-card class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Penugasan Mapel</span>
                <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                    <i class="fa-solid fa-book-bookmark"></i>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ $stats['assignments'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">{{ $stats['subjects'] }} mata pelajaran aktif</p>
        </div>

        <div data-motion-card class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-Rata Penilaian</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ $stats['avg_assessment'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Rata-rata ASAS efektif: {{ $stats['avg_asas'] }}</p>
        </div>

        <div data-motion-card class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200 dark:border-slate-800">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Nilai Terkatrol / Final</span>
                <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ $stats['katrol_count'] }} <span class="text-sm font-semibold text-slate-400">/ {{ $stats['finalized_count'] }}</span></p>
            <p class="text-[11px] text-slate-400 mt-1">Siswa dikatrol / rapor final</p>
        </div>
    </div>

    <!-- Alur 5 Tahap Penilaian Kurikulum Merdeka -->
    <div data-motion-card class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Ringkasan Sesi Alur Penilaian Kurikulum Merdeka</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Jumlah sesi asesmen yang telah tercatat pada tahun ajaran aktif</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <a href="{{ route('assessments.pretest') }}" class="p-4 rounded-xl bg-sky-50/70 dark:bg-sky-500/10 border border-sky-100 dark:border-sky-500/20 hover:border-sky-400 transition">
                <span class="text-[11px] font-bold uppercase text-sky-600 dark:text-sky-400">1. Pre-Test</span>
                <p class="text-xl font-extrabold mt-1">{{ $stats['pretest_sessions'] }} <span class="text-xs font-normal text-slate-500">Sesi</span></p>
                <p class="text-[11px] text-slate-500 mt-1">Pemetaan kesiapan awal</p>
            </a>

            <a href="{{ route('assessments.formative') }}" class="p-4 rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-100 dark:border-emerald-500/20 hover:border-emerald-400 transition">
                <span class="text-[11px] font-bold uppercase text-emerald-600 dark:text-emerald-400">2. Formatif TP</span>
                <p class="text-xl font-extrabold mt-1">{{ $stats['formative_sessions'] }} <span class="text-xs font-normal text-slate-500">Sesi</span></p>
                <p class="text-[11px] text-slate-500 mt-1">Evaluasi ketercapaian KKTP</p>
            </a>

            <a href="{{ route('assessments.slm') }}" class="p-4 rounded-xl bg-indigo-50/70 dark:bg-indigo-500/10 border border-indigo-100 dark:border-indigo-500/20 hover:border-indigo-400 transition">
                <span class="text-[11px] font-bold uppercase text-indigo-600 dark:text-indigo-400">3. Sumatif (SLM)</span>
                <p class="text-xl font-extrabold mt-1">{{ $stats['slm_sessions'] }} <span class="text-xs font-normal text-slate-500">Sesi</span></p>
                <p class="text-[11px] text-slate-500 mt-1">Sumatif lingkup materi</p>
            </a>

            <a href="{{ route('assessments.additional') }}" class="p-4 rounded-xl bg-amber-50/70 dark:bg-amber-500/10 border border-amber-100 dark:border-amber-500/20 hover:border-amber-400 transition">
                <span class="text-[11px] font-bold uppercase text-amber-600 dark:text-amber-400">4. Tambahan</span>
                <p class="text-xl font-extrabold mt-1">{{ $stats['additional_sessions'] }} <span class="text-xs font-normal text-slate-500">Item</span></p>
                <p class="text-[11px] text-slate-500 mt-1">Proses, kemampuan & paham</p>
            </a>

            <a href="{{ route('asas.index') }}" class="p-4 rounded-xl bg-rose-50/70 dark:bg-rose-500/10 border border-rose-100 dark:border-rose-500/20 hover:border-rose-400 transition">
                <span class="text-[11px] font-bold uppercase text-rose-600 dark:text-rose-400">5. ASAS + Katrol</span>
                <p class="text-xl font-extrabold mt-1">{{ $stats['asas_entries'] }} <span class="text-xs font-normal text-slate-500">Entri</span></p>
                <p class="text-[11px] text-slate-500 mt-1">Nilai asli & terkatrol</p>
            </a>
        </div>
    </div>

    <!-- Tabel Penugasan Mengajar & Aktivitas Terbaru -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Daftar Kelas & Mapel Ampuan -->
        <div data-motion-card class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Daftar Kelas & Mata Pelajaran Aktif</h3>

            @if($assignments->isEmpty())
                <div class="text-center py-10 text-slate-400 text-xs">
                    <i class="fa-regular fa-folder-open text-2xl mb-2 block"></i>
                    Belum ada penugasan kelas & mata pelajaran pada tahun ajaran ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                                <th class="pb-3 font-bold">Kelas / Fase</th>
                                <th class="pb-3 font-bold">Mata Pelajaran</th>
                                <th class="pb-3 font-bold">Guru Pengampu</th>
                                <th class="pb-3 font-bold text-center">Siswa</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($assignments as $ta)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                                    <td class="py-3 font-bold text-slate-900 dark:text-white">
                                        {{ $ta->schoolClass->nama_kelas ?? '-' }}
                                        <span class="ml-1 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500">Fase {{ $ta->schoolClass->fase ?? '-' }}</span>
                                    </td>
                                    <td class="py-3 font-medium text-slate-700 dark:text-slate-300">{{ $ta->subject->nama_mapel ?? '-' }}</td>
                                    <td class="py-3 text-slate-500 dark:text-slate-400">{{ $ta->teacher->name ?? '-' }}</td>
                                    <td class="py-3 text-center font-bold">{{ $ta->schoolClass?->students?->count() ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Aktivitas Penilaian Terbaru -->
        <div data-motion-card class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-4">Sesi Penilaian Terbaru</h3>

            @if($recentAssessments->isEmpty())
                <p class="text-xs text-slate-400 py-8 text-center">Belum ada sesi penilaian tercatat.</p>
            @else
                <div class="space-y-3">
                    @foreach($recentAssessments as $item)
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
                                    {{ $item->category }}
                                </span>
                                <span class="text-[11px] text-slate-400">{{ $item->assessment_date?->format('d M Y') }}</span>
                            </div>
                            <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $item->title }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                {{ $item->teachingAssignment->schoolClass->nama_kelas ?? '' }} • {{ $item->teachingAssignment->subject->nama_mapel ?? '' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection