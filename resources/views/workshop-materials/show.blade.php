@extends('layouts.app')

@section('title', $material->title . ' — TPS Portal')

@section('content')
    <div class="space-y-5" x-data>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                    <span class="text-slate-300">/</span>
                    @if ($workshop->batch)
                        <a href="{{ route('batches.show', $workshop->batch) }}" class="text-slate-500 hover:text-slate-700">{{ $workshop->batch->label }}</a>
                        <span class="text-slate-300">/</span>
                    @endif
                    <a href="{{ route('workshops.show', $workshop) }}" class="text-slate-500 hover:text-slate-700">{{ $workshop->title }}</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-semibold">{{ $material->title }}</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $material->title }}</h1>
                <p class="text-xs text-slate-500">
                    @if ($material->week_no) Minggu ke-{{ $material->week_no }} &bull; @endif
                    {{ $material->description ?: 'Materi workshop' }}
                </p>
            </div>

            <div class="flex items-center gap-2 self-start">
                @if ($canGrade && $ungradedCount > 0)
                    <a href="#form-nilai" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                        Beri Nilai
                    </a>
                @endif
                @if (auth()->user()?->isOmdd())
                    <a href="{{ route('workshop-materials.edit', [$workshop, $material]) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition">Edit Materi</a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Peserta dinilai</p>
                <p class="mt-1 text-xl font-black text-slate-900">{{ $material->grades->count() }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Rata-rata nilai</p>
                <p class="mt-1 text-xl font-black text-violet-600">{{ $material->grades->count() ? number_format((float) $material->grades->avg('score'), 1, ',', '.') : '-' }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Belum dinilai</p>
                <p class="mt-1 text-xl font-black text-amber-600">{{ $ungradedCount }}</p>
            </div>
        </div>

        {{-- Inline grade form: searchable participant dropdown --}}
        @if ($canGrade)
            <section id="form-nilai" class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-sm space-y-5 scroll-mt-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Form Nilai Peserta</h2>
                        <p class="text-[11px] text-slate-500">Cari peserta, lalu isi nilai 0,1 - 3,0 dengan kelipatan 0,1. Satu peserta hanya memiliki satu nilai per materi.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-600 text-[10px] font-bold">OMDD</span>
                </div>

                @if ($participantOptions)
                    <form method="POST" action="{{ route('material-grades.store', [$workshop, $material]) }}" class="space-y-5">
                        @csrf
                        @include('material-grades._form')
                    </form>
                @else
                    <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/50 px-4 py-4 text-xs text-emerald-700">
                        Semua peserta sudah memiliki nilai pada materi ini. Gunakan tombol Edit pada daftar nilai untuk mengubahnya.
                    </div>
                @endif
            </section>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Daftar Nilai</h2>
                <p class="text-[11px] text-slate-500">Satu nilai untuk setiap peserta pada materi ini.</p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($material->grades as $grade)
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @include('partials.avatar', [
                                'photo' => $grade->employee?->photo,
                                'name' => $grade->employee?->name ?? '?',
                                'size' => 'w-9 h-9 text-[11px]',
                                'rounded' => 'rounded-xl',
                                'bgClass' => 'bg-slate-900',
                            ])
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $grade->employee?->name ?? 'Karyawan dihapus' }}</p>
                                <p class="text-[11px] text-slate-500 font-mono">{{ $grade->employee?->username ?? '-' }}</p>
                                @if ($grade->notes)
                                    <p class="mt-0.5 text-[11px] text-slate-500 italic line-clamp-1">"{{ $grade->notes }}"</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right">
                                <p class="text-lg font-black {{ $grade->score >= 2.3 ? 'text-emerald-600' : ($grade->score >= 1.5 ? 'text-blue-600' : 'text-rose-600') }}">{{ number_format((float) $grade->score, 1, ',', '.') }}</p>
                                <p class="text-[10px] text-slate-400">{{ $grade->grader?->username ?? 'OMDD' }}</p>
                            </div>
                            @if ($canGrade)
                                <a href="{{ route('material-grades.edit', [$workshop, $material, $grade]) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white text-[11px] font-bold transition">Edit</a>
                            @endif
                            @if ($canGrade)
                                <form method="POST" action="{{ route('material-grades.destroy', [$workshop, $material, $grade]) }}" onsubmit="return confirm('Hapus nilai ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-500 hover:bg-rose-50 text-[11px] font-bold transition">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-xs text-slate-400">Belum ada nilai untuk materi ini.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
