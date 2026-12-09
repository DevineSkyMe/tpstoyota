@extends('layouts.app')

@section('title', 'Pengaturan Akun — TPS Portal')

@section('content')
    @php
        $employee = $user->employee;
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        {{-- Breadcrumb & Header --}}
        <div class="space-y-1">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700 transition">Home</a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-900 font-semibold">Pengaturan</span>
            </nav>
            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">
                Pengaturan Akun
            </h1>
            <p class="text-xs text-slate-500">
                Kelola keamanan kata sandi, informasi akun login, dan preferensi tampilan portal.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Main Column: Ubah Password --}}
            <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm space-y-5">
                <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200/70 text-blue-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Keamanan &amp; Ubah Password</h2>
                        <p class="text-xs text-slate-500">Gunakan password minimal 6 karakter dan berbeda dari password default.</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <p class="font-semibold">{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('settings.password') }}" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')

                    <div class="space-y-1.5">
                        <label for="current_password" class="block font-bold text-slate-700">
                            Password Saat Ini <span class="text-rose-500">*</span>
                        </label>
                        <input id="current_password"
                               type="password"
                               name="current_password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan password saat ini"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        @error('current_password')
                            <p class="text-rose-600 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="new_password" class="block font-bold text-slate-700">
                                Password Baru <span class="text-rose-500">*</span>
                            </label>
                            <input id="new_password"
                                   type="password"
                                   name="password"
                                   required
                                   minlength="6"
                                   autocomplete="new-password"
                                   placeholder="Minimal 6 karakter"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            @error('password')
                                <p class="text-rose-600 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="password_confirmation" class="block font-bold text-slate-700">
                                Konfirmasi Password Baru <span class="text-rose-500">*</span>
                            </label>
                            <input id="password_confirmation"
                                   type="password"
                                   name="password_confirmation"
                                   required
                                   minlength="6"
                                   autocomplete="new-password"
                                   placeholder="Ulangi password baru"
                                   class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                        <input type="checkbox" id="toggle-show-passwords" class="w-4 h-4 rounded border-slate-300 text-blue-600">
                        <span>Tampilkan password</span>
                    </label>

                    <div class="pt-2 flex items-center justify-end">
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white font-bold shadow-md shadow-blue-500/20 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="M5 13l4 4L19 7"/>
                            </svg>
                            Perbarui Password
                        </button>
                    </div>
                </form>
            </section>

            {{-- Side Column: Account Summary + Display Theme --}}
            <aside class="lg:col-span-5 space-y-5">
                <section class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <h2 class="text-sm font-bold text-slate-900">Informasi Akun</h2>
                        <a href="{{ route('profile') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat Profil &rarr;</a>
                    </div>

                    <dl class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Nama</dt>
                            <dd class="font-bold text-slate-900 text-right">{{ $user->display_name }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Username Login</dt>
                            <dd class="font-mono font-semibold text-slate-800 text-right">{{ $user->username }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Email</dt>
                            <dd class="font-medium text-slate-700 text-right truncate">{{ $user->email ?: '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Role</dt>
                            <dd>
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-bold text-[11px]">
                                    {{ $user->role_label }}
                                </span>
                            </dd>
                        </div>
                        @if ($employee)
                            <div class="flex items-center justify-between gap-3 pt-2 border-t border-slate-100">
                                <dt class="text-slate-500">Plant / Dept</dt>
                                <dd class="font-medium text-slate-700 text-right">
                                    {{ $employee->plant?->name ?? '-' }} / {{ $employee->department?->name ?? '-' }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <section class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Tampilan Tema</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Beralih antara mode terang dan mode gelap.</p>
                        </div>
                        <button type="button"
                                onclick="window.tpsToggleTheme && window.tpsToggleTheme()"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold transition shrink-0">
                            <svg data-theme-icon="moon" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                            </svg>
                            <svg data-theme-icon="sun" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                            </svg>
                            Ganti Tema
                        </button>
                    </div>
                </section>
            </aside>
        </div>
    </div>

    <script>
        (function () {
            var toggle = document.getElementById('toggle-show-passwords');
            if (!toggle) return;
            toggle.addEventListener('change', function () {
                var type = toggle.checked ? 'text' : 'password';
                ['current_password', 'new_password', 'password_confirmation'].forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) el.type = type;
                });
            });
        })();
    </script>
@endsection
