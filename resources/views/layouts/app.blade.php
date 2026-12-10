<!DOCTYPE html>
<html lang="id"
      x-data="{
          darkMode: localStorage.getItem('km_theme') === 'dark',
          sidebarOpen: false,
          toggleTheme() {
              this.darkMode = !this.darkMode;
              localStorage.setItem('km_theme', this.darkMode ? 'dark' : 'light');
          }
      }"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $appSchool->nama_sekolah ?? 'E-Rapor Kurikulum Merdeka' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'sans-serif'] },
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            900: '#312e81',
                        }
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100 antialiased font-sans">

<div class="min-h-screen flex">
    <!-- Backdrop Mobile -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-slate-900/60 backdrop-blur-xs lg:hidden"></div>

    <!-- Sidebar Navigasi -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed lg:sticky lg:top-0 lg:h-screen shrink-0 inset-y-0 left-0 z-40 w-72 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col transition-transform duration-200 ease-out">

        <!-- Brand Header -->
        <div class="h-16 px-5 flex items-center justify-between border-b border-slate-200 dark:border-slate-800">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-brand-600 text-white flex items-center justify-center shadow-sm">
                    <i class="fa-solid fa-graduation-cap text-base"></i>
                </div>
                <div class="leading-tight">
                    <span class="block font-extrabold text-sm tracking-tight text-slate-900 dark:text-white">
                        SiNilai Merdeka
                    </span>
                    <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        Kurikulum Merdeka
                    </span>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Menu Navigasi -->
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-5 text-sm">
            <div>
                <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Utama</p>
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70' }}">
                    <i class="fa-solid fa-chart-pie w-4 text-center"></i>
                    <span>Dashboard Ringkas</span>
                </a>
            </div>

            <div>
                <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Alur Penilaian</p>
                <div class="space-y-1">
                    <a href="{{ route('assessments.pretest') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                        <i class="fa-solid fa-compass w-4 text-center text-sky-500"></i>
                        <span>1. Pre-Test (Awal)</span>
                    </a>
                    <a href="{{ route('assessments.formative') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                        <i class="fa-solid fa-list-check w-4 text-center text-emerald-500"></i>
                        <span>2. Formatif (TP & KKTP)</span>
                    </a>
                    <a href="{{ route('assessments.slm') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                        <i class="fa-solid fa-layer-group w-4 text-center text-indigo-500"></i>
                        <span>3. Sumatif Materi (SLM)</span>
                    </a>
                    <a href="{{ route('assessments.additional') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                        <span class="flex items-center gap-3">
                            <i class="fa-solid fa-circle-plus w-4 text-center text-amber-500"></i>
                            <span>4. Tambah Penilaian</span>
                        </span>
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">Proses</span>
                    </a>
                    <a href="{{ route('asas.index') }}"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                        <span class="flex items-center gap-3">
                            <i class="fa-solid fa-sliders w-4 text-center text-rose-500"></i>
                            <span>5. ASAS & Katrol Nilai</span>
                        </span>
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">Katrol</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Rekap & Cetak</p>
                <div class="space-y-1">
                    <a href="{{ route('asas.finalize') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                        <i class="fa-solid fa-lock w-4 text-center text-violet-500"></i>
                        <span>Finalisasi Nilai Akhir</span>
                    </a>
                    <a href="{{ route('reports.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                        <i class="fa-solid fa-file-export w-4 text-center text-teal-500"></i>
                        <span>Export Excel & Cetak PDF</span>
                    </a>
                </div>
            </div>

            @if(auth()->user()?->isAdmin())
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Administrasi Sistem</p>
                    <div class="space-y-1">
                        <a href="{{ route('admin.master.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                            <i class="fa-solid fa-database w-4 text-center"></i>
                            <span>Master Sekolah & Siswa</span>
                        </a>
                        <a href="{{ route('admin.kurikulum.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                            <i class="fa-solid fa-book-open-reader w-4 text-center"></i>
                            <span>CP, TP & Aturan KKTP</span>
                        </a>
                        <a href="{{ route('admin.bobot.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70 transition">
                            <i class="fa-solid fa-scale-balanced w-4 text-center"></i>
                            <span>Skema Bobot & Katrol</span>
                        </a>
                    </div>
                </div>
            @endif
        </nav>

        <!-- Footer Profil Pengguna -->
        <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-9 h-9 rounded-full bg-brand-600/15 text-brand-700 dark:text-brand-300 font-bold flex items-center justify-center text-sm">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</p>
                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold uppercase px-2 py-0.5 rounded-full {{ auth()->user()->isAdmin() ? 'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' }}">
                        <i class="fa-solid {{ auth()->user()->isAdmin() ? 'fa-shield-halved' : 'fa-chalkboard-user' }}"></i>
                        {{ auth()->user()->isAdmin() ? 'Admin Kurikulum' : 'Guru Pengampu' }}
                    </span>
                </div>
            </div>
            <form id="logout-form" action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="button" onclick="confirmLogout()"
                        class="w-full py-2 px-3 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-50 hover:bg-rose-100 dark:bg-rose-500/10 dark:hover:bg-rose-500/20 transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Keluar Aplikasi</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Area Konten Utama -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Topbar -->
        <header class="h-16 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 px-4 lg:px-8 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <div>
                    <h1 class="text-base lg:text-lg font-bold text-slate-900 dark:text-white leading-tight">
                        @yield('page_title', 'Dashboard')
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400 hidden sm:block">
                        {{ $appSchool->nama_sekolah ?? 'Sekolah Kurikulum Merdeka' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @if($appActiveYear)
                    <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300 border border-brand-200/70 dark:border-brand-500/30">
                        <i class="fa-regular fa-calendar-check"></i>
                        TA {{ $appActiveYear->tahun }} • {{ $appActiveYear->semester }}
                    </span>
                @endif

                <button @click="toggleTheme()" type="button" title="Ubah Tema Terang/Gelap"
                        class="w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <i class="fa-solid" :class="darkMode ? 'fa-sun text-amber-400' : 'fa-moon'"></i>
                </button>
            </div>
        </header>

        <!-- Isi Halaman -->
        <main class="flex-1 p-4 lg:p-8 max-w-7xl w-full mx-auto">
            @yield('content')
        </main>
    </div>
</div>

<!-- Konfigurasi SweetAlert2 Custom Theme & Motion -->
<script>
    window.SwalKM = {
        fire(options) {
            const isDark = document.documentElement.classList.contains('dark');
            return Swal.fire({
                background: isDark ? '#0f172a' : '#ffffff',
                color: isDark ? '#f1f5f9' : '#1e293b',
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: isDark ? '#334155' : '#94a3b8',
                customClass: {
                    popup: 'rounded-2xl border ' + (isDark ? 'border-slate-800' : 'border-slate-200'),
                    confirmButton: 'rounded-xl px-4 py-2.5 font-semibold text-sm',
                    cancelButton: 'rounded-xl px-4 py-2.5 font-semibold text-sm',
                },
                ...options
            });
        },
        toast(icon, title) {
            const isDark = document.documentElement.classList.contains('dark');
            return Swal.fire({
                toast: true,
                position: 'top-end',
                icon,
                title,
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true,
                background: isDark ? '#1e293b' : '#ffffff',
                color: isDark ? '#f8fafc' : '#0f172a',
            });
        }
    };

    function confirmLogout() {
        window.SwalKM.fire({
            title: 'Keluar dari Aplikasi?',
            text: 'Pastikan seluruh perubahan nilai sudah tersimpan sebelum keluar.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('logout-form').submit();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        @if(session('swal_success'))
            window.SwalKM.toast('success', @json(session('swal_success')));
        @endif
        @if(session('swal_error'))
            window.SwalKM.fire({ icon: 'error', title: 'Terjadi Kesalahan', text: @json(session('swal_error')) });
        @endif
        @if(session('swal_info'))
            window.SwalKM.fire({ icon: 'info', title: 'Informasi Tahap Pengembangan', text: @json(session('swal_info')) });
        @endif
    });
</script>

<script type="module">
    import { animate } from "https://cdn.jsdelivr.net/npm/motion@11/+esm";
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('[data-motion-card]').forEach((el, idx) => {
            animate(el, { opacity: [0, 1], y: [14, 0] }, { duration: 0.4, delay: idx * 0.06 });
        });
    }
</script>

@stack('scripts')
</body>
</html>