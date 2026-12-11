@extends('layouts.app')

@section('title', 'Pusat Laporan — TPS Portal')

@section('content')
    @php $user = auth()->user(); @endphp

    <div class="space-y-5">

        {{-- Page header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-semibold">Laporan</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">Pusat Laporan</h1>
                <p class="text-xs text-slate-500">
                    Generate laporan activity otomatis dan laporan hasil batch, lalu kirim ke inbox Admin atau email tujuan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 self-start">
                <a href="{{ route('tps-mapping.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#d9480f] hover:bg-[#b83b0a] text-white text-xs font-bold shadow-md shadow-orange-600/20 transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
                    </svg>
                    Mapping TPS (.pptx)
                </a>
                <a href="{{ route('reports.activity') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                    </svg>
                    Laporan Activity
                </a>
            </div>
        </div>

        {{-- KPI Stats --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Total Activity</p>
                <p class="text-xl font-black text-slate-900 mt-1">{{ $activityStats['total'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">In Progress</p>
                <p class="text-xl font-black text-blue-600 mt-1">{{ $activityStats['in_progress'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Completed</p>
                <p class="text-xl font-black text-emerald-600 mt-1">{{ $activityStats['completed'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Laporan Terkirim</p>
                <p class="text-xl font-black text-purple-600 mt-1">{{ $reportsSent }}</p>
            </div>
        </div>

        {{-- Batch reports section --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Laporan Hasil Batch</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Rekap nilai peserta, keputusan kelulusan, dan distribusi laporan per batch.
                    </p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-violet-50 text-violet-700 border-violet-200">
                    {{ $batches->count() }} Batch
                </span>
            </div>

            @forelse ($batches as $batch)
                @php
                    $batchStatusStyles = [
                        'draft'     => 'bg-slate-100 text-slate-600 border-slate-200',
                        'scheduled' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'ongoing'   => 'bg-amber-50 text-amber-700 border-amber-200',
                        'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    ];
                    $batchHasWorkshops = $batch->workshops->isNotEmpty();
                @endphp

                <div class="border-b border-slate-100 last:border-b-0">
                    {{-- Batch header row --}}
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/60">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-8 h-8 shrink-0 rounded-xl bg-violet-100 text-violet-600 flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="text-xs font-extrabold text-slate-900">{{ $batch->label }}</p>
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $batchStatusStyles[$batch->status] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($batch->status) }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $batch->workshops_count }} workshop
                                    &bull; {{ $batch->participants_count }} peserta
                                    @if ($batch->start_date)
                                        &bull; {{ $batch->start_date->format('d M Y') }}
                                        @if ($batch->end_date) – {{ $batch->end_date->format('d M Y') }} @endif
                                    @endif
                                </p>
                            </div>
                        </div>

                        {{-- Link ke laporan batch --}}
                        <a href="{{ route('reports.batch', $batch) }}"
                           class="inline-flex items-center gap-1.5 shrink-0 px-4 py-2 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
                            </svg>
                            Lihat Laporan
                        </a>
                    </div>
                </div>
            @empty
                <div class="px-5 py-14 text-center space-y-2">
                    <div class="mx-auto w-11 h-11 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                        </svg>
                    </div>
                    <p class="text-xs font-bold text-slate-700">Belum ada batch untuk dilaporkan.</p>
                    <p class="text-[11px] text-slate-400 max-w-xs mx-auto">Buat batch dan tambahkan workshop agar laporan dapat diakses di sini.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
