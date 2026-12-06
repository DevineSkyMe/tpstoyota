<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Rencana Aktivitas Kaizen — TPS Portal</title>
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

            <!-- Main Container -->
            <main class="flex-1 overflow-y-auto min-h-0 p-4 md:p-6 lg:p-8 space-y-6 max-w-4xl w-full mx-auto">

                @include('partials.flash')

                <!-- Breadcrumb & Title -->
                <div class="space-y-1">
                    <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                        <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                        <span class="text-slate-300">/</span>
                        <a href="{{ route('activity') }}" class="text-slate-500 hover:text-slate-700">Activity Log</a>
                        <span class="text-slate-300">/</span>
                        <span class="text-slate-900 font-semibold">Pendaftaran Kaizen</span>
                    </nav>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                        Registrasi Aktivitas & Proyek Kaizen
                    </h1>
                    <p class="text-xs text-slate-500">
                        Daftarkan tema perbaikan, PIC Key Person, dan target linimasa penyelesaian proyek Genba.
                    </p>
                </div>

                <!-- Validation Errors Alert -->
                @if($errors->any())
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                        <p class="font-bold flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            Periksa kembali formulir:
                        </p>
                        <ul class="list-disc list-inside space-y-0.5 text-rose-700 pl-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Form Card -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm">
                    <form action="{{ route('activity.store') }}" method="POST" class="space-y-6">
                        @csrf

                        <!-- Field 1: Title -->
                        <div class="space-y-1 text-xs">
                            <label class="font-bold text-slate-700">Judul Inisiatif / Tema Kaizen <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Optimasi Cycle Time Robot Welding Station 4" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-xs font-medium">
                        </div>

                        <!-- Field 2: Description -->
                        <div class="space-y-1 text-xs">
                            <label class="font-bold text-slate-700">Deskripsi Masalah & Target Indikator</label>
                            <textarea name="description" rows="3" placeholder="Jelaskan kondisi saat ini (current situation), akar masalah 5-Why, dan target yang ingin dicapai..." class="w-full p-3.5 bg-slate-50 border border-slate-200/90 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 text-xs leading-relaxed">{{ old('description') }}</textarea>
                        </div>

                        <!-- Field 3: Employee (PIC) & Category -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div class="space-y-1">
                                <label class="font-bold text-slate-700">Penanggung Jawab / Key Person (PIC) <span class="text-rose-500">*</span></label>
                                @if (isset($lockedEmployee) && $lockedEmployee)
                                    <input type="hidden" name="employee_id" value="{{ $lockedEmployee->id }}">
                                    <div class="w-full px-3 py-2 bg-slate-100 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-700">
                                        {{ $lockedEmployee->name }} ({{ $lockedEmployee->username }} &bull; {{ $lockedEmployee->current_tps_level }})
                                    </div>
                                    <p class="text-[10px] text-slate-400">Activity otomatis tercatat atas nama Anda.</p>
                                @else
                                    <select name="employee_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer">
                                        <option value="">Pilih Key Person</option>
                                        @foreach($employees as $emp)
                                            <option value="{{ $emp->id }}" {{ (old('employee_id') == $emp->id || request('employee_id') == $emp->id) ? 'selected' : '' }}>
                                                {{ $emp->name }} ({{ $emp->username }} &bull; {{ $emp->current_tps_level }})
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>

                            <div class="space-y-1">
                                <label class="font-bold text-slate-700">Kategori Kaizen <span class="text-rose-500">*</span></label>
                                <select name="category" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer">
                                    <option value="Kaizen Jishuken" {{ old('category') == 'Kaizen Jishuken' ? 'selected' : '' }}>Kaizen Jishuken</option>
                                    <option value="Poka-Yoke Quality" {{ old('category') == 'Poka-Yoke Quality' ? 'selected' : '' }}>Poka-Yoke Quality</option>
                                    <option value="Productivity & Cycle Time" {{ old('category') == 'Productivity & Cycle Time' ? 'selected' : '' }}>Productivity & Cycle Time</option>
                                    <option value="Safety & Ergonomics" {{ old('category') == 'Safety & Ergonomics' ? 'selected' : '' }}>Safety & Ergonomics</option>
                                    <option value="Standardized Work" {{ old('category') == 'Standardized Work' ? 'selected' : '' }}>Standardized Work</option>
                                </select>
                            </div>
                        </div>

                        <!-- Field 4: Timeline Planned Start & End -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div class="space-y-1">
                                <label class="font-bold text-slate-700">Target Tanggal Mulai <span class="text-rose-500">*</span></label>
                                <input type="date" name="planned_start" value="{{ old('planned_start', date('Y-m-d')) }}" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200/90 rounded-xl">
                            </div>

                            <div class="space-y-1">
                                <label class="font-bold text-slate-700">Target Tanggal Selesai <span class="text-rose-500">*</span></label>
                                <input type="date" name="planned_end" value="{{ old('planned_end', date('Y-m-d', strtotime('+3 months'))) }}" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200/90 rounded-xl">
                            </div>
                        </div>

                        <!-- Field 5: Progress Pct & Status -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                            <div class="space-y-1">
                                <label class="font-bold text-slate-700">Status Aktivitas <span class="text-rose-500">*</span></label>
                                <select name="status" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer">
                                    <option value="not_started" {{ old('status') == 'not_started' ? 'selected' : '' }}>Not Started</option>
                                    <option value="in_progress" {{ old('status', 'in_progress') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                    <option value="delay" {{ old('status') == 'delay' ? 'selected' : '' }}>Delayed</option>
                                    <option value="completed" {{ old('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label class="font-bold text-slate-700">Progress Kemajuan (%) <span class="text-rose-500">*</span></label>
                                <input type="number" min="0" max="100" name="progress_pct" value="{{ old('progress_pct', 25) }}" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200/90 rounded-xl">
                            </div>

                            <div class="space-y-1">
                                <label class="font-bold text-slate-700">Batch Cadence</label>
                                <input type="text" name="batch" value="{{ old('batch', 'Batch 2 - FY26') }}" placeholder="Contoh: Batch 2" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200/90 rounded-xl">
                            </div>
                        </div>

                        <!-- Field 6: Target Kaizen Saving (Optional) -->
                        <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/40 p-4 space-y-3 text-xs">
                            <div>
                                <p class="font-extrabold text-emerald-900">Target Kaizen Saving (Opsional)</p>
                                <p class="text-[11px] text-emerald-700/80">Isi estimasi awal penghematan biaya; realisasi final dapat diajukan dan diverifikasi saat proyek selesai.</p>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-1">
                                    <label class="font-bold text-slate-700">Kategori Dampak (QCDSM)</label>
                                    <select name="saving_category" class="w-full px-3 py-2 bg-white border border-slate-200/90 rounded-xl cursor-pointer">
                                        @foreach (\App\Models\KaizenSaving::CATEGORIES as $key => $label)
                                            <option value="{{ $key }}" {{ old('saving_category', 'manpower') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="space-y-1">
                                    <label class="font-bold text-slate-700">Target Estimasi Saving / Tahun (Rp)</label>
                                    <input type="number" name="target_annual_saving" min="0" step="1000" value="{{ old('target_annual_saving') }}" placeholder="Contoh: 24000000" class="w-full px-3.5 py-2 bg-white border border-slate-200/90 rounded-xl">
                                </div>
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                            <a href="{{ route('activity') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                                Batal
                            </a>
                            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition active:scale-[0.98]">
                                Simpan Rencana Aktivitas
                            </button>
                        </div>
                    </form>
                </div>

            </main>

            <!-- Footer Component -->
            @include('partials.footer')

        </div>

    </div>

</body>
</html>

