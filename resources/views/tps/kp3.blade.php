<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TPS Key Person 3 (KP 3) — TPS Portal</title>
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
                            <span class="text-slate-900 font-semibold">TPS KP 3 Roster</span>
                        </nav>
                        <div class="flex items-center gap-3">
                            <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">
                                TPS Key Person 3 (KP 3)
                            </h1>
                            <span class="px-3 py-1 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs">Standard Tier</span>
                        </div>
                        <p class="text-xs text-slate-500 max-w-2xl">
                            Praktisi Kaizen mandiri, pemimpin A3 Problem Solving lini produksi, dan kader utama promosi ke KP 4.
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('candidates.index') }}?target_level=KP+4" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-md shadow-indigo-500/20 transition">
                            Lihat Kandidat Naik ke KP 4 &rarr;
                        </a>
                    </div>
                </div>

                <!-- 2. KPI Metrics Bar for KP 3 -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Total KP 3 Aktif</p>
                        <p class="text-2xl font-black text-indigo-600 mt-1">{{ $totalKp3 }} <span class="text-xs font-normal text-slate-500">Personel</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Pipeline Naik ke KP 4</p>
                        <p class="text-2xl font-black text-blue-600 mt-1">{{ $pipelineToKp4 }} <span class="text-xs font-normal text-slate-500">Kandidat</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Genba Kaizen Berjalan</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ $activeGenbaKaizen }} <span class="text-xs font-normal text-slate-500">Proyek</span></p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Sertifikasi Lulus</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $certificationPassRate }}</p>
                    </div>
                </div>

                <!-- 3. Search & Filter Bar -->
                <form method="GET" action="{{ route('tps.kp3') }}" class="flex flex-col sm:flex-row items-center gap-3 bg-white p-3 rounded-2xl border border-slate-200/90 shadow-xs">
                    <div class="relative flex-1 w-full">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari personel KP 3..." class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                    </div>

                    <select name="plant_id" onchange="this.form.submit()" class="w-full sm:w-auto px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs cursor-pointer font-medium">
                        <option value="">Semua Plant</option>
                        @foreach($plants as $plant)
                            <option value="{{ $plant->id }}" {{ request('plant_id') == $plant->id ? 'selected' : '' }}>{{ $plant->name }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl hover:bg-slate-900 transition">
                        Filter
                    </button>
                </form>

                <!-- 4. KP 3 Cards Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    @forelse($employees as $emp)
                        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs hover:shadow-md transition space-y-4 flex flex-col justify-between">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-[10px] font-bold">
                                        TPS KP 3
                                    </span>
                                    <span class="text-[10px] text-emerald-600 font-bold flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Standard Verified
                                    </span>
                                </div>

                                <div class="flex items-center gap-3">
                                    @include('partials.avatar', [
                                        'photo' => $emp->photo,
                                        'name' => $emp->name,
                                        'size' => 'w-11 h-11 text-sm',
                                        'rounded' => 'rounded-xl',
                                        'bgClass' => 'bg-indigo-600',
                                    ])
                                    <div class="truncate">
                                        <h3 class="text-xs font-bold text-slate-900 truncate">{{ $emp->name }}</h3>
                                        <p class="text-[10px] text-slate-400 font-mono">NIK {{ $emp->username }}</p>
                                    </div>
                                </div>

                                <div class="text-[11px] text-slate-500 space-y-1 pt-1 border-t border-slate-100">
                                    <p><strong>Plant:</strong> {{ $emp->plant->name ?? '-' }}</p>
                                    <p><strong>Dept:</strong> {{ $emp->department->name ?? '-' }}</p>
                                    @if (auth()->user()?->canAccessActivity())
                                        <p><strong>Proyek:</strong> {{ $emp->activityPlans->count() }} Aktivitas</p>
                                    @endif
                                </div>
                            </div>

                            <a href="{{ route('employees.show', $emp->id) }}" class="w-full text-center py-2 rounded-xl bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 text-slate-700 text-xs font-bold transition">
                                Lihat Profil Lengkap
                            </a>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-slate-400 text-xs">
                            Belum ada pegawai dengan level TPS KP 3 pada filter ini.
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

