<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Aktivitas: {{ $activity->title }} — TPS Portal</title>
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
            <main class="flex-1 overflow-y-auto min-h-0 p-4 md:p-6 lg:p-8 space-y-6 max-w-5xl w-full mx-auto">

                <!-- Breadcrumb & Title -->
                <div class="space-y-1">
                    <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                        <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                        <span class="text-slate-300">/</span>
                        <a href="{{ route('activity') }}" class="text-slate-500 hover:text-slate-700">Activity Log</a>
                        <span class="text-slate-300">/</span>
                        <span class="text-slate-900 font-semibold">Edit Aktivitas</span>
                    </nav>
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                        Edit Rencana Proyek Kaizen
                    </h1>
                    <p class="text-xs text-slate-500">
                        Perbarui rincian target, PIC pelaksana, dan status progres milestonenya.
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
                    <form action="{{ route('activity.update', $activity->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                        @csrf
                        @method('PUT')

                        @include('activity.partials.pillar-cards-form', [
                            'mode' => 'edit',
                            'selectorId' => 'edit-pillar-cards',
                            'activity' => $activity,
                        ])

                        <!-- Field 6: Kaizen Cost Saving (Collapsible Toggle, same fields as Admin/Detail) -->
                        @include('activity.partials.saving-form-fields', [
                            'prefix' => 'edit-ks',
                            'saving' => $activity->kaizenSaving,
                            'activityCategory' => $activity->category,
                        ])

                        <!-- Buttons -->
                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                            <a href="{{ route('activity.show', $activity->id) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                                Batal
                            </a>
                            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition active:scale-[0.98]">
                                Simpan Perubahan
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

