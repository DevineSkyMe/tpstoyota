@extends('layouts.app')

@section('title', $batch->label . ' — TPS Portal')

@section('content')
    @php
        $user = auth()->user();
        // Roster batch hanya dikelola OMDD; Admin bersifat read-only.
        $canManageRoster = $user->isOmdd();
        $canAddWorkshop = $user->isAdmin() || $user->isOmdd();
        $statusStyles = [
            'draft' => 'bg-slate-100 text-slate-600 border-slate-200',
            'scheduled' => 'bg-blue-50 text-blue-700 border-blue-200',
            'ongoing' => 'bg-amber-50 text-amber-700 border-amber-200',
            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        ];
    @endphp

    <div class="space-y-5" x-data>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('batches.index') }}" class="text-slate-500 hover:text-slate-700">Batch OMDD</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-semibold">{{ $batch->name }}</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $batch->label }}</h1>
                <p class="text-xs text-slate-500">{{ $batch->description ?: 'Tidak ada deskripsi.' }}</p>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-1 text-[11px] text-slate-500">
                    <span>Lokasi: <span class="font-semibold text-slate-700">{{ $batch->location ?? 'Belum ditentukan' }}</span></span>
                    <span>&bull;</span>
                    <span>Kuota: <span class="font-semibold text-slate-700">{{ $batch->quota ?? 'Tidak dibatasi' }}</span></span>
                    <span>&bull;</span>
                    <span>Periode: <span class="font-semibold text-slate-700">{{ $batch->start_date?->format('d M Y') ?? '?' }} - {{ $batch->end_date?->format('d M Y') ?? '?' }}</span></span>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start">
                <span class="px-2.5 py-1 rounded-full border text-[10px] font-bold {{ $statusStyles[$batch->status] ?? '' }}">{{ ucfirst($batch->status) }}</span>
                @if ($user->isOmdd())
                    <a href="{{ route('batches.edit', $batch) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition">Edit</a>
                @endif
            </div>
        </div>

        {{-- Batch roster: added once, available in every workshop --}}
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Peserta Batch</h2>
                    <p class="text-[11px] text-slate-500">
                        {{ $batch->participants->count() }} peserta &bull; satu-satunya tempat menambah/menghapus peserta &bull; otomatis terdaftar di semua workshop.
                    </p>
                </div>

                @if ($canManageRoster && $eligibleEmployees->isNotEmpty())
                    <form method="POST" action="{{ route('batches.participants.store', $batch) }}" class="w-full sm:w-72">
                        @csrf
                        @include('partials.searchable-select', [
                            'name' => 'employee_id',
                            'id' => 'batch-participant',
                            'options' => $eligibleEmployeeOptions,
                            'selected' => old('employee_id'),
                            'placeholder' => 'Cari nama atau NIK karyawan...',
                        ])
                        @error('employee_id')
                            <p class="mt-1 text-[11px] font-semibold text-rose-500">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="mt-2 w-full px-3 py-2 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold transition">
                            Tambah ke Batch
                        </button>
                    </form>
                @endif
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($batch->participants as $employee)
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @include('partials.avatar', [
                                'photo' => $employee->photo,
                                'name' => $employee->name,
                                'size' => 'w-9 h-9 text-[11px]',
                                'rounded' => 'rounded-xl',
                                'bgClass' => 'bg-slate-900',
                            ])
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $employee->name }}</p>
                                <p class="text-[11px] text-slate-500 font-mono">{{ $employee->username ?? '-' }} &bull; {{ $employee->position ?? '-' }}</p>
                            </div>
                        </div>

                        @if ($canManageRoster)
                            <form method="POST" action="{{ route('batches.participants.destroy', [$batch, $employee->pivot->id ?? 0]) }}"
                                  onsubmit="return confirm('Keluarkan peserta ini dari batch dan semua workshop?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-500 hover:bg-rose-50 text-[11px] font-bold transition">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-slate-400">Belum ada peserta. Tambahkan peserta agar bisa dinilai di workshop.</div>
                @endforelse
            </div>
        </section>

        {{-- Workshops: the main content of a batch --}}
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Workshop dalam Batch</h2>
                    <p class="text-[11px] text-slate-500">{{ $batch->workshops->count() }} workshop &bull; OMDD dapat menambah workshop baru.</p>
                </div>
                @if ($canAddWorkshop)
                    <a href="{{ route('workshops.create', ['batch_id' => $batch->id]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-[11px] font-bold shadow-sm transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah Workshop
                    </a>
                @endif
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($batch->workshops as $workshop)
                    <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-black uppercase tracking-wide">Workshop {{ $loop->iteration }}</span>
                                <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $statusStyles[$workshop->status] ?? '' }}">{{ ucfirst($workshop->status) }}</span>
                            </div>
                            <a href="{{ route('workshops.show', $workshop) }}" class="mt-1.5 block text-sm font-bold text-slate-900 hover:text-blue-600 truncate">{{ $workshop->title }}</a>
                            <p class="mt-1 text-[11px] text-slate-500">
                                {{ $workshop->start_date?->format('d M Y') }} – {{ $workshop->end_date?->format('d M Y') }}
                            </p>
                            <p class="mt-1 text-[11px] text-violet-600 font-semibold">{{ $workshop->materials_count }} materi &bull; {{ $workshop->participants_count }} peserta</p>
                        </div>
                        <a href="{{ route('workshops.show', $workshop) }}" class="shrink-0 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white text-[11px] font-bold transition">Buka</a>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-xs text-slate-400">Belum ada workshop dalam batch ini.</div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
