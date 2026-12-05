@extends('layouts.app')

@section('title', $batch->label . ' — TPS Portal')

@section('content')
    @php
        $user = auth()->user();
        // Roster batch hanya dikelola OMDD; Admin bersifat read-only.
        $canManageRoster = $user->isOmdd();
        $canAddWorkshop = $user->isOmdd();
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
                    @if ($batch->levelRangeLabel())
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 font-bold">
                            Jalur: {{ $batch->levelRangeLabel() }}
                        </span>
                        <span>&bull;</span>
                    @endif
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
                    <form method="POST" action="{{ route('batches.destroy', $batch) }}"
                          onsubmit="return confirm('Hapus batch {{ addslashes($batch->label) }} beserta seluruh workshop di dalamnya? Tindakan ini tidak dapat dibatalkan.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3.5 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            Hapus
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Batch roster: added once, available in every workshop --}}
        @php
            $participantCount = $batch->participants->count();
            $quota = $batch->quota;
            $quotaPct = $quota ? min(100, (int) round(($participantCount / $quota) * 100)) : null;
            $isQuotaFull = $quota !== null && $participantCount >= $quota;
            $tpsLevels = $batch->participants
                ->map(fn ($participant) => $participant->normalizedTpsLevel() ?? $participant->current_tps_level)
                ->filter()
                ->unique()
                ->sortBy(fn ($level) => \App\Models\Batch::tpsLevelOrder($level))
                ->values();
            $tpsBadgeStyles = [
                'KP4' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'KP3' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'Advance' => 'bg-amber-50 text-amber-700 border-amber-200',
                'KP1' => 'bg-slate-100 text-slate-700 border-slate-200',
            ];
            $passedCount = $batch->participants->filter(fn ($p) => ($p->pivot->decision ?? null) === 'pass')->count();
            $failedCount = $batch->participants->filter(fn ($p) => ($p->pivot->decision ?? null) === 'fail')->count();
            $pendingDecisionCount = $participantCount - $passedCount - $failedCount;
            $participantScores = $participantScores ?? collect();
        @endphp

        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm">
            {{-- Header --}}
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4 rounded-t-2xl">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 shrink-0 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-extrabold text-slate-900">Peserta Batch</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $isQuotaFull ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                                {{ $participantCount }} {{ $quota ? '/ ' . $quota . ' Kuota' : 'Peserta' }}
                            </span>
                            @if ($batch->levelRangeLabel())
                                <span class="px-2.5 py-0.5 rounded-full border border-indigo-200 bg-indigo-50 text-indigo-700 text-[11px] font-bold">
                                    {{ $batch->levelRangeLabel() }}
                                </span>
                            @endif
                            @unless ($canManageRoster)
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-semibold">Mode Lihat</span>
                            @endunless
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-500">
                            Satu-satunya tempat menambah/menghapus peserta &bull; otomatis terdaftar di semua workshop.
                            @if ($participantCount > 0)
                                &bull; <span class="font-bold text-emerald-600">{{ $passedCount }} Lulus</span>
                                &bull; <span class="font-bold text-rose-600">{{ $failedCount }} Tidak Lulus</span>
                                &bull; <span class="font-semibold text-slate-500">{{ $pendingDecisionCount }} Menunggu</span>
                            @endif
                        </p>
                    </div>
                </div>

                @if ($quota)
                    <div class="lg:text-right shrink-0 space-y-1">
                        <div class="flex items-center lg:justify-end gap-2 text-[11px]">
                            <span class="text-slate-500">Kapasitas terisi</span>
                            <span class="font-extrabold {{ $isQuotaFull ? 'text-amber-600' : 'text-slate-800' }}">{{ $quotaPct }}%</span>
                        </div>
                        <div class="w-full lg:w-44 h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $isQuotaFull ? 'bg-amber-500' : 'bg-[#1d63ed]' }}" style="width: {{ $quotaPct }}%"></div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Add participant form (OMDD only) --}}
            @if ($canManageRoster)
                <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 space-y-2.5">
                    @if ($batch->hasLevelScope())
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-blue-100 bg-blue-50/70 px-3 py-2 text-[11px] text-blue-800">
                            <span>
                                Kontrol Level Aktif: hanya menampilkan &amp; menerima karyawan dari level
                                <strong>{{ $batch->from_tps_level }}</strong> menuju <strong>{{ $batch->target_tps_level }}</strong>.
                            </span>
                            <span class="font-bold">{{ $eligibleEmployees->count() }} kandidat tersedia</span>
                        </div>
                    @endif

                    @if ($eligibleEmployees->isNotEmpty())
                        <form method="POST" action="{{ route('batches.participants.store', $batch) }}" class="space-y-2">
                            @csrf
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                                <div class="flex-1 min-w-0">
                                    @include('partials.searchable-select', [
                                        'name' => 'employee_id',
                                        'id' => 'batch-participant',
                                        'options' => $eligibleEmployeeOptions,
                                        'selected' => old('employee_id'),
                                        'placeholder' => $batch->hasLevelScope()
                                            ? 'Cari karyawan level '.$batch->from_tps_level.' (nama, NIK, jabatan)...'
                                            : 'Cari nama, NIK, level KP, atau posisi karyawan...',
                                    ])
                                </div>
                                <button type="submit"
                                        class="inline-flex items-center justify-center gap-1.5 shrink-0 px-4 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition cursor-pointer">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                        <circle cx="9" cy="7" r="4"/>
                                        <line x1="19" y1="8" x2="19" y2="14"/>
                                        <line x1="22" y1="11" x2="16" y2="11"/>
                                    </svg>
                                    <span>Tambah ke Batch</span>
                                </button>
                            </div>
                            @error('employee_id')
                                <p class="text-[11px] font-semibold text-rose-500">{{ $message }}</p>
                            @enderror
                            @if ($isQuotaFull)
                                <p class="text-[11px] font-medium text-amber-600">
                                    Kuota batch sudah terpenuhi ({{ $participantCount }}/{{ $quota }} peserta). Penambahan tetap dapat dilakukan jika dibutuhkan.
                                </p>
                            @endif
                        </form>
                    @else
                        <p class="text-xs text-slate-500 font-medium">
                            {{ $batch->hasLevelScope() ? 'Tidak ada karyawan aktif level '.$batch->from_tps_level.' yang tersisa untuk ditambahkan ke batch ini.' : 'Semua karyawan aktif sudah terdaftar di batch ini.' }}
                        </p>
                    @endif
                </div>
            @endif

            {{-- Search & TPS level filter toolbar --}}
            @if ($batch->participants->isNotEmpty())
                <div class="px-5 py-3 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="relative flex-1 max-w-md">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               id="batch-participant-search"
                               placeholder="Filter peserta di batch (nama, NIK, jabatan, departemen)..."
                               aria-label="Filter peserta di batch"
                               class="w-full pl-9 pr-8 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-300">
                        <button type="button"
                                id="batch-participant-clear"
                                aria-label="Bersihkan pencarian"
                                class="hidden absolute right-2 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M18 6 6 18M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between lg:justify-end gap-2">
                        @if ($tpsLevels->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter level TPS">
                                <button type="button" data-tps-filter=""
                                        class="tps-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#1d63ed] text-white transition cursor-pointer">
                                    Semua
                                </button>
                                @foreach ($tpsLevels as $level)
                                    <button type="button" data-tps-filter="{{ strtolower($level) }}"
                                            class="tps-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                                        {{ $level }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter keputusan kelulusan">
                            <button type="button" data-decision-filter=""
                                    class="decision-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#1d63ed] text-white transition cursor-pointer">
                                Semua Status
                            </button>
                            <button type="button" data-decision-filter="pass"
                                    class="decision-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                                Lulus
                            </button>
                            <button type="button" data-decision-filter="fail"
                                    class="decision-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                                Tidak Lulus
                            </button>
                            <button type="button" data-decision-filter="pending"
                                    class="decision-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                                Menunggu
                            </button>
                        </div>
                        <span id="batch-participant-counter" class="text-[11px] font-semibold text-slate-400 whitespace-nowrap">
                            Menampilkan {{ $participantCount }} dari {{ $participantCount }} peserta
                        </span>
                    </div>
                </div>
            @endif

            {{-- Participant cards grid --}}
            @if ($batch->participants->isNotEmpty())
                <div id="batch-participant-grid" class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                    @foreach ($batch->participants as $employee)
                        @php
                            $departmentName = $employee->department?->name;
                            $plantName = $employee->plant?->name;
                            $unitLabel = collect([$departmentName, $plantName])->filter()->implode(' • ');
                            $tpsLevel = $employee->normalizedTpsLevel() ?? $employee->current_tps_level;
                            $decision = $employee->pivot->decision ?? null;
                            $decisionKey = $decision ?: 'pending';
                            $scoreRow = $participantScores->get($employee->id);
                            $avgBatchScore = $scoreRow ? (float) $scoreRow['avg_score'] : null;
                            $mergedMaterials = $scoreRow ? $scoreRow['materials'] : collect();
                            $rawGradeCount = $scoreRow ? (int) $scoreRow['raw_grade_count'] : 0;
                            $searchBlob = mb_strtolower(trim(implode(' ', array_filter([
                                $employee->name,
                                $employee->username,
                                $employee->position,
                                $departmentName,
                                $plantName,
                                $tpsLevel,
                                $decision === 'pass' ? 'lulus' : ($decision === 'fail' ? 'tidak lulus' : 'menunggu'),
                            ]))));
                        @endphp
                        <article data-participant-card
                                 data-search-text="{{ $searchBlob }}"
                                 data-tps-level="{{ strtolower((string) $tpsLevel) }}"
                                 data-decision="{{ $decisionKey }}"
                                 class="group flex flex-col justify-between gap-3 rounded-xl border border-slate-200/90 bg-white p-4 transition hover:border-blue-200 hover:shadow-md">
                            <div class="flex items-start gap-3 min-w-0">
                                @include('partials.avatar', [
                                    'photo' => $employee->photo,
                                    'name' => $employee->name,
                                    'size' => 'w-11 h-11 text-xs',
                                    'rounded' => 'rounded-xl',
                                    'bgClass' => 'bg-slate-900',
                                ])

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <a href="{{ route('employees.show', $employee) }}"
                                           class="text-sm font-extrabold text-slate-900 hover:text-blue-600 truncate transition">
                                            {{ $employee->name }}
                                        </a>
                                        @if ($tpsLevel)
                                            <span class="shrink-0 px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $tpsBadgeStyles[$tpsLevel] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                                {{ $tpsLevel }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-0.5 text-[11px] font-mono font-semibold text-slate-500">
                                        NIK {{ $employee->username ?? '-' }}
                                    </p>

                                    <div class="mt-2.5 space-y-1 text-[11px] text-slate-600">
                                        <p class="flex items-center gap-1.5 min-w-0">
                                            <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                                            </svg>
                                            <span class="truncate">{{ $employee->position ?? 'Jabatan belum diisi' }}</span>
                                        </p>
                                        <p class="flex items-center gap-1.5 min-w-0 text-slate-500">
                                            <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>
                                            </svg>
                                            <span class="truncate">{{ $unitLabel !== '' ? $unitLabel : 'Departemen / Plant belum diisi' }}</span>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {{-- Graduation decision status & average batch score --}}
                            <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-2.5 space-y-2">
                                <div class="flex items-center justify-between gap-2 text-[11px]">
                                    <span class="text-slate-500 font-medium">
                                        Rata-rata Nilai:
                                        <strong class="text-slate-800">{{ $avgBatchScore !== null ? number_format($avgBatchScore, 1, ',', '.').' / 3,0' : 'Belum ada' }}</strong>
                                        @if ($mergedMaterials->isNotEmpty())
                                            <span class="text-[10px] text-slate-400">
                                                ({{ $mergedMaterials->count() }} materi{{ $rawGradeCount > $mergedMaterials->count() ? ' • gabungan '.$rawGradeCount.' nilai' : '' }})
                                            </span>
                                        @endif
                                    </span>
                                    @if ($decision === 'pass')
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold">
                                            LULUS
                                        </span>
                                    @elseif ($decision === 'fail')
                                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 border border-rose-200 text-[10px] font-extrabold">
                                            TIDAK LULUS
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200 text-[10px] font-bold">
                                            Belum Diputuskan
                                        </span>
                                    @endif
                                </div>

                                @if ($mergedMaterials->isNotEmpty())
                                    <div class="flex flex-wrap gap-1 pt-1">
                                        @foreach ($mergedMaterials as $matScore)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-semibold bg-white {{ $matScore['occurrences'] > 1 ? 'border-blue-200 text-blue-700' : 'border-slate-200 text-slate-600' }}"
                                                  title="{{ $matScore['title'] }} — Rata-rata {{ number_format($matScore['avg_score'], 1, ',', '.') }}{{ $matScore['occurrences'] > 1 ? ' (digabung dari '.$matScore['occurrences'].' workshop)' : '' }}">
                                                <span class="max-w-[110px] truncate">{{ $matScore['title'] }}</span>
                                                <strong class="text-slate-900">{{ number_format($matScore['avg_score'], 1, ',', '.') }}</strong>
                                                @if ($matScore['occurrences'] > 1)
                                                    <span class="text-[9px] text-blue-600 font-bold">&times;{{ $matScore['occurrences'] }}</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($canManageRoster && ($employee->pivot->id ?? null))
                                    <div class="flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('batches.participants.decide', [$batch, $employee->pivot->id]) }}" class="flex-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="pass">
                                            <button type="submit"
                                                    class="w-full px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer {{ $decision === 'pass' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                                Lulus
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('batches.participants.decide', [$batch, $employee->pivot->id]) }}" class="flex-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="fail">
                                            <button type="submit"
                                                    class="w-full px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer {{ $decision === 'fail' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white border border-rose-200 text-rose-700 hover:bg-rose-50' }}">
                                                Tidak Lulus
                                            </button>
                                        </form>
                                        @if ($decision !== null)
                                            <form method="POST" action="{{ route('batches.participants.decide', [$batch, $employee->pivot->id]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="decision" value="pending">
                                                <button type="submit" title="Reset keputusan"
                                                        class="px-2 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-500 text-[11px] font-semibold transition cursor-pointer">
                                                    Reset
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                <a href="{{ route('employees.show', $employee) }}"
                                   class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-600 hover:text-blue-700 transition">
                                    <span>Lihat Profil</span>
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                                    </svg>
                                </a>

                                @if ($canManageRoster)
                                    <form method="POST" action="{{ route('batches.participants.destroy', [$batch, $employee->pivot->id ?? 0]) }}"
                                          onsubmit="return confirm('Keluarkan peserta ini dari batch dan semua workshop?')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-rose-200 text-rose-500 hover:bg-rose-50 text-[11px] font-bold transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                                            </svg>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div id="batch-participant-empty-filter" class="hidden px-5 py-10 text-center space-y-2">
                    <p class="text-xs font-bold text-slate-600">Tidak ada peserta yang cocok dengan filter.</p>
                    <button type="button" id="batch-participant-reset"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition cursor-pointer">
                        Reset Filter
                    </button>
                </div>
            @else
                <div class="px-5 py-12 text-center space-y-2">
                    <div class="mx-auto w-11 h-11 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <p class="text-xs font-bold text-slate-700">Belum ada peserta di batch ini</p>
                    <p class="text-[11px] text-slate-400 max-w-sm mx-auto">
                        {{ $canManageRoster ? 'Tambahkan peserta menggunakan kolom pencarian di atas agar otomatis terdaftar di seluruh workshop.' : 'OMDD belum menambahkan peserta ke dalam batch ini.' }}
                    </p>
                </div>
            @endif
        </section>

        {{-- Workshops: the main content of a batch --}}
        @php
            $workshopCount = $batch->workshops->count();
            $totalMaterials = $batch->workshops->sum('materials_count');
            $workshopStatuses = $batch->workshops
                ->pluck('status')
                ->filter()
                ->unique()
                ->values();
            $statusLabels = [
                'draft' => 'Draft',
                'scheduled' => 'Scheduled',
                'ongoing' => 'Ongoing',
                'completed' => 'Completed',
            ];
        @endphp

        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            {{-- Header --}}
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 shrink-0 rounded-xl bg-violet-50 border border-violet-100 text-violet-600 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                            <path d="M8 7h8"/><path d="M8 11h6"/>
                        </svg>
                    </span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm font-extrabold text-slate-900">Workshop dalam Batch</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-violet-50 text-violet-700 border-violet-200">
                                {{ $workshopCount }} Workshop
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-slate-50 text-slate-600 border-slate-200">
                                {{ $totalMaterials }} Total Materi
                            </span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-500">
                            {{ $canAddWorkshop ? 'Kelola jadwal workshop, materi pembelajaran, dan penilaian peserta.' : 'Daftar workshop dan materi pembelajaran yang tersedia pada batch ini.' }}
                        </p>
                    </div>
                </div>

                @if ($canAddWorkshop)
                    <a href="{{ route('workshops.create', ['batch_id' => $batch->id]) }}"
                       class="inline-flex items-center justify-center gap-1.5 shrink-0 px-4 py-2 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>
                        <span>Tambah Workshop</span>
                    </a>
                @endif
            </div>

            {{-- Search & Status filter toolbar --}}
            @if ($batch->workshops->isNotEmpty())
                <div class="px-5 py-3 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="relative flex-1 max-w-md">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input type="search"
                               id="batch-workshop-search"
                               placeholder="Cari judul workshop dalam batch..."
                               aria-label="Cari judul workshop dalam batch"
                               class="w-full pl-9 pr-8 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs text-slate-700 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-300">
                        <button type="button"
                                id="batch-workshop-clear"
                                aria-label="Bersihkan pencarian workshop"
                                class="hidden absolute right-2 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M18 6 6 18M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between lg:justify-end gap-2">
                        @if ($workshopStatuses->count() > 1)
                            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter status workshop">
                                <button type="button" data-workshop-status=""
                                        class="ws-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#1d63ed] text-white transition cursor-pointer">
                                    Semua
                                </button>
                                @foreach ($workshopStatuses as $wsStatus)
                                    <button type="button" data-workshop-status="{{ strtolower($wsStatus) }}"
                                            class="ws-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                                        {{ $statusLabels[$wsStatus] ?? ucfirst($wsStatus) }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <span id="batch-workshop-counter" class="text-[11px] font-semibold text-slate-400 whitespace-nowrap">
                            Menampilkan {{ $workshopCount }} dari {{ $workshopCount }} workshop
                        </span>
                    </div>
                </div>
            @endif

            {{-- Workshop cards grid --}}
            @if ($batch->workshops->isNotEmpty())
                <div id="batch-workshop-grid" class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($batch->workshops as $workshop)
                        @php
                            $wsSearchBlob = mb_strtolower(trim($workshop->title.' '.$workshop->status));
                            $durationDays = ($workshop->start_date && $workshop->end_date)
                                ? $workshop->start_date->diffInDays($workshop->end_date) + 1
                                : null;
                        @endphp
                        <article data-workshop-card
                                 data-search-text="{{ $wsSearchBlob }}"
                                 data-workshop-status="{{ strtolower((string) $workshop->status) }}"
                                 class="group flex flex-col justify-between gap-3.5 rounded-xl border border-slate-200/90 bg-white p-4 transition hover:border-blue-200 hover:shadow-md">
                            <div class="space-y-3">
                                {{-- Top badges --}}
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-black uppercase tracking-wide">
                                        Workshop {{ $loop->iteration }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $statusStyles[$workshop->status] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                        {{ ucfirst($workshop->status) }}
                                    </span>
                                </div>

                                {{-- Title & Schedule --}}
                                <div>
                                    <a href="{{ route('workshops.show', $workshop) }}"
                                       class="block text-sm font-extrabold text-slate-900 group-hover:text-blue-600 line-clamp-2 transition">
                                        {{ $workshop->title }}
                                    </a>
                                    <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-slate-500">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
                                        </svg>
                                        <span>{{ $workshop->start_date?->format('d M Y') ?? '?' }} – {{ $workshop->end_date?->format('d M Y') ?? '?' }}</span>
                                        @if ($durationDays)
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="font-semibold text-slate-600">{{ $durationDays }} hari</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Mini stats: Materi & Peserta --}}
                                <div class="grid grid-cols-2 gap-2 pt-1">
                                    <div class="rounded-lg bg-violet-50/70 border border-violet-100 px-3 py-2 flex items-center gap-2">
                                        <svg class="w-4 h-4 text-violet-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                                        </svg>
                                        <div class="min-w-0">
                                            <p class="text-xs font-extrabold text-violet-700 leading-tight">{{ $workshop->materials_count }}</p>
                                            <p class="text-[10px] font-medium text-violet-600/80">Materi</p>
                                        </div>
                                    </div>
                                    <div class="rounded-lg bg-blue-50/70 border border-blue-100 px-3 py-2 flex items-center gap-2">
                                        <svg class="w-4 h-4 text-blue-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                                        </svg>
                                        <div class="min-w-0">
                                            <p class="text-xs font-extrabold text-blue-700 leading-tight">{{ $workshop->participants_count }}</p>
                                            <p class="text-[10px] font-medium text-blue-600/80">Peserta</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Card Footer CTA --}}
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <a href="{{ route('workshops.show', $workshop) }}"
                                   class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 text-blue-600 hover:bg-[#1d63ed] hover:text-white text-[11px] font-bold transition">
                                    <span>{{ $canAddWorkshop ? 'Kelola Materi & Nilai' : 'Buka Workshop' }}</span>
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div id="batch-workshop-empty-filter" class="hidden px-5 py-10 text-center space-y-2">
                    <p class="text-xs font-bold text-slate-600">Tidak ada workshop yang cocok dengan pencarian atau filter.</p>
                    <button type="button" id="batch-workshop-reset"
                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition cursor-pointer">
                        Reset Filter
                    </button>
                </div>
            @else
                <div class="px-5 py-12 text-center space-y-2.5">
                    <div class="mx-auto w-11 h-11 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>
                        </svg>
                    </div>
                    <p class="text-xs font-bold text-slate-700">Belum ada workshop dalam batch ini</p>
                    <p class="text-[11px] text-slate-400 max-w-sm mx-auto">
                        {{ $canAddWorkshop ? 'Tambahkan workshop pertama untuk mulai menyusun materi dan penilaian peserta.' : 'OMDD belum menambahkan workshop ke dalam batch ini.' }}
                    </p>
                    @if ($canAddWorkshop)
                        <div class="pt-1">
                            <a href="{{ route('workshops.create', ['batch_id' => $batch->id]) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>
                                <span>Tambah Workshop</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const searchInput = document.getElementById('batch-participant-search');
        const clearBtn = document.getElementById('batch-participant-clear');
        const resetBtn = document.getElementById('batch-participant-reset');
        const grid = document.getElementById('batch-participant-grid');
        const emptyState = document.getElementById('batch-participant-empty-filter');
        const counter = document.getElementById('batch-participant-counter');
        const filterBtns = Array.from(document.querySelectorAll('.tps-filter-btn'));
        const decisionBtns = Array.from(document.querySelectorAll('.decision-filter-btn'));

        if (!grid) {
            return;
        }

        const cards = Array.from(grid.querySelectorAll('[data-participant-card]'));
        let activeLevel = '';
        let activeDecision = '';

        const applyFilter = () => {
            const query = (searchInput?.value || '').trim().toLocaleLowerCase('id');
            let visible = 0;

            cards.forEach((card) => {
                const text = card.dataset.searchText || '';
                const level = card.dataset.tpsLevel || '';
                const decision = card.dataset.decision || '';
                const matchesQuery = query === '' || text.includes(query);
                const matchesLevel = activeLevel === '' || level === activeLevel;
                const matchesDecision = activeDecision === '' || decision === activeDecision;
                const show = matchesQuery && matchesLevel && matchesDecision;

                card.classList.toggle('hidden', !show);
                if (show) {
                    visible++;
                }
            });

            if (clearBtn) {
                clearBtn.classList.toggle('hidden', query === '');
            }

            if (counter) {
                counter.textContent = `Menampilkan ${visible} dari ${cards.length} peserta`;
            }

            grid.classList.toggle('hidden', visible === 0);
            if (emptyState) {
                emptyState.classList.toggle('hidden', visible > 0);
            }
        };

        const setActiveButton = (targetBtn) => {
            filterBtns.forEach((btn) => {
                const isActive = btn === targetBtn;
                btn.classList.toggle('bg-[#1d63ed]', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('bg-slate-100', !isActive);
                btn.classList.toggle('text-slate-600', !isActive);
                btn.classList.toggle('hover:bg-slate-200', !isActive);
            });
        };

        searchInput?.addEventListener('input', applyFilter);

        clearBtn?.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            applyFilter();
        });

        filterBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeLevel = btn.dataset.tpsFilter || '';
                setActiveButton(btn);
                applyFilter();
            });
        });

        const setActiveDecisionButton = (targetBtn) => {
            decisionBtns.forEach((btn) => {
                const isActive = btn === targetBtn;
                btn.classList.toggle('bg-[#1d63ed]', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('bg-slate-100', !isActive);
                btn.classList.toggle('text-slate-600', !isActive);
                btn.classList.toggle('hover:bg-slate-200', !isActive);
            });
        };

        decisionBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeDecision = btn.dataset.decisionFilter || '';
                setActiveDecisionButton(btn);
                applyFilter();
            });
        });

        resetBtn?.addEventListener('click', () => {
            activeLevel = '';
            activeDecision = '';
            if (searchInput) {
                searchInput.value = '';
            }
            if (filterBtns[0]) {
                setActiveButton(filterBtns[0]);
            }
            if (decisionBtns[0]) {
                setActiveDecisionButton(decisionBtns[0]);
            }
            applyFilter();
        });
    })();

    (function () {
        const wsSearch = document.getElementById('batch-workshop-search');
        const wsClear = document.getElementById('batch-workshop-clear');
        const wsReset = document.getElementById('batch-workshop-reset');
        const wsGrid = document.getElementById('batch-workshop-grid');
        const wsEmpty = document.getElementById('batch-workshop-empty-filter');
        const wsCounter = document.getElementById('batch-workshop-counter');
        const wsFilterBtns = Array.from(document.querySelectorAll('.ws-filter-btn'));

        if (!wsGrid) {
            return;
        }

        const wsCards = Array.from(wsGrid.querySelectorAll('[data-workshop-card]'));
        let activeStatus = '';

        const applyWsFilter = () => {
            const query = (wsSearch?.value || '').trim().toLocaleLowerCase('id');
            let visible = 0;

            wsCards.forEach((card) => {
                const text = card.dataset.searchText || '';
                const status = card.dataset.workshopStatus || '';
                const matchesQuery = query === '' || text.includes(query);
                const matchesStatus = activeStatus === '' || status === activeStatus;
                const show = matchesQuery && matchesStatus;

                card.classList.toggle('hidden', !show);
                if (show) {
                    visible++;
                }
            });

            if (wsClear) {
                wsClear.classList.toggle('hidden', query === '');
            }

            if (wsCounter) {
                wsCounter.textContent = `Menampilkan ${visible} dari ${wsCards.length} workshop`;
            }

            wsGrid.classList.toggle('hidden', visible === 0);
            if (wsEmpty) {
                wsEmpty.classList.toggle('hidden', visible > 0);
            }
        };

        const setWsActiveButton = (targetBtn) => {
            wsFilterBtns.forEach((btn) => {
                const isActive = btn === targetBtn;
                btn.classList.toggle('bg-[#1d63ed]', isActive);
                btn.classList.toggle('text-white', isActive);
                btn.classList.toggle('bg-slate-100', !isActive);
                btn.classList.toggle('text-slate-600', !isActive);
                btn.classList.toggle('hover:bg-slate-200', !isActive);
            });
        };

        wsSearch?.addEventListener('input', applyWsFilter);

        wsClear?.addEventListener('click', () => {
            if (wsSearch) {
                wsSearch.value = '';
                wsSearch.focus();
            }
            applyWsFilter();
        });

        wsFilterBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeStatus = btn.dataset.workshopStatus || '';
                setWsActiveButton(btn);
                applyWsFilter();
            });
        });

        wsReset?.addEventListener('click', () => {
            activeStatus = '';
            if (wsSearch) {
                wsSearch.value = '';
            }
            if (wsFilterBtns[0]) {
                setWsActiveButton(wsFilterBtns[0]);
            }
            applyWsFilter();
        });
    })();
</script>
@endpush
