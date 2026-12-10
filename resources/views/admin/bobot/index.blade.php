@extends('layouts.app')

@section('title', 'Skema Bobot & Katrol')
@section('page_title', 'Skema Bobot Penilaian (100%), Katrol & Tipe Penilaian Tambahan')

@section('content')
<div x-data="{
    pretest: {{ old('bobot_pretest', 0) }},
    formatif: {{ old('bobot_formatif', 30) }},
    slm: {{ old('bobot_slm', 30) }},
    tambahan: {{ old('bobot_tambahan', 10) }},
    asas: {{ old('bobot_asas', 30) }},
    get total() {
        return Math.round((Number(this.pretest || 0) + Number(this.formatif || 0) + Number(this.slm || 0) + Number(this.tambahan || 0) + Number(this.asas || 0)) * 100) / 100;
    },
    get isValid() {
        return Math.abs(this.total - 100) < 0.001;
    },
    confirmDelete(formId, label) {
        window.SwalKM.fire({
            title: 'Hapus Konfigurasi?',
            text: 'Yakin menghapus ' + label + '?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((res) => { if (res.isConfirmed) document.getElementById(formId).submit(); });
    }
}" class="space-y-6">

    <!-- BAGIAN 1: SKEMA BOBOT & KEBIJAKAN KATROL -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="text-sm font-bold mb-1">Atur Skema Bobot & Kebijakan Katrol</h2>
            <p class="text-xs text-slate-500 mb-4">Jumlah seluruh bobot komponen wajib tepat <strong>100%</strong>.</p>

            <form action="{{ route('admin.bobot.scheme.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">

                <div>
                    <label class="block font-bold mb-1">Berlaku Untuk</label>
                    <select name="subject_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="">Global Default (Semua Mata Pelajaran)</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}">Khusus: {{ $sub->nama_mapel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">Pre-Test (%)</label>
                        <input type="number" step="0.5" min="0" max="100" name="bobot_pretest" x-model.number="pretest" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Formatif TP (%)</label>
                        <input type="number" step="0.5" min="0" max="100" name="bobot_formatif" x-model.number="formatif" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Sumatif SLM (%)</label>
                        <input type="number" step="0.5" min="0" max="100" name="bobot_slm" x-model.number="slm" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Tambahan (%)</label>
                        <input type="number" step="0.5" min="0" max="100" name="bobot_tambahan" x-model.number="tambahan" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div class="col-span-2">
                        <label class="block font-bold mb-1">ASAS (Akhir Semester) (%)</label>
                        <input type="number" step="0.5" min="0" max="100" name="bobot_asas" x-model.number="asas" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                </div>

                <!-- Indikator Validasi Total 100% Real-Time -->
                <div :class="isValid ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30' : 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30'"
                     class="p-3 rounded-xl border flex items-center justify-between font-bold">
                    <span>Total Bobot Komponen:</span>
                    <span><span x-text="total"></span>% <i class="fa-solid ml-1" :class="isValid ? 'fa-circle-check' : 'fa-triangle-exclamation'"></i></span>
                </div>

                <div class="pt-2 border-t border-slate-100 dark:border-slate-800 space-y-3">
                    <div>
                        <label class="block font-bold mb-1">Mode Pembulatan Nilai Akhir</label>
                        <select name="rounding_mode" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <option value="integer">Bilangan Bulat (Contoh: 85)</option>
                            <option value="one_decimal">1 Angka Desimal (Contoh: 85.4)</option>
                            <option value="two_decimals">2 Angka Desimal (Contoh: 85.42)</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Batas Bawah Katrol</label>
                            <input type="number" name="min_floor" value="0" min="0" max="100" required
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Plafon Maks Katrol</label>
                            <input type="number" name="max_cap" value="100" min="0" max="100" required
                                   class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="allow_teacher" value="1" checked class="rounded text-brand-600">
                        <span>Izinkan guru menjalankan katrol nilai ASAS</span>
                    </label>
                </div>

                <button type="submit" :disabled="!isValid"
                        :class="isValid ? 'bg-brand-600 hover:bg-brand-700 cursor-pointer' : 'bg-slate-400 cursor-not-allowed'"
                        class="w-full py-2.5 rounded-xl text-white font-bold transition">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Skema Bobot
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Skema Bobot Aktif (TA {{ $activeYear?->label }})</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                            <th class="pb-3">Cakupan</th>
                            <th class="pb-3 text-center">Pre</th>
                            <th class="pb-3 text-center">Form</th>
                            <th class="pb-3 text-center">SLM</th>
                            <th class="pb-3 text-center">Tamb</th>
                            <th class="pb-3 text-center">ASAS</th>
                            <th class="pb-3">Pembulatan & Katrol</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($schemes as $sc)
                            <tr>
                                <td class="py-3 font-bold">
                                    {{ $sc->subject ? $sc->subject->nama_mapel : 'Global Default' }}
                                </td>
                                <td class="py-3 text-center">{{ number_format($sc->bobot_pretest, 0) }}%</td>
                                <td class="py-3 text-center">{{ number_format($sc->bobot_formatif, 0) }}%</td>
                                <td class="py-3 text-center">{{ number_format($sc->bobot_slm, 0) }}%</td>
                                <td class="py-3 text-center">{{ number_format($sc->bobot_tambahan, 0) }}%</td>
                                <td class="py-3 text-center font-bold text-brand-600">{{ number_format($sc->bobot_asas, 0) }}%</td>
                                <td class="py-3 text-[11px] text-slate-500">
                                    {{ $sc->rounding_mode }} • Cap {{ $sc->katrol_policy['max_cap'] ?? 100 }}
                                </td>
                                <td class="py-3 text-right">
                                    @if($sc->subject_id !== null)
                                        <form id="del-sc-{{ $sc->id }}" action="{{ route('admin.bobot.scheme.destroy', $sc) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" @click="confirmDelete('del-sc-{{ $sc->id }}', 'skema bobot mapel ini')"
                                                    class="px-2 py-1 rounded-lg bg-rose-50 text-rose-600">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- BAGIAN 2: TIPE PENILAIAN TAMBAHAN ("TAMBAH PENILAIAN") -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-1">Tambah Tipe Penilaian Tambahan</h3>
            <p class="text-xs text-slate-500 mb-4">Digunakan guru saat mencatat penilaian proses, kemampuan, dan pemahaman.</p>
            <form action="{{ route('admin.bobot.type.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold mb-1">Nama Tipe Penilaian *</label>
                    <input type="text" name="nama_tipe" placeholder="Contoh: Portofolio Proyek Mini" required
                           class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold mb-1.5">Fokus Penilaian Bawaan *</label>
                    <div class="space-y-1.5">
                        @foreach(['proses' => 'Proses (Keaktifan, Kolaborasi, Kemandirian)', 'kemampuan' => 'Kemampuan (Unjuk Kerja, Praktik, Keterampilan)', 'pemahaman' => 'Pemahaman (Kuis Singkat, Exit Ticket, Tanya Jawab)'] as $fk => $fl)
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="default_focuses[]" value="{{ $fk }}" class="rounded text-brand-600">
                                <span>{{ $fl }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah Tipe Penilaian
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Daftar Tipe Penilaian Tambahan</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                            <th class="pb-3">Nama Tipe</th>
                            <th class="pb-3">Fokus Default</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($additionalTypes as $tp)
                            <tr>
                                <td class="py-3 font-bold">
                                    {{ $tp->nama_tipe }}
                                    @if($tp->is_system)
                                        <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500">Bawaan</span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($tp->default_focuses ?? [] as $f)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                                {{ $f }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tp->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $tp->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 text-right space-x-1">
                                    <form action="{{ route('admin.bobot.type.toggle', $tp) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-semibold">
                                            {{ $tp->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    @if(! $tp->is_system)
                                        <form id="del-type-{{ $tp->id }}" action="{{ route('admin.bobot.type.destroy', $tp) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" @click="confirmDelete('del-type-{{ $tp->id }}', '{{ $tp->nama_tipe }}')"
                                                    class="px-2 py-1 rounded-lg bg-rose-50 text-rose-600">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection