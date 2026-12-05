<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TPS Advance (KP 1 &amp; Advance) — TPS Portal</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
    @include('partials.theme')
</head>
<body class="h-full overflow-hidden bg-[#f4f7fc] text-slate-800 antialiased selection:bg-blue-600 selection:text-white">

    <div class="flex h-screen overflow-hidden">
        
        <!-- Left Sidebar Component -->
        @include('partials.sidebar')

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            
            <!-- Top Navbar Component -->
            @include('partials.navbar')

            @include('partials.flash')

            <!-- Main Container -->
            <main class="flex-1 overflow-y-auto min-h-0 p-4 md:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">

                <!-- 1. Header Banner -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                            <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                            <span class="text-slate-300">/</span>
                            <span class="text-slate-900 font-semibold">TPS Advance Tier</span>
                        </nav>
                        <div class="flex items-center gap-3">
                            <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">
                                TPS Advance (KP 1 &amp; Advance)
                            </h1>
                            <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 font-bold text-xs">Foundation Tier</span>
                        </div>
                        <p class="text-xs text-slate-500 max-w-2xl">
                            Praktisi Lean manufaktur tingkat dasar dan menengah yang sedang mengasah kemampuan 5S, Standar Kerja, dan eliminasi pemborosan (Muda/Mura/Muri).
                        </p>
                    </div>
                </div>

                <!-- 2. KPI Metrics Bar for TPS Advance -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Total KP 1 & Advance</p>
                        <p class="text-2xl font-black text-amber-600 mt-1">{{ $totalAdvance }} <span class="text-xs font-normal text-slate-500">Personel</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Readiness Index</p>
                        <p class="text-2xl font-black text-blue-600 mt-1">{{ $readinessScore }}</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Modul 5S Tuntas</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $completed5SCourses }}</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Mentorship Aktif</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ $mentorshipPairs }} <span class="text-xs font-normal text-slate-500">Pasang</span></p>
                    </div>
                </div>

                <!-- 3. Search & Filter Bar -->
                <form method="GET" action="{{ route('tps.advance') }}" class="bg-white p-4 rounded-2xl border border-slate-200/90 shadow-xs space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                        <div class="relative lg:col-span-5">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari praktisi TPS Advance..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-amber-500/20">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                            </svg>
                        </div>

                        <select name="plant_id" onchange="this.form.submit()" class="lg:col-span-3 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs cursor-pointer font-medium">
                            <option value="">Semua Plant</option>
                            @foreach($plants as $plant)
                                <option value="{{ $plant->id }}" {{ request('plant_id') == $plant->id ? 'selected' : '' }}>{{ $plant->name }}</option>
                            @endforeach
                        </select>

                        <select name="department_id" onchange="this.form.submit()" class="lg:col-span-3 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs cursor-pointer font-medium">
                            <option value="">Semua Dept</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="lg:col-span-1 px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl hover:bg-slate-900 transition">
                            Filter
                        </button>
                    </div>

                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-semibold text-slate-400 mr-1">Status:</span>
                            <a href="{{ route('tps.advance', request()->except(['status', 'page'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ !request('status') ? 'bg-amber-50 text-amber-700 font-bold border border-amber-200/70' : 'text-slate-500 hover:bg-slate-100' }}">Semua</a>
                            <a href="{{ route('tps.advance', array_merge(request()->except('page'), ['status' => 'active'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'active' ? 'bg-emerald-50 text-emerald-700 font-bold border border-emerald-200/70' : 'text-slate-500 hover:bg-slate-100' }}">Aktif</a>
                            <a href="{{ route('tps.advance', array_merge(request()->except('page'), ['status' => 'akan_retired'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'akan_retired' ? 'bg-amber-100 text-amber-800 font-bold border border-amber-300' : 'text-slate-500 hover:bg-slate-100' }}">Akan Retired</a>
                            <a href="{{ route('tps.advance', array_merge(request()->except('page'), ['status' => 'pensiun'])) }}"
                               class="px-3 py-1 rounded-lg transition {{ request('status') === 'pensiun' ? 'bg-rose-50 text-rose-700 font-bold border border-rose-200/80' : 'text-slate-500 hover:bg-slate-100' }}">Pensiun / Nonaktif</a>
                        </div>
                        @if (request()->hasAny(['search', 'plant_id', 'department_id', 'status']))
                            <a href="{{ route('tps.advance') }}" class="text-[11px] font-bold text-rose-600 hover:underline">Reset Filter</a>
                        @endif
                    </div>
                </form>

                <!-- 4. TPS Advance Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    @forelse($employees as $emp)
                        @php
                            $isAkanRetired = $emp->isRetiredByAge();
                            $isPensiun = $emp->status !== 'active' || ($emp->retirement_year && (int) $emp->retirement_year <= now()->year);
                        @endphp
                        <div class="rounded-2xl border p-5 shadow-xs hover:shadow-md transition space-y-4 flex flex-col justify-between {{ $isAkanRetired ? 'bg-amber-50/30 border-amber-200' : 'bg-white border-slate-200/90' }}">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-1.5 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">
                                        {{ $emp->current_tps_level }}
                                    </span>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @if ($isPensiun)
                                            <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">Pensiun / Nonaktif</span>
                                        @else
                                            <span class="text-[10px] text-emerald-600 font-bold flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                            </span>
                                            @if ($isAkanRetired)
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-800 text-[10px] font-bold">Akan Retired</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-3">
                                    @include('partials.avatar', [
                                        'photo' => $emp->photo,
                                        'name' => $emp->name,
                                        'size' => 'w-11 h-11 text-sm',
                                        'rounded' => 'rounded-xl',
                                        'bgClass' => 'bg-amber-500',
                                    ])
                                    <div class="truncate">
                                        <h3 class="text-xs font-bold text-slate-900 truncate">{{ $emp->name }}</h3>
                                        <p class="text-[10px] text-slate-400 font-mono">NIK {{ $emp->username }}</p>
                                    </div>
                                </div>

                                <div class="text-[11px] text-slate-500 space-y-1 pt-1 border-t border-slate-100">
                                    <p><strong>Plant:</strong> {{ $emp->plant->name ?? '-' }}</p>
                                    <p><strong>Dept:</strong> {{ $emp->department->name ?? '-' }}</p>
                                    <p><strong>Posisi:</strong> {{ $emp->position }}</p>
                                </div>
                            </div>

                            <a href="{{ route('employees.show', $emp->id) }}" class="w-full text-center py-2 rounded-xl bg-slate-50 hover:bg-amber-50 hover:text-amber-700 text-slate-700 text-xs font-bold transition">
                                Lihat Profil Lengkap
                            </a>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            Belum ada praktisi TPS Advance pada kriteria ini.
                        </div>
                    @endforelse
                </div>

                <div>{{ $employees->links() }}</div>

            </main>

            <!-- Footer Component -->
            @include('partials.footer')

        </div>

    </div>

</body>
</html>

