<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title') | TPS Portal</title>
    @include('partials.theme')
</head>
<body class="min-h-full bg-[#f4f7fc] dark:bg-[#0b1220] text-slate-800 dark:text-slate-100 antialiased flex items-center justify-center p-4 sm:p-6">
    @php
        $logoUrl = asset('images/toyota-logo.png');
    @endphp

    <main class="w-full max-w-xl bg-white dark:bg-[#111c2e] rounded-2xl border border-slate-200/90 dark:border-slate-700/60 overflow-hidden text-center">
        {{-- Crisp Toyota Red Brand Strip --}}
        <div class="h-1.5 w-full bg-[#eb0a1e]"></div>

        <div class="px-6 sm:px-8 pt-6 pb-7 space-y-5">
            {{-- Visual Focal Moment: Animated Toyota Mechanic (404–503) or Code Badge (403) --}}
            @hasSection('illustration')
                @yield('illustration')
            @else
                <div class="mx-auto w-14 h-14 rounded-2xl flex items-center justify-center @yield('badge_class', 'bg-blue-50 text-blue-600 border border-blue-200')">
                    <span class="text-lg font-black tabular-nums">@yield('code')</span>
                </div>
            @endif

            {{-- Heading & Plain-Language Explanation --}}
            <div class="space-y-2 max-w-md mx-auto">
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-[-0.02em] leading-tight">
                    @yield('title')
                </h1>
                <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    @yield('message')
                </p>
                @hasSection('hint')
                    <p class="text-xs text-slate-500 dark:text-slate-400 pt-0.5 leading-relaxed">
                        @yield('hint')
                    </p>
                @endif
            </div>

            {{-- Clear Recovery Actions --}}
            <div class="pt-1 flex flex-wrap items-center justify-center gap-3">
                @yield('actions')
                <button type="button" onclick="window.history.back()"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                    &larr; Kembali
                </button>
                <a href="{{ url('/') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#eb0a1e] hover:bg-[#c80819] text-white text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#eb0a1e] focus-visible:ring-offset-2">
                    Ke Halaman Utama
                </a>
            </div>

            {{-- Branded Footer Strip --}}
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-400">
                <span class="font-semibold text-slate-500 dark:text-slate-400">TPS-G Portal &bull; OMDD Genba Support</span>
                <img src="{{ $logoUrl }}" alt="TOYOTA" class="h-4 w-auto object-contain opacity-90">
            </div>
        </div>
    </main>
</body>
</html>
