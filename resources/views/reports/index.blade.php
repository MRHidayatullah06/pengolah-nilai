@extends('layouts.app')

@section('title', 'Export Excel & Cetak PDF')
@section('page_title', 'Cetak PDF Kustom (Kertas & Margin) & Export/Import Excel')

@section('content')
<div x-data="reportHubPage()" class="space-y-6">

    <!-- Filter Kelas & Mata Pelajaran -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Atur ukuran kertas dan margin cetak PDF sesuai kebutuhan printer sekolah, atau kelola pertukaran data nilai melalui Microsoft Excel.
            </p>
            @if($selectedAssignment)
                <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                    <span class="px-2.5 py-0.5 rounded-lg font-bold bg-teal-50 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300">
                        Kelas {{ $selectedAssignment->schoolClass->nama_kelas }} (Fase {{ $selectedAssignment->schoolClass->fase }})
                    </span>
                    <span class="font-semibold text-slate-700 dark:text-slate-200">
                        {{ $selectedAssignment->subject->nama_mapel }}
                    </span>
                    @if($isLocked)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <i class="fa-solid fa-shield-check mr-1"></i> Nilai Sudah Disahkan (Final)
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                            Status: Draft
                        </span>
                    @endif
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2 text-xs">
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

            <!-- BAGIAN 1 (7/12): PENGATURAN KERTAS & MARGIN PDF + PREVIEW VISUAL -->
            <div class="xl:col-span-7 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                            <i class="fa-solid fa-print text-rose-500 mr-1.5"></i> Pengaturan Kertas & Margin Cetak PDF
                        </h2>
                        <p class="text-xs text-slate-500">Mendukung A4, F4 (Folio), Letter, Legal, atau ukuran kustom dalam satuan milimeter (mm).</p>
                    </div>
                </div>

                <form id="print-config-form" action="{{ route('reports.preferences.save') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-5 text-xs">
                    @csrf

                    <!-- Input Pengaturan -->
                    <div class="md:col-span-7 space-y-3.5">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">Ukuran Kertas</label>
                                <select name="paper_size" x-model="paperSize" @change="onPresetChange()"
                                        class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold">
                                    @foreach($paperPresets as $key => $info)
                                        <option value="{{ $key }}">{{ $info['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Orientasi Halaman</label>
                                <select name="orientation" x-model="orientation"
                                        class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold">
                                    <option value="portrait">Portrait (Tegak)</option>
                                    <option value="landscape">Landscape (Mendatar)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">Lebar Kertas (mm)</label>
                                <input type="number" step="0.1" min="80" max="1000" name="paper_width" x-model.number="paperWidth"
                                       @input="paperSize = 'Custom'"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Tinggi Kertas (mm)</label>
                                <input type="number" step="0.1" min="80" max="1000" name="paper_height" x-model.number="paperHeight"
                                       @input="paperSize = 'Custom'"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800">
                            <label class="block font-bold mb-2">Pengaturan Margin (mm)</label>
                            <div class="grid grid-cols-4 gap-2">
                                <div>
                                    <span class="block text-[10px] text-slate-400 mb-1">Atas</span>
                                    <input type="number" step="0.5" min="0" max="100" name="margin_top" x-model.number="marginTop"
                                           class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-center font-bold">
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 mb-1">Bawah</span>
                                    <input type="number" step="0.5" min="0" max="100" name="margin_bottom" x-model.number="marginBottom"
                                           class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-center font-bold">
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 mb-1">Kiri</span>
                                    <input type="number" step="0.5" min="0" max="100" name="margin_left" x-model.number="marginLeft"
                                           class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-center font-bold">
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 mb-1">Kanan</span>
                                    <input type="number" step="0.5" min="0" max="100" name="margin_right" x-model.number="marginRight"
                                           class="w-full px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-center font-bold">
                                </div>
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold transition">
                            <i class="fa-solid fa-bookmark mr-1"></i> Simpan Sebagai Preferensi Cetak Saya
                        </button>
                    </div>

                    <!-- Preview Visual Proporsi Kertas & Margin -->
                    <div class="md:col-span-5 flex flex-col items-center justify-center p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-3">Preview Tata Letak Kertas</span>

                        <div class="bg-white dark:bg-slate-900 shadow-md border border-slate-300 dark:border-slate-600 relative transition-all duration-200"
                             :style="paperBoxStyle">
                            <div class="border border-dashed border-rose-400/80 h-full w-full flex flex-col justify-between p-1.5 text-[8px] text-slate-400">
                                <div class="h-2 bg-slate-200 dark:bg-slate-700 rounded w-3/4 mx-auto"></div>
                                <div class="space-y-1 my-auto">
                                    <div class="h-1.5 bg-slate-100 dark:bg-slate-800 rounded w-full"></div>
                                    <div class="h-1.5 bg-slate-100 dark:bg-slate-800 rounded w-full"></div>
                                    <div class="h-1.5 bg-slate-100 dark:bg-slate-800 rounded w-5/6"></div>
                                </div>
                                <div class="h-2 bg-slate-200 dark:bg-slate-700 rounded w-1/3 ml-auto"></div>
                            </div>
                        </div>

                        <p class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mt-3"
                           x-text="effectiveWidth + ' × ' + effectiveHeight + ' mm (' + orientation + ')'"></p>
                    </div>
                </form>

                <!-- Tombol Cetak PDF dengan Parameter Live -->
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <a :href="buildPdfUrl('{{ route('reports.pdf.recap', $selectedAssignment) }}')" target="_blank"
                       class="py-3 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-md shadow-rose-600/20 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-file-pdf text-sm"></i>
                        <span>Cetak PDF Rekap Nilai Akhir</span>
                    </a>

                    <a :href="buildPdfUrl('{{ route('reports.pdf.analytics', $selectedAssignment) }}')" target="_blank"
                       class="py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-md shadow-indigo-600/20 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-chart-simple text-sm"></i>
                        <span>Cetak PDF Capaian TP & Proses</span>
                    </a>
                </div>
            </div>

            <!-- BAGIAN 2 (5/12): EXPORT & IMPORT EXCEL -->
            <div class="xl:col-span-5 space-y-6">
                <!-- Export Rekap Nilai Lengkap -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-1">
                        <i class="fa-solid fa-file-excel text-emerald-600 mr-1.5"></i> Export Rekap Nilai ke Excel (.xlsx)
                    </h3>
                    <p class="text-xs text-slate-500 mb-4">
                        Unduh seluruh rincian Pre-Test, Formatif, SLM, Tambahan, ASAS Asli vs Terkatrol, Nilai Akhir, Predikat, dan Deskripsi Kompetensi.
                    </p>
                    <a href="{{ route('reports.excel.recap', $selectedAssignment) }}"
                       class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-download"></i>
                        <span>Download Excel Rekap Nilai Lengkap</span>
                    </a>
                </div>

                <!-- Download Template & Upload Import Excel -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4 text-xs">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-1">
                            <i class="fa-solid fa-file-arrow-up text-teal-600 mr-1.5"></i> Import Nilai Massal via Excel
                        </h3>
                        <p class="text-slate-500">
                            Unduh template resmi yang sudah berisi daftar NIS & Nama Siswa kelas ini, isi skor (0–100), lalu unggah kembali.
                        </p>
                    </div>

                    <div>
                        <label class="block font-bold mb-1">Pilih Target Komponen Nilai *</label>
                        <select x-model="excelTarget"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold">
                            <option value="asas">5. Nilai ASAS (Skor Mentah / Asli)</option>
                            @foreach($assessments as $ass)
                                <option value="{{ $ass->id }}">
                                    [{{ strtoupper($ass->category) }}] {{ $ass->title }} ({{ $ass->assessment_date?->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <a :href="'{{ route('reports.excel.template', $selectedAssignment) }}?target=' + encodeURIComponent(excelTarget)"
                       class="w-full py-2.5 px-4 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:hover:bg-teal-500/25 dark:text-teal-300 border border-teal-200/70 dark:border-teal-500/30 font-bold transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-file-csv"></i>
                        <span>1. Download Template Excel Sesuai Target</span>
                    </a>

                    @if($isLocked)
                        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-300">
                            <i class="fa-solid fa-lock mr-1"></i> Upload import dinonaktifkan karena nilai pada kelas ini sudah difinalisasi & terkunci.
                        </div>
                    @else
                        <form action="{{ route('reports.excel.import', $selectedAssignment) }}" method="POST" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                            @csrf
                            <input type="hidden" name="target" :value="excelTarget">

                            <div>
                                <label class="block font-bold mb-1">2. Pilih File Excel Hasil Pengisian (.xlsx / .xls / .csv) *</label>
                                <input type="file" name="file" accept=".xlsx,.xls,.csv" required
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-brand-600 file:text-white">
                            </div>

                            <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold shadow-sm transition flex items-center justify-center gap-2">
                                <i class="fa-solid fa-upload"></i>
                                <span>Unggah & Proses Import Nilai</span>
                            </button>
                        </form>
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
        Alpine.data('reportHubPage', () => ({
            presets: @js($paperPresets),
            paperSize: @js($printPrefs['paper_size']),
            orientation: @js($printPrefs['orientation']),
            paperWidth: {{ (float) $printPrefs['width'] }},
            paperHeight: {{ (float) $printPrefs['height'] }},
            marginTop: {{ (float) $printPrefs['margins']['top'] }},
            marginBottom: {{ (float) $printPrefs['margins']['bottom'] }},
            marginLeft: {{ (float) $printPrefs['margins']['left'] }},
            marginRight: {{ (float) $printPrefs['margins']['right'] }},
            excelTarget: 'asas',

            onPresetChange() {
                const p = this.presets[this.paperSize];
                if (p && this.paperSize !== 'Custom') {
                    this.paperWidth = p.width;
                    this.paperHeight = p.height;
                }
            },
            get effectiveWidth() {
                return this.orientation === 'landscape' ? this.paperHeight : this.paperWidth;
            },
            get effectiveHeight() {
                return this.orientation === 'landscape' ? this.paperWidth : this.paperHeight;
            },
            get paperBoxStyle() {
                const scale = 0.48;
                const w = Math.max(80, Math.min(200, Math.round(this.effectiveWidth * scale)));
                const h = Math.max(80, Math.min(220, Math.round(this.effectiveHeight * scale)));
                const pt = Math.max(2, Math.round(this.marginTop * scale));
                const pb = Math.max(2, Math.round(this.marginBottom * scale));
                const pl = Math.max(2, Math.round(this.marginLeft * scale));
                const pr = Math.max(2, Math.round(this.marginRight * scale));

                return `width:${w}px; height:${h}px; padding:${pt}px ${pr}px ${pb}px ${pl}px;`;
            },
            buildPdfUrl(baseUrl) {
                const params = new URLSearchParams({
                    paper_size: this.paperSize,
                    orientation: this.orientation,
                    paper_width: this.paperWidth,
                    paper_height: this.paperHeight,
                    margin_top: this.marginTop,
                    margin_bottom: this.marginBottom,
                    margin_left: this.marginLeft,
                    margin_right: this.marginRight,
                });
                return `${baseUrl}?${params.toString()}`;
            }
        }));
    });
</script>
@endpush