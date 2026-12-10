@extends('layouts.app')

@section('title', 'Master Sekolah & Siswa')
@section('page_title', 'Master Data Sekolah, Rombel, Siswa & Guru')

@section('content')
<div x-data="{
    tab: '{{ $activeTab }}',
    selectedClassId: null,
    selectedClassName: '',
    selectedStudentIds: [],
    openRombelModal(id, name, ids) {
        this.selectedClassId = id;
        this.selectedClassName = name;
        this.selectedStudentIds = ids.map(String);
    },
    confirmDelete(formId, label) {
        window.SwalKM.fire({
            title: 'Hapus Data?',
            text: 'Anda yakin ingin menghapus ' + label + '? Tindakan ini tidak dapat dibatalkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((res) => { if (res.isConfirmed) document.getElementById(formId).submit(); });
    }
}" class="space-y-6">

    <!-- Navigasi Tab -->
    <div class="flex flex-wrap gap-2 bg-white dark:bg-slate-900 p-2 rounded-2xl border border-slate-200 dark:border-slate-800">
        @php
            $tabs = [
                'sekolah' => ['label' => 'Identitas Sekolah', 'icon' => 'fa-school'],
                'tahun_ajaran' => ['label' => 'Tahun Ajaran', 'icon' => 'fa-calendar-days'],
                'kelas' => ['label' => 'Kelas & Rombel', 'icon' => 'fa-chalkboard'],
                'siswa' => ['label' => 'Data Siswa', 'icon' => 'fa-user-graduate'],
                'guru' => ['label' => 'Akun Guru & Admin', 'icon' => 'fa-users-gear'],
                'mapel' => ['label' => 'Mapel & Penugasan', 'icon' => 'fa-book-open'],
            ];
        @endphp
        @foreach($tabs as $key => $info)
            <button type="button" @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-2">
                <i class="fa-solid {{ $info['icon'] }}"></i>
                <span>{{ $info['label'] }}</span>
            </button>
        @endforeach
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs">
            <p class="font-bold mb-1">Periksa kembali isian formulir:</p>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- TAB 1: IDENTITAS SEKOLAH & DEFAULT CETAK -->
    <div x-show="tab === 'sekolah'" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="text-sm font-bold text-slate-900 dark:text-white mb-1">Identitas Sekolah & Pengaturan Kertas Cetak Default</h2>
        <p class="text-xs text-slate-500 mb-5">Data ini akan tampil pada kop laporan PDF dan blok tanda tangan rapor.</p>

        <form action="{{ route('admin.master.school.update') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-bold mb-1">Nama Sekolah *</label>
                <input type="text" name="nama_sekolah" value="{{ old('nama_sekolah', $school->nama_sekolah ?? '') }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            </div>
            <div>
                <label class="block font-bold mb-1">NPSN</label>
                <input type="text" name="npsn" value="{{ old('npsn', $school->npsn ?? '') }}"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            </div>
            <div class="md:col-span-2">
                <label class="block font-bold mb-1">Alamat Lengkap Sekolah</label>
                <input type="text" name="alamat" value="{{ old('alamat', $school->alamat ?? '') }}"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            </div>
            <div>
                <label class="block font-bold mb-1">Nama Kepala Sekolah</label>
                <input type="text" name="kepala_sekolah" value="{{ old('kepala_sekolah', $school->kepala_sekolah ?? '') }}"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            </div>
            <div>
                <label class="block font-bold mb-1">NIP Kepala Sekolah</label>
                <input type="text" name="nip_kepala_sekolah" value="{{ old('nip_kepala_sekolah', $school->nip_kepala_sekolah ?? '') }}"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            </div>
            <div>
                <label class="block font-bold mb-1">Kota Tanda Tangan Rapor *</label>
                <input type="text" name="kota_ttd" value="{{ old('kota_ttd', $school->kota_ttd ?? 'Indonesia') }}" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            </div>
            <div>
                <label class="block font-bold mb-1">URL Logo Sekolah (Supabase Storage / Publik)</label>
                <input type="url" name="logo_url" value="{{ old('logo_url', $school->logo_url ?? '') }}" placeholder="https://..."
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
            </div>

            <div class="md:col-span-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <p class="font-bold text-slate-700 dark:text-slate-300 mb-3">Default Ukuran Kertas & Margin Cetak (mm)</p>
                <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
                    <div>
                        <label class="block font-semibold mb-1">Ukuran Kertas</label>
                        <select name="default_paper_size" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach(['A4', 'F4', 'Letter', 'Legal', 'Custom'] as $ps)
                                <option value="{{ $ps }}" @selected(($school->default_paper_size ?? 'F4') === $ps)>{{ $ps }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Orientasi</label>
                        <select name="default_orientation" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <option value="portrait" @selected(($school->default_orientation ?? 'portrait') === 'portrait')>Portrait</option>
                            <option value="landscape" @selected(($school->default_orientation ?? 'portrait') === 'landscape')>Landscape</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Atas (mm)</label>
                        <input type="number" step="0.5" name="margin_top" value="{{ $school->default_margins['top'] ?? 20 }}" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Bawah (mm)</label>
                        <input type="number" step="0.5" name="margin_bottom" value="{{ $school->default_margins['bottom'] ?? 20 }}" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Kiri (mm)</label>
                        <input type="number" step="0.5" name="margin_left" value="{{ $school->default_margins['left'] ?? 25 }}" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1">Kanan (mm)</label>
                        <input type="number" step="0.5" name="margin_right" value="{{ $school->default_margins['right'] ?? 20 }}" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                </div>
            </div>

            <div class="md:col-span-2 flex justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold shadow-sm transition">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Identitas Sekolah
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 2: TAHUN AJARAN & SEMESTER -->
    <div x-show="tab === 'tahun_ajaran'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Tambah Tahun Ajaran</h3>
            <form action="{{ route('admin.master.year.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold mb-1">Tahun Pelajaran *</label>
                    <input type="text" name="tahun" placeholder="Contoh: 2026/2027" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold mb-1">Semester *</label>
                    <select name="semester" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" class="rounded text-brand-600">
                    <span>Langsung jadikan Tahun Ajaran Aktif</span>
                </label>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">
                    <i class="fa-solid fa-plus mr-1"></i> Simpan Tahun Ajaran
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Daftar Tahun Ajaran & Semester</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                            <th class="pb-3">Tahun Ajaran</th>
                            <th class="pb-3">Semester</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($academicYears as $ay)
                            <tr>
                                <td class="py-3 font-bold">{{ $ay->tahun }}</td>
                                <td class="py-3">{{ $ay->semester }}</td>
                                <td class="py-3">
                                    @if($ay->is_active)
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500 dark:bg-slate-800">Arsip</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    @if(! $ay->is_active)
                                        <form action="{{ route('admin.master.year.activate', $ay) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-brand-50 text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 font-semibold">
                                                Aktifkan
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

    <!-- TAB 3: KELAS & ROMBONGAN BELAJAR -->
    <div x-show="tab === 'kelas'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <h3 class="text-sm font-bold mb-4">Tambah Kelas Baru</h3>
                <form action="{{ route('admin.master.class.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Tahun Ajaran *</label>
                        <select name="academic_year_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach($academicYears as $ay)
                                <option value="{{ $ay->id }}" @selected($ay->is_active)>{{ $ay->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Nama Kelas *</label>
                            <input type="text" name="nama_kelas" placeholder="X-B / VII-A" required
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Tingkat *</label>
                            <input type="text" name="tingkat" placeholder="X / VII" required
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Fase Kurikulum Merdeka *</label>
                        <select name="fase" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach(['A' => 'Fase A (Kelas 1-2 SD)', 'B' => 'Fase B (Kelas 3-4 SD)', 'C' => 'Fase C (Kelas 5-6 SD)', 'D' => 'Fase D (Kelas 7-9 SMP)', 'E' => 'Fase E (Kelas 10 SMA/SMK)', 'F' => 'Fase F (Kelas 11-12 SMA/SMK)'] as $f => $flabel)
                                <option value="{{ $f }}" @selected($f === 'E')>{{ $flabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Wali Kelas</label>
                        <select name="wali_kelas_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <option value="">-- Pilih Wali Kelas --</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">
                        <i class="fa-solid fa-plus mr-1"></i> Simpan Kelas
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <h3 class="text-sm font-bold mb-4">Daftar Kelas & Anggota Rombel</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                                <th class="pb-3">Kelas</th>
                                <th class="pb-3">Fase / Tingkat</th>
                                <th class="pb-3">Wali Kelas</th>
                                <th class="pb-3 text-center">Siswa</th>
                                <th class="pb-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($classes as $cls)
                                <tr>
                                    <td class="py-3 font-bold">{{ $cls->nama_kelas }}</td>
                                    <td class="py-3">Fase {{ $cls->fase }} ({{ $cls->tingkat }})</td>
                                    <td class="py-3">{{ $cls->waliKelas->name ?? '-' }}</td>
                                    <td class="py-3 text-center font-bold">{{ $cls->students->count() }}</td>
                                    <td class="py-3 text-right space-x-1">
                                        <button type="button"
                                                @click='openRombelModal({{ $cls->id }}, @json($cls->nama_kelas), @json($cls->students->pluck("id")))'
                                                class="px-2.5 py-1.5 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 dark:bg-sky-500/15 dark:text-sky-300 font-semibold">
                                            <i class="fa-solid fa-users mr-1"></i> Rombel
                                        </button>
                                        <form id="del-class-{{ $cls->id }}" action="{{ route('admin.master.class.destroy', $cls) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" @click="confirmDelete('del-class-{{ $cls->id }}', 'kelas {{ $cls->nama_kelas }}')"
                                                    class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-300">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Panel Penempatan Siswa ke Rombel -->
                <div x-show="selectedClassId !== null" x-cloak class="mt-6 pt-5 border-t border-slate-200 dark:border-slate-800">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400">
                            Atur Anggota Rombel Kelas <span x-text="selectedClassName"></span>
                        </h4>
                        <button type="button" @click="selectedClassId = null" class="text-xs text-slate-400 hover:text-slate-600">Tutup</button>
                    </div>
                    <form :action="'{{ url('/admin/master/kelas') }}/' + selectedClassId + '/siswa'" method="POST" class="space-y-3 text-xs">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-56 overflow-y-auto p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            @foreach($students->where('is_active', true) as $st)
                                <label class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-white dark:hover:bg-slate-800 cursor-pointer">
                                    <input type="checkbox" name="student_ids[]" value="{{ $st->id }}" x-model="selectedStudentIds" class="rounded text-brand-600">
                                    <span class="truncate">{{ $st->nis }} — {{ $st->nama_lengkap }}</span>
                                </label>
                            @endforeach
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand-600 text-white font-bold">
                            Simpan Anggota Rombel
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 4: DATA SISWA -->
    <div x-show="tab === 'siswa'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Tambah Siswa Baru</h3>
            <form action="{{ route('admin.master.student.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">NIS *</label>
                        <input type="text" name="nis" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">NISN</label>
                        <input type="text" name="nisn" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                </div>
                <div>
                    <label class="block font-bold mb-1">Nama Lengkap Siswa *</label>
                    <input type="text" name="nama_lengkap" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">Jenis Kelamin *</label>
                        <select name="jenis_kelamin" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Masukkan ke Kelas</label>
                        <select name="class_id" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <option value="">-- Opsional --</option>
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">
                    <i class="fa-solid fa-user-plus mr-1"></i> Simpan Data Siswa
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Daftar Siswa ({{ $students->count() }})</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                            <th class="pb-3">NIS / NISN</th>
                            <th class="pb-3">Nama Lengkap</th>
                            <th class="pb-3">L/P</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($students as $st)
                            <tr>
                                <td class="py-2.5 font-mono">{{ $st->nis }} <span class="text-slate-400">/ {{ $st->nisn ?? '-' }}</span></td>
                                <td class="py-2.5 font-bold">{{ $st->nama_lengkap }}</td>
                                <td class="py-2.5">{{ $st->jenis_kelamin }}</td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $st->is_active ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $st->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-2.5 text-right">
                                    <form action="{{ route('admin.master.student.toggle', $st) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 font-semibold">
                                            {{ $st->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 5: AKUN GURU & ADMIN -->
    <div x-show="tab === 'guru'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Tambah Akun Guru / Admin</h3>
            <form action="{{ route('admin.master.user.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold mb-1">Nama Lengkap & Gelar *</label>
                    <input type="text" name="name" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                <div>
                    <label class="block font-bold mb-1">Email Login *</label>
                    <input type="email" name="email" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold mb-1">NIP</label>
                        <input type="text" name="nip" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Hak Akses *</label>
                        <select name="role" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <option value="user">User (Guru)</option>
                            <option value="admin">Admin Kurikulum</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-bold mb-1">Kata Sandi Awal (min. 6 karakter) *</label>
                    <input type="password" name="password" required minlength="6" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">
                    <i class="fa-solid fa-plus mr-1"></i> Buat Akun Pengguna
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Daftar Pengguna Sistem</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                            <th class="pb-3">Nama / NIP</th>
                            <th class="pb-3">Email</th>
                            <th class="pb-3">Role</th>
                            <th class="pb-3">Status</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($users as $u)
                            <tr>
                                <td class="py-2.5">
                                    <p class="font-bold">{{ $u->name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $u->nip ?? 'Tanpa NIP' }}</p>
                                </td>
                                <td class="py-2.5">{{ $u->email }}</td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $u->isAdmin() ? 'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300' : 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300' }}">
                                        {{ $u->role }}
                                    </span>
                                </td>
                                <td class="py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-2.5 text-right">
                                    @if((int) auth()->id() !== (int) $u->id)
                                        <form action="{{ route('admin.master.user.toggle', $u) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 font-semibold">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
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

    <!-- TAB 6: MATA PELAJARAN & PENUGASAN MENGAJAR -->
    <div x-show="tab === 'mapel'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="space-y-6">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <h3 class="text-sm font-bold mb-4">Tambah Mata Pelajaran</h3>
                <form action="{{ route('admin.master.subject.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Kode Mapel *</label>
                        <input type="text" name="kode_mapel" placeholder="IPA-X / BIN-X" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Nama Mata Pelajaran *</label>
                        <input type="text" name="nama_mapel" placeholder="Bahasa Indonesia" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Kelompok *</label>
                        <input type="text" name="kelompok" value="Mata Pelajaran Umum" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">
                        Simpan Mata Pelajaran
                    </button>
                </form>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
                <h3 class="text-sm font-bold mb-4">Plotting Guru Pengampu</h3>
                <form action="{{ route('admin.master.assignment.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Tahun Ajaran *</label>
                        <select name="academic_year_id" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach($academicYears as $ay)
                                <option value="{{ $ay->id }}" @selected($ay->is_active)>{{ $ay->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Kelas *</label>
                        <select name="class_id" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->nama_kelas }} (Fase {{ $cls->fase }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Mata Pelajaran *</label>
                        <select name="subject_id" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->kode_mapel }} — {{ $sub->nama_mapel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Guru Pengampu *</label>
                        <select name="user_id" required class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                        Simpan Penugasan Guru
                    </button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="text-sm font-bold mb-4">Daftar Penugasan Mengajar Aktif</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-400 uppercase">
                            <th class="pb-3">Kelas</th>
                            <th class="pb-3">Mata Pelajaran</th>
                            <th class="pb-3">Guru Pengampu</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($assignments as $ta)
                            <tr>
                                <td class="py-3 font-bold">{{ $ta->schoolClass->nama_kelas ?? '-' }}</td>
                                <td class="py-3">{{ $ta->subject->nama_mapel ?? '-' }}</td>
                                <td class="py-3">{{ $ta->teacher->name ?? '-' }}</td>
                                <td class="py-3 text-right">
                                    <form id="del-ta-{{ $ta->id }}" action="{{ route('admin.master.assignment.destroy', $ta) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" @click="confirmDelete('del-ta-{{ $ta->id }}', 'penugasan mengajar ini')"
                                                class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-500/15 dark:text-rose-300">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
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