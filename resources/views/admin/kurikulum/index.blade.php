@extends('layouts.app')

@section('title', 'CP, TP & Aturan KKTP')
@section('page_title', 'Capaian Pembelajaran (CP), TP & KKTP')

@section('content')
<div x-data="{
    confirmDelete(formId, label) {
        window.SwalKM.fire({
            title: 'Hapus Item Kurikulum?',
            text: 'Yakin menghapus ' + label + '?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((res) => { if (res.isConfirmed) document.getElementById(formId).submit(); });
    }
}" class="space-y-6">

    <!-- Filter Mata Pelajaran & Fase -->
    <form method="GET" action="{{ route('admin.kurikulum.index') }}"
          class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-wrap items-end gap-3 text-xs">
        <div class="flex-1 min-w-[200px]">
            <label class="block font-bold mb-1">Pilih Mata Pelajaran</label>
            <select name="subject_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected((int) $selectedSubjectId === (int) $sub->id)>
                        {{ $sub->kode_mapel }} — {{ $sub->nama_mapel }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="w-40">
            <label class="block font-bold mb-1">Filter Fase</label>
            <select name="fase" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                <option value="">Semua Fase</option>
                @foreach(['A', 'B', 'C', 'D', 'E', 'F'] as $f)
                    <option value="{{ $f }}" @selected($selectedFase === $f)>Fase {{ $f }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand-600 text-white font-bold">
            <i class="fa-solid fa-filter mr-1"></i> Tampilkan
        </button>
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Tambah CP & TP + KKTP -->
        <div class="space-y-6">
            <!-- Form CP -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <h3 class="text-sm font-bold mb-3">1. Tambah Capaian Pembelajaran (CP)</h3>
                <form action="{{ route('admin.kurikulum.cp.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Mata Pelajaran *</label>
                        <select name="subject_id" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach($subjects as $sub)
                                <option value="{{ $sub->id }}" @selected((int) $selectedSubjectId === (int) $sub->id)>{{ $sub->nama_mapel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Fase *</label>
                            <select name="fase" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                @foreach(['A', 'B', 'C', 'D', 'E', 'F'] as $f)
                                    <option value="{{ $f }}" @selected($f === 'E')>Fase {{ $f }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Kode CP *</label>
                            <input type="text" name="kode_cp" placeholder="CP-MAT-E2" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Deskripsi Capaian Pembelajaran *</label>
                        <textarea name="deskripsi" rows="3" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">
                        <i class="fa-solid fa-plus mr-1"></i> Simpan CP
                    </button>
                </form>
            </div>

            <!-- Form TP & KKTP -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <h3 class="text-sm font-bold mb-3">2. Tambah TP & Aturan KKTP</h3>
                <form action="{{ route('admin.kurikulum.tp.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $activeYear?->id }}">

                    <div>
                        <label class="block font-bold mb-1">Induk Capaian Pembelajaran (CP) *</label>
                        <select name="capaian_pembelajaran_id" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach($cps as $cp)
                                <option value="{{ $cp->id }}">{{ $cp->kode_cp }} (Fase {{ $cp->fase }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Kode TP *</label>
                            <input type="text" name="kode_tp" placeholder="TP-3" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Urutan *</label>
                            <input type="number" name="urutan" value="1" min="1" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Deskripsi Tujuan Pembelajaran *</label>
                        <textarea name="deskripsi" rows="2" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Pendekatan KKTP *</label>
                            <select name="tipe_kktp" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                <option value="interval">Interval Nilai</option>
                                <option value="deskripsi">Deskripsi Kriteria</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Batas Tuntas (0–100) *</label>
                            <input type="number" step="0.5" name="batas_tuntas" value="75" min="0" max="100" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-500 mb-1">Deskripsi Capaian Rapor (Opsional)</label>
                        <input type="text" name="desc_tuntas" placeholder="Mampu menguasai kompetensi dengan baik"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                        <i class="fa-solid fa-check mr-1"></i> Simpan TP & KKTP
                    </button>
                </form>
            </div>
        </div>

        <!-- Daftar CP, TP & KKTP -->
        <div class="lg:col-span-2 space-y-4">
            @forelse($cps as $cp)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                    <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="px-2.5 py-0.5 rounded-lg text-xs font-extrabold bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
                                    {{ $cp->kode_cp }}
                                </span>
                                <span class="text-xs font-semibold text-slate-400">Fase {{ $cp->fase }} • {{ $cp->subject->nama_mapel }}</span>
                            </div>
                            <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed">{{ $cp->deskripsi }}</p>
                        </div>
                        <form id="del-cp-{{ $cp->id }}" action="{{ route('admin.kurikulum.cp.destroy', $cp) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="button" @click="confirmDelete('del-cp-{{ $cp->id }}', '{{ $cp->kode_cp }} beserta seluruh TP di dalamnya')"
                                    class="p-2 rounded-xl text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 text-xs">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>

                    <div class="mt-4 space-y-2.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Daftar Tujuan Pembelajaran (TP) & KKTP:</p>
                        @forelse($cp->tujuanPembelajarans as $tp)
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 flex items-start justify-between gap-3">
                                <div class="text-xs">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="font-extrabold text-slate-900 dark:text-white">{{ $tp->kode_tp }}</span>
                                        @if($tp->kktpRule)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                KKTP ≥ {{ number_format($tp->kktpRule->batas_tuntas, 0) }} ({{ ucfirst($tp->kktpRule->tipe) }})
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-slate-600 dark:text-slate-300">{{ $tp->deskripsi }}</p>
                                </div>
                                <form id="del-tp-{{ $tp->id }}" action="{{ route('admin.kurikulum.tp.destroy', $tp) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" @click="confirmDelete('del-tp-{{ $tp->id }}', '{{ $tp->kode_tp }}')"
                                            class="text-xs text-rose-500 hover:text-rose-700 p-1">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic">Belum ada TP pada CP ini.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-10 text-center text-xs text-slate-400">
                    Belum ada Capaian Pembelajaran (CP) untuk mata pelajaran ini. Silakan tambahkan melalui formulir di samping.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection