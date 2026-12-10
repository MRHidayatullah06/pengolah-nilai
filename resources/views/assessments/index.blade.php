@extends('layouts.app')

@section('title', $meta['short'])
@section('page_title', $meta['label'])

@section('content')
@php
    $typesPayload = $additionalTypes->mapWithKeys(fn ($t) => [$t->id => $t->default_focuses ?? []]);
    $defaultTypeId = (string) old('additional_type_id', $additionalTypes->first()?->id ?? '');
    $defaultFocuses = old('focus_tags', $additionalTypes->first()?->default_focuses ?? ['proses']);
    $tambahanWeight = (float) ($gradingScheme?->bobot_tambahan ?? 0);
@endphp

<div x-data="assessmentIndexPage()" class="space-y-6">

    <!-- Bar Filter Kelas & Mata Pelajaran -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $meta['description'] }}</p>
            @if($selectedAssignment)
                <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                    <span class="px-2.5 py-0.5 rounded-lg font-bold bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                        Kelas {{ $selectedAssignment->schoolClass->nama_kelas }} (Fase {{ $selectedAssignment->schoolClass->fase }})
                    </span>
                    <span class="font-semibold text-slate-700 dark:text-slate-200">
                        {{ $selectedAssignment->subject->nama_mapel }}
                    </span>
                    <span class="text-slate-400">• Guru: {{ $selectedAssignment->teacher->name }}</span>
                    @if($isLocked)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">
                            <i class="fa-solid fa-lock mr-1"></i> Final / Terkunci
                        </span>
                    @endif
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('assessments.category', $category) }}" class="flex items-center gap-2 text-xs">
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
            <i class="fa-solid fa-chalkboard-user text-3xl text-slate-300 mb-3 block"></i>
            Anda belum memiliki penugasan kelas dan mata pelajaran pada tahun ajaran aktif. Hubungi Administrator untuk plotting mengajar.
        </div>
    @else
        <!-- Navigasi Sub-Tab (Daftar Sesi vs Rekap Analitik) -->
        @if(in_array($category, ['formative', 'additional'], true))
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="subTab = 'sesi'"
                        :class="subTab === 'sesi' ? 'bg-brand-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-2">
                    <i class="fa-solid fa-table-list"></i>
                    <span>Daftar Sesi & Buat Penilaian ({{ $assessments->count() }})</span>
                </button>

                @if($category === 'formative')
                    <button type="button" @click="subTab = 'rekap'"
                            :class="subTab === 'rekap' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-check-double"></i>
                        <span>Matriks Ketercapaian TP & KKTP</span>
                    </button>
                @elseif($category === 'additional')
                    <button type="button" @click="subTab = 'rekap'"
                            :class="subTab === 'rekap' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-seedling"></i>
                        <span>Rekap Proses, Kemampuan & Pemahaman Siswa</span>
                    </button>
                @endif
            </div>
        @endif

        <!-- SUB-TAB 1: FORM BUAT SESI & DAFTAR SESI -->
        <div x-show="subTab === 'sesi'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Buat Sesi Baru -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 h-fit">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-1">
                    {{ $category === 'additional' ? 'Tambah Penilaian Baru' : 'Buat Sesi ' . $meta['short'] }}
                </h2>
                <p class="text-xs text-slate-500 mb-4">
                    {{ $category === 'additional'
                        ? 'Catat kuis singkat, observasi diskusi, unjuk kerja, atau latihan terbimbing.'
                        : 'Buat sesi baru lalu langsung masukkan nilai seluruh siswa dalam satu tabel.' }}
                </p>

                @if($isLocked)
                    <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-xs text-rose-700 dark:text-rose-300">
                        <i class="fa-solid fa-lock mr-1"></i> Penilaian terkunci karena rapor sudah difinalisasi.
                    </div>
                @else
                    <form action="{{ route('assessments.store') }}" method="POST" class="space-y-3.5 text-xs">
                        @csrf
                        <input type="hidden" name="teaching_assignment_id" value="{{ $selectedAssignment->id }}">
                        <input type="hidden" name="category" value="{{ $category }}">

                        <div>
                            <label class="block font-bold mb-1">Judul / Nama Penilaian *</label>
                            <input type="text" name="title" value="{{ old('title') }}" required
                                   placeholder="{{ match($category) {
                                       'pretest' => 'Contoh: Asesmen Diagnostik Awal Bab 1',
                                       'formative' => 'Contoh: Formatif TP-1 Latihan Terbimbing',
                                       'slm' => 'Contoh: SLM 1 Lingkup Materi Aljabar',
                                       'additional' => 'Contoh: Observasi Diskusi Kelompok & Exit Ticket',
                                   } }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>

                        <div>
                            <label class="block font-bold mb-1">Tanggal Pelaksanaan *</label>
                            <input type="date" name="assessment_date" value="{{ old('assessment_date', now()->toDateString()) }}" required
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>

                        @if($category === 'additional')
                            <div>
                                <label class="block font-bold mb-1">Tipe / Jenis Penilaian *</label>
                                <select name="additional_type_id" x-model="selectedTypeId" @change="onTypeChange()"
                                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                    @foreach($additionalTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->nama_tipe }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold mb-1.5">Fokus Penilaian (Pilih 1 atau lebih) *</label>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach(['proses' => 'Proses', 'kemampuan' => 'Kemampuan', 'pemahaman' => 'Pemahaman'] as $fk => $fl)
                                        <label class="flex items-center justify-center gap-1.5 p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 cursor-pointer font-semibold">
                                            <input type="checkbox" name="focus_tags[]" value="{{ $fk }}" x-model="focusTags" class="rounded text-amber-600">
                                            <span>{{ $fl }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold mb-1">Peran dalam Nilai Akhir (Anti-Ganda) *</label>
                                <select name="calculation_role" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                    <option value="include_formative" @selected(old('calculation_role') === 'include_formative')>
                                        Gabung ke Komponen Formatif (Default)
                                    </option>
                                    <option value="separate_component" @disabled($tambahanWeight <= 0) @selected(old('calculation_role') === 'separate_component')>
                                        Komponen Penilaian Tambahan Tersendiri ({{ number_format($tambahanWeight, 0) }}%)
                                    </option>
                                    <option value="diagnostic_only" @selected(old('calculation_role') === 'diagnostic_only')>
                                        Catatan Diagnostik / Proses Non-Bobot (0%)
                                    </option>
                                </select>
                                @if($tambahanWeight <= 0)
                                    <p class="text-[11px] text-amber-600 dark:text-amber-400 mt-1">
                                        Skema bobot tambahan aktif saat ini 0%, sehingga opsi komponen tersendiri dinonaktifkan otomatis.
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if(in_array($category, ['formative', 'slm', 'additional'], true))
                            <div>
                                <label class="block font-bold mb-1">
                                    Tautkan Tujuan Pembelajaran (TP)
                                    {{ $category === 'additional' ? '(Opsional)' : '*' }}
                                </label>
                                @if($relevantTps->isEmpty())
                                    <p class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 text-[11px]">
                                        Belum ada TP untuk mapel & fase ini. Minta Admin menambahkan CP/TP terlebih dahulu.
                                    </p>
                                @else
                                    <div class="max-h-40 overflow-y-auto space-y-1.5 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                        @foreach($relevantTps as $tp)
                                            <label class="flex items-start gap-2 p-1.5 rounded-lg hover:bg-white dark:hover:bg-slate-700/60 cursor-pointer">
                                                <input type="checkbox" name="tp_ids[]" value="{{ $tp->id }}"
                                                       @checked(in_array($tp->id, old('tp_ids', [])))
                                                       class="mt-0.5 rounded text-brand-600">
                                                <span class="leading-snug">
                                                    <strong class="text-slate-900 dark:text-white">{{ $tp->kode_tp }}</strong>
                                                    @if($tp->kktpRule)
                                                        <span class="text-[10px] px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                            KKTP {{ number_format($tp->kktpRule->batas_tuntas, 0) }}
                                                        </span>
                                                    @endif
                                                    <span class="block text-[11px] text-slate-500 line-clamp-2">{{ $tp->deskripsi }}</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div>
                            <label class="block font-bold mb-1">Keterangan / Rubrik Singkat (Opsional)</label>
                            <textarea name="notes" rows="2" placeholder="Catatan pelaksanaan atau kriteria penilaian..."
                                      class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold shadow-sm transition">
                            <i class="fa-solid fa-arrow-right mr-1"></i> Buat & Lanjut Input Nilai
                        </button>
                    </form>
                @endif
            </div>

            <!-- Daftar Sesi Penilaian Tercatat -->
            <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                        Daftar Sesi {{ $meta['short'] }} ({{ $assessments->count() }})
                    </h3>
                    <span class="text-xs text-slate-400">Total Siswa Rombel: {{ $students->count() }}</span>
                </div>

                @if($assessments->isEmpty())
                    <div class="text-center py-12 text-xs text-slate-400">
                        <i class="fa-regular fa-clipboard text-3xl mb-2 block"></i>
                        Belum ada sesi {{ strtolower($meta['short']) }} untuk kelas dan mata pelajaran ini.
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($assessments as $item)
                            @php
                                $filledScores = $item->scores->whereNotNull('score');
                                $avgScore = $filledScores->isNotEmpty() ? round((float) $filledScores->avg('score'), 1) : null;
                            @endphp
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[11px] font-semibold text-slate-400">
                                            <i class="fa-regular fa-calendar mr-1"></i>{{ $item->assessment_date?->format('d M Y') }}
                                        </span>
                                        @if($item->additionalType)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                {{ $item->additionalType->nama_tipe }}
                                            </span>
                                        @endif
                                        @foreach($item->focus_tags ?? [] as $tag)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">
                                                {{ $tag }}
                                            </span>
                                        @endforeach
                                        @if($category === 'additional')
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-200/80 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                                {{ match($item->calculation_role) {
                                                    'include_formative' => 'Masuk Formatif',
                                                    'separate_component' => 'Komponen Tambahan',
                                                    default => 'Diagnostik Non-Bobot',
                                                } }}
                                            </span>
                                        @endif
                                    </div>

                                    <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ $item->title }}</h4>

                                    @if($item->tujuanPembelajarans->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($item->tujuanPembelajarans as $tp)
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-500/20">
                                                    {{ $tp->kode_tp }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="flex items-center gap-4 text-[11px] text-slate-500 pt-0.5">
                                        <span>Progres: <strong>{{ $filledScores->count() }}/{{ $students->count() }}</strong> siswa</span>
                                        <span>Rata-rata: <strong class="text-brand-600 dark:text-brand-400">{{ $avgScore ?? '-' }}</strong></span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('assessments.scores', $item) }}"
                                       class="px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-sm transition inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-table-cells"></i>
                                        <span>{{ $isLocked ? 'Lihat Nilai' : 'Input Nilai' }}</span>
                                    </a>

                                    @if(! $isLocked)
                                        <form id="del-ass-{{ $item->id }}" action="{{ route('assessments.destroy', $item) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    data-form="del-ass-{{ $item->id }}"
                                                    data-title="{{ $item->title }}"
                                                    @click="confirmDelete($el.dataset.form, $el.dataset.title)"
                                                    class="p-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-300 text-xs">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- SUB-TAB 2A: MATRIKS KETERCAPAIAN TP & KKTP (KHUSUS FORMATIF) -->
        @if($category === 'formative')
            <div x-show="subTab === 'rekap'" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <div class="mb-4">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Matriks Ketercapaian Tujuan Pembelajaran (TP) & KKTP</h3>
                    <p class="text-xs text-slate-500">Otomatis mengevaluasi rata-rata nilai Formatif (serta Penilaian Tambahan yang digabung ke Formatif) terhadap batas KKTP per TP.</p>
                </div>

                @if($relevantTps->isEmpty())
                    <p class="text-xs text-slate-400 py-8 text-center">Belum ada Tujuan Pembelajaran (TP) yang dikonfigurasi pada mata pelajaran ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                                    <th class="pb-3">No</th>
                                    <th class="pb-3">Nama Siswa</th>
                                    @foreach($relevantTps as $tp)
                                        <th class="pb-3 text-center">
                                            {{ $tp->kode_tp }}
                                            <span class="block text-[10px] font-normal lowercase">KKTP ≥ {{ number_format($tp->kktpRule?->batas_tuntas ?? 75, 0) }}</span>
                                        </th>
                                    @endforeach
                                    <th class="pb-3 text-center">Ketuntasan TP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($students as $idx => $st)
                                    @php $row = $tpMatrix[$st->id] ?? null; @endphp
                                    <tr>
                                        <td class="py-3 text-slate-400">{{ $idx + 1 }}</td>
                                        <td class="py-3 font-bold">{{ $st->nama_lengkap }}</td>
                                        @foreach($relevantTps as $tp)
                                            @php
                                                $cell = $row['tps'][$tp->id] ?? ['avg' => null, 'status' => 'Belum Dinilai', 'passed' => null];
                                                $badge = match(true) {
                                                    $cell['avg'] === null => 'bg-slate-100 text-slate-400 dark:bg-slate-800',
                                                    $cell['passed'] === true => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                                                    $cell['status'] === 'Perlu Bimbingan' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                                                    default => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                                                };
                                            @endphp
                                            <td class="py-3 text-center">
                                                <span class="inline-flex flex-col items-center px-2.5 py-1 rounded-xl text-[11px] font-bold {{ $badge }}">
                                                    <span>{{ $cell['avg'] ?? '-' }}</span>
                                                    <span class="text-[9px] font-semibold">{{ $cell['status'] }}</span>
                                                </span>
                                            </td>
                                        @endforeach
                                        <td class="py-3 text-center font-extrabold">
                                            {{ $row['passed_count'] ?? 0 }} / {{ $row['total_tps'] ?? 0 }} TP
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        <!-- SUB-TAB 2B: REKAP PROSES, KEMAMPUAN & PEMAHAMAN (KHUSUS PENILAIAN TAMBAHAN) -->
        @if($category === 'additional')
            <div x-show="subTab === 'rekap'" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <div class="mb-4">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Rekap Proses, Kemampuan & Pemahaman Siswa</h3>
                    <p class="text-xs text-slate-500">Ringkasan perkembangan siswa dari seluruh item Penilaian Tambahan untuk menentukan tindak lanjut remedial atau pengayaan.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                                <th class="pb-3">No</th>
                                <th class="pb-3">Nama Siswa</th>
                                <th class="pb-3 text-center">Item Diikuti</th>
                                <th class="pb-3 text-center">Fokus Proses</th>
                                <th class="pb-3 text-center">Fokus Kemampuan</th>
                                <th class="pb-3 text-center">Fokus Pemahaman</th>
                                <th class="pb-3 text-center">Rata-Rata</th>
                                <th class="pb-3">Catatan Observasi Guru</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($students as $idx => $st)
                                @php $rec = $additionalRecap[$st->id] ?? null; @endphp
                                <tr>
                                    <td class="py-3 text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="py-3 font-bold">{{ $st->nama_lengkap }}</td>
                                    <td class="py-3 text-center">{{ $rec['participated_count'] ?? 0 }} / {{ $rec['total_items'] ?? 0 }}</td>
                                    <td class="py-3 text-center font-semibold">{{ $rec['avg_proses'] ?? '-' }}</td>
                                    <td class="py-3 text-center font-semibold">{{ $rec['avg_kemampuan'] ?? '-' }}</td>
                                    <td class="py-3 text-center font-semibold">{{ $rec['avg_pemahaman'] ?? '-' }}</td>
                                    <td class="py-3 text-center font-extrabold text-brand-600 dark:text-brand-400">{{ $rec['avg_overall'] ?? '-' }}</td>
                                    <td class="py-3 text-[11px] text-slate-500 max-w-xs">
                                        @if(! empty($rec['notes']))
                                            <ul class="list-disc pl-4 space-y-0.5">
                                                @foreach($rec['notes'] as $note)
                                                    <li>{{ $note }}</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('assessmentIndexPage', () => ({
            subTab: 'sesi',
            typeFocusMap: @js($typesPayload),
            selectedTypeId: @js($defaultTypeId),
            focusTags: @js($defaultFocuses),
            onTypeChange() {
                const defaults = this.typeFocusMap[this.selectedTypeId];
                if (Array.isArray(defaults) && defaults.length > 0) {
                    this.focusTags = [...defaults];
                }
            },
            confirmDelete(formId, label) {
                window.SwalKM.fire({
                    title: 'Hapus Sesi Penilaian?',
                    text: 'Seluruh skor siswa pada sesi "' + label + '" juga akan dihapus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then((res) => {
                    if (res.isConfirmed) {
                        document.getElementById(formId).submit();
                    }
                });
            }
        }));
    });
</script>
@endpush