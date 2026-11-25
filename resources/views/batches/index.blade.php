@extends('layouts.app')

@section('title', 'Batch OMDD — TPS Portal')

@section('content')
    @php
        $statusStyles = [
            'draft' => 'bg-slate-100 text-slate-600 border-slate-200',
            'scheduled' => 'bg-blue-50 text-blue-700 border-blue-200',
            'ongoing' => 'bg-amber-50 text-amber-700 border-amber-200',
            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        ];
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-semibold">Batch OMDD</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">Batch OMDD</h1>
                <p class="text-xs text-slate-500">Struktur teratas program: Batch &rarr; Workshop &rarr; Materi &rarr; Nilai.</p>
            </div>

            @if (auth()->user()?->isOmdd())
                <a href="{{ route('batches.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition self-start">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Buat Batch
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('batches.index') }}" class="bg-white p-4 rounded-2xl border border-slate-200/90 shadow-xs space-y-3">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, tahun, lokasi, atau level KP (contoh: KP1, Advance, KP3, KP4)..."
                       class="flex-1 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20">

                <select name="sort" onchange="this.form.submit()" aria-label="Urutkan batch"
                        class="px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-700 cursor-pointer">
                    <option value="latest" {{ ($sort ?? 'latest') === 'latest' ? 'selected' : '' }}>Urutkan: Terbaru</option>
                    <option value="level" {{ ($sort ?? 'latest') === 'level' ? 'selected' : '' }}>Urutan KP1 &rarr; Advance &rarr; KP3 &rarr; KP4</option>
                </select>

                <button type="submit" class="px-4 py-2 bg-[#1d63ed] text-white text-xs font-bold rounded-xl hover:bg-blue-700 transition cursor-pointer">Cari</button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-bold text-slate-400 mr-1">Jalur KP:</span>
                <a href="{{ route('batches.index', array_filter(['search' => request('search'), 'sort' => request('sort')])) }}"
                   class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ empty($levelFlow) ? 'bg-[#1d63ed] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Semua
                </a>
                @foreach ($levelProgressions as $step)
                    <a href="{{ route('batches.index', array_filter(['search' => request('search'), 'sort' => request('sort'), 'level_flow' => $step['value']])) }}"
                       class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ ($levelFlow ?? '') === $step['value'] ? 'bg-[#1d63ed] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $step['label'] }}
                    </a>
                @endforeach
            </div>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse ($batches as $batch)
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs hover:shadow-md hover:-translate-y-0.5 transition flex flex-col justify-between gap-4">
                    <a href="{{ route('batches.show', $batch) }}" class="block">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $statusStyles[$batch->status] ?? '' }}">{{ ucfirst($batch->status) }}</span>
                                @if ($batch->levelRangeLabel())
                                    <span class="px-2.5 py-0.5 rounded-full border border-blue-200 bg-blue-50 text-blue-700 text-[10px] font-bold">
                                        {{ $batch->levelRangeLabel() }}
                                    </span>
                                @endif
                            </div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider shrink-0">{{ $batch->year }}</span>
                        </div>
                        <h3 class="mt-3 text-base font-extrabold text-slate-900">{{ $batch->name }}</h3>
                        <p class="mt-1 text-[11px] text-slate-500 line-clamp-2">{{ $batch->description ?: 'Tidak ada deskripsi.' }}</p>
                        <p class="mt-2 text-[11px] text-slate-500">
                            {{ $batch->location ?: 'Lokasi belum ditentukan' }} &bull; Kuota {{ $batch->quota ?? '∞' }}
                        </p>
                        <p class="mt-1 text-[11px] text-slate-500">
                            {{ $batch->start_date?->format('d M Y') ?? '?' }} - {{ $batch->end_date?->format('d M Y') ?? '?' }}
                        </p>
                        <div class="mt-4 grid grid-cols-2 gap-2 text-center text-[10px]">
                            <div class="rounded-xl bg-blue-50 py-2">
                                <p class="font-black text-blue-600 text-sm">{{ $batch->workshops_count }}</p>
                                <p class="text-blue-400">Workshop</p>
                            </div>
                            <div class="rounded-xl bg-emerald-50 py-2">
                                <p class="font-black text-emerald-600 text-sm">{{ $batch->participants_count }}</p>
                                <p class="text-emerald-500">Peserta</p>
                            </div>
                        </div>
                    </a>

                    @if (auth()->user()?->isOmdd())
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <a href="{{ route('batches.show', $batch) }}" class="text-[11px] font-bold text-blue-600 hover:underline">
                                Buka Batch &rarr;
                            </a>
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('batches.edit', $batch) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold transition">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('batches.destroy', $batch) }}"
                                      onsubmit="return confirm('Hapus batch {{ addslashes($batch->label) }} beserta seluruh workshop di dalamnya?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-[11px] font-bold transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="col-span-full py-12 text-center text-slate-400 text-xs">Belum ada batch. Buat batch pertama untuk memulai.</div>
            @endforelse
        </div>

        <div>{{ $batches->links() }}</div>
    </div>
@endsection
