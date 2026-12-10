@extends('layouts.guest')

@section('title', 'Masuk Sistem')

@section('content')
<div class="min-h-screen flex items-center justify-center p-4"
     x-data="{
         email: '{{ old('email', '') }}',
         password: '',
         showPass: false,
         fillDemo(role) {
             this.email = role === 'admin' ? 'admin@sekolah.sch.id' : 'guru@sekolah.sch.id';
             this.password = 'password';
         }
     }">

    <div data-motion-card class="w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl shadow-xl shadow-slate-200/60 dark:shadow-none border border-slate-200/80 dark:border-slate-800 p-7 sm:p-9">
        <!-- Header Logo -->
        <div class="text-center mb-7">
            <div class="w-14 h-14 rounded-2xl bg-brand-600 text-white flex items-center justify-center mx-auto mb-4 shadow-lg shadow-brand-600/30">
                <i class="fa-solid fa-graduation-cap text-2xl"></i>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                SiNilai Kurikulum Merdeka
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                {{ $appSchool->nama_sekolah ?? 'Pengolah Nilai Pre-Test s.d. ASAS & Katrol' }}
            </p>
        </div>

        @if($errors->any())
            <div class="mb-5 p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs flex items-start gap-2.5">
                <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                <div>{{ $errors->first() }}</div>
            </div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Email Pengguna
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                        <i class="fa-regular fa-envelope"></i>
                    </span>
                    <input id="email" name="email" type="email" x-model="email" required autofocus
                           placeholder="nama@sekolah.sch.id"
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    Kata Sandi
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    <input id="password" name="password" :type="showPass ? 'text' : 'password'" x-model="password" required
                           placeholder="Masukkan kata sandi"
                           class="w-full pl-10 pr-10 py-2.5 rounded-xl text-sm bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <button type="button" @click="showPass = !showPass"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                        <i class="fa-regular" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>Ingat sesi saya</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-md shadow-brand-600/25 transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-right-to-bracket"></i>
                <span>Masuk ke Aplikasi</span>
            </button>
        </form>

        <!-- Quick Demo Helper -->
        <div class="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800">
            <p class="text-[11px] font-semibold text-center text-slate-400 mb-2.5">Isi Cepat Akun Demo Seeder:</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="fillDemo('admin')"
                        class="py-2 px-3 rounded-xl text-xs font-semibold bg-purple-50 hover:bg-purple-100 text-purple-700 dark:bg-purple-500/10 dark:hover:bg-purple-500/20 dark:text-purple-300 transition">
                    <i class="fa-solid fa-shield-halved mr-1"></i> Akun Admin
                </button>
                <button type="button" @click="fillDemo('guru')"
                        class="py-2 px-3 rounded-xl text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:hover:bg-emerald-500/20 dark:text-emerald-300 transition">
                    <i class="fa-solid fa-chalkboard-user mr-1"></i> Akun Guru
                </button>
            </div>
        </div>
    </div>
</div>
@endsection