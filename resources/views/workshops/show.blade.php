@extends('layouts.app')

@section('title', $workshop->title . ' — TPS Portal')

@section('content')
    @php
        $user = auth()->user();
        $statusStyles = [
            'draft' => 'bg-slate-100 text-slate-600 border-slate-200',
            'scheduled' => 'bg-blue-50 text-blue-700 border-blue-200',
            'ongoing' => 'bg-amber-50 text-amber-700 border-amber-200',
            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        ];

        $gradedCount = $participantGrades->count();
        $materialCount = $workshop->materials->count();
        $participantAvg = $gradedCount > 0
            ? round((float) $participantGrades->avg('score'), 1)
            : null;

        $showBulkForm = $canGrade && $selectedParticipant && $workshop->materials->isNotEmpty();
        $showStatsChart = $canEvaluate && $selectedParticipant?->employee;
    @endphp

    <div class="space-y-5">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                    <span class="text-slate-300">/</span>
                    <a href="{{ $workshop->batch ? route('batches.show', $workshop->batch) : route('batches.index') }}" class="text-slate-500 hover:text-slate-700">{{ $workshop->batch?->label ?? 'Batch OMDD' }}</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-semibold">Workshop</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $workshop->title }}</h1>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $statusStyles[$workshop->status] ?? '' }}">{{ ucfirst($workshop->status) }}</span>
                    <span class="text-[11px] text-slate-500">{{ $workshop->start_date?->format('d M Y') }} – {{ $workshop->end_date?->format('d M Y') }}</span>
                    <span class="text-[11px] text-slate-400">&bull; {{ $workshop->batch?->location ?? 'Lokasi belum ditentukan' }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start">
                @if ($canEditWorkshop)
                    <a href="{{ route('workshops.edit', $workshop) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition">Edit</a>
                    <form method="POST" action="{{ route('workshops.destroy', $workshop) }}" onsubmit="return confirm('Hapus workshop ini beserta data pesertanya?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3.5 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold shadow-sm transition">Hapus</button>
                    </form>
                @endif

                @if ($user->isKaryawan() && $myParticipant)
                    <span class="px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-bold">
                        Terdaftar sebagai peserta
                    </span>
                @endif
            </div>
        </div>

        {{-- Main 2-Column Workspace: Unified Single Grading Form (Left) + Workshop-Only Statistics Chart (Right) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            {{-- LEFT COLUMN: Unified Material List & Single Inline Grading Form --}}
            <section class="{{ $showStatsChart ? 'lg:col-span-8' : 'lg:col-span-12' }} bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                {{-- Card Header: Title + Add Material + Participant Switcher --}}
                <div class="px-5 py-4 border-b border-slate-100 space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Materi &amp; Form Penilaian Peserta</h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                {{ $materialCount }} materi &bull; {{ $workshop->participants->count() }} peserta dalam workshop ini
                            </p>
                        </div>

                        @if ($canManageMaterials)
                            <a href="{{ route('workshop-materials.create', $workshop) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold shadow-xs transition">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                                Materi Manual
                            </a>
                        @endif
                    </div>

                    {{-- Dropdown Khusus Pilih Tangen untuk Workshop Ini --}}
                    @if ($canManageMaterials)
                        <form method="POST" action="{{ route('workshop-materials.apply-package', $workshop) }}"
                              class="flex flex-col sm:flex-row sm:items-center gap-2 p-2.5 rounded-xl bg-violet-50/60 border border-violet-200/70">
                            @csrf
                            <label for="workshop-tangen-select" class="text-[11px] font-bold text-violet-800 shrink-0 px-1">
                                Tambah Tangen:
                            </label>
                            <select id="workshop-tangen-select"
                                    name="package"
                                    required
                                    class="flex-1 min-w-0 px-3 py-2 bg-white border border-violet-200 rounded-lg text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-violet-500/20 focus:border-violet-400 cursor-pointer">
                                <option value="">-- Pilih Tangen atau Paket Kurikulum --</option>
                                <optgroup label="Paket Kurikulum Otomatis">
                                    <option value="6_tangen">Paket 6/12 Tangen (6 Materi Dasar: Tangen 1–5 &amp; 8)</option>
                                    <option value="12_tangen">Paket 12 Tangen Lengkap (Seluruh Tangen 1–12)</option>
                                </optgroup>
                                @foreach ($tangenOptions as $groupLabel => $items)
                                    <optgroup label="{{ $groupLabel }} (Satuan)">
                                        @foreach ($items as $item)
                                            <option value="tangen_{{ $item['tangen'] }}" {{ $item['exists'] ? 'disabled' : '' }}>
                                                {{ $item['title'] }}{{ $item['exists'] ? ' ✓ (Sudah ada)' : '' }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-1.5 shrink-0 px-4 py-2 rounded-lg bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold shadow-xs transition">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                                Tambahkan
                            </button>
                        </form>
                    @endif

                    @if ($participantOptions)
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                            <span class="text-[11px] font-bold text-slate-500 shrink-0">Peserta aktif:</span>
                            <div class="flex-1 min-w-0">
                                @include('partials.searchable-select', [
                                    'name' => 'participant_id',
                                    'id' => 'recap-participant',
                                    'options' => $participantOptions,
                                    'selected' => $selectedParticipant?->id,
                                    'placeholder' => 'Cari nama atau NIK peserta...',
                                    'redirectUrl' => route('workshops.show', $workshop).'?participant_id=__ID__',
                                ])
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Selected Participant Summary Bar --}}
                @if ($selectedParticipant)
                    <div class="px-5 py-3 bg-slate-50/80 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @include('partials.avatar', [
                                'photo' => $selectedParticipant->employee?->photo,
                                'name' => $selectedParticipant->employee?->name ?? '?',
                                'size' => 'w-8 h-8 text-[10px]',
                                'rounded' => 'rounded-xl',
                                'bgClass' => 'bg-slate-900',
                            ])
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="text-xs font-extrabold text-slate-900 truncate">{{ $selectedParticipant->employee?->name ?? 'Karyawan dihapus' }}</p>
                                    @if ($selectedParticipant->employee?->current_tps_level)
                                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/70 text-[10px] font-bold">
                                            {{ $selectedParticipant->employee->current_tps_level }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-400 font-mono">{{ $selectedParticipant->employee?->username ?? '-' }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right">
                                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Dinilai</p>
                                <p id="live-graded-count" class="text-xs font-bold text-slate-700">{{ $gradedCount }}/{{ $materialCount }} materi</p>
                            </div>
                            <div class="h-7 w-px bg-slate-200"></div>
                            <div class="text-right">
                                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Rata-rata</p>
                                <p class="text-sm font-black">
                                    <span id="live-participant-avg" class="{{ $participantAvg === null ? 'text-slate-400' : ($participantAvg >= 2.3 ? 'text-emerald-600' : ($participantAvg >= 1.5 ? 'text-blue-600' : 'text-rose-600')) }}">
                                        {{ $participantAvg !== null ? number_format($participantAvg, 1, ',', '.') : '-' }}
                                    </span>
                                    <span class="text-[10px] font-semibold text-slate-400">/ 3,0</span>
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Validation Errors Summary (if any) --}}
                @if ($errors->any())
                    <div class="mx-5 mt-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                        <p class="font-bold">Periksa kembali nilai yang diinput:</p>
                        <ul class="list-disc list-inside text-[11px]">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Single Unified Form for All Materials --}}
                @if ($showBulkForm)
                    <form method="POST" action="{{ route('material-grades.bulk-save', $workshop) }}" id="workshop-bulk-grade-form">
                        @csrf
                        <input type="hidden" name="participant_id" value="{{ $selectedParticipant->id }}">
                @endif

                @if ($workshop->materials->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach ($workshop->materials as $material)
                            @php
                                $grade = $selectedParticipant ? $participantGrades->get($material->id) : null;
                                $scoreValue = old(
                                    "grades.{$material->id}.score",
                                    $grade ? number_format((float) $grade->score, 1, '.', '') : ''
                                );
                                $notesValue = old(
                                    "grades.{$material->id}.notes",
                                    $grade?->notes ?? ''
                                );
                            @endphp
                            <div class="px-5 py-4 hover:bg-slate-50/50 transition space-y-3">
                                {{-- Row Top: Material Info + Management Links --}}
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="flex items-start gap-3 min-w-0">
                                        <span class="w-8 h-8 shrink-0 rounded-xl bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center text-[10px] font-black mt-0.5">
                                            {{ $material->shortBadge() }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-extrabold text-slate-900 leading-snug">{{ $material->title }}</p>
                                            <p class="text-[11px] text-slate-400 mt-0.5">
                                                {{ $material->week_no ? 'Minggu ke-'.$material->week_no : 'Materi workshop' }}
                                                &bull; {{ $material->grades_count }} dinilai
                                                @if ($material->grades_count)
                                                    (rata-rata kelas <span class="font-semibold text-slate-600">{{ number_format((float) $material->grades_avg_score, 1, ',', '.') }}</span>)
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    @if ($canEvaluate || $canManageMaterials)
                                        <div class="flex items-center gap-2 shrink-0 pt-0.5">
                                            @if ($canEvaluate)
                                                <a href="{{ route('workshop-materials.show', [$workshop, $material]) }}"
                                                   class="text-[10px] font-bold text-blue-600 hover:underline">
                                                    Semua Nilai
                                                </a>
                                            @endif
                                            @if ($canManageMaterials)
                                                <span class="text-slate-200">&bull;</span>
                                                <a href="{{ route('workshop-materials.edit', [$workshop, $material]) }}"
                                                   class="text-[10px] font-bold text-slate-500 hover:text-slate-800 hover:underline">
                                                    Edit
                                                </a>
                                                <span class="text-slate-200">&bull;</span>
                                                <button type="submit"
                                                        form="delete-material-{{ $material->id }}"
                                                        class="text-[10px] font-bold text-rose-500 hover:text-rose-700 hover:underline">
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                {{-- Row Bottom: Inline Score + Notes Inputs (OMDD) or Read-Only View --}}
                                @if ($showBulkForm)
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 pl-0 sm:pl-11">
                                        <div class="sm:col-span-4 space-y-1">
                                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                Nilai (0,1–3,0)
                                            </label>
                                            <input type="number"
                                                   name="grades[{{ $material->id }}][score]"
                                                   data-live-score="{{ $material->id }}"
                                                   min="0.1"
                                                   max="3"
                                                   step="0.1"
                                                   inputmode="decimal"
                                                   value="{{ $scoreValue }}"
                                                   placeholder="0.1 – 3.0"
                                                   aria-label="Nilai {{ $material->title }}"
                                                   class="w-full px-3 py-2 bg-slate-50 border rounded-xl text-xs font-extrabold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-400 {{ $errors->has("grades.{$material->id}.score") ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200' }}">
                                            @error("grades.{$material->id}.score")
                                                <p class="text-[10px] font-semibold text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="sm:col-span-8 space-y-1">
                                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                                Catatan Evaluator
                                            </label>
                                            <input type="text"
                                                   name="grades[{{ $material->id }}][notes]"
                                                   maxlength="1000"
                                                   value="{{ $notesValue }}"
                                                   placeholder="Catatan untuk materi ini (opsional)..."
                                                   aria-label="Catatan {{ $material->title }}"
                                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-400">
                                            @error("grades.{$material->id}.notes")
                                                <p class="text-[10px] font-semibold text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                @elseif ($selectedParticipant)
                                    <div class="flex flex-wrap items-center gap-3 pl-0 sm:pl-11">
                                        @if ($grade)
                                            <span class="inline-flex items-center justify-center min-w-[2.5rem] px-2.5 h-7 rounded-lg text-xs font-black {{ $grade->score >= 2.3 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : ($grade->score >= 1.5 ? 'bg-blue-50 text-blue-700 border border-blue-200/70' : 'bg-rose-50 text-rose-700 border border-rose-200/70') }}">
                                                {{ number_format((float) $grade->score, 1, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">
                                                Belum dinilai
                                            </span>
                                        @endif
                                        <span class="text-[11px] text-slate-500 italic">{{ $grade?->notes ?: 'Tidak ada catatan' }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="px-5 py-10 text-center space-y-1.5">
                        <p class="text-xs font-semibold text-slate-600">Belum ada materi di workshop ini.</p>
                        <p class="text-[11px] text-slate-400">Pilih Tangen satuan atau paket kurikulum melalui dropdown <strong>Tambah Tangen</strong> di atas.</p>
                    </div>
                @endif

                @if ($showBulkForm)
                        {{-- Single Form Footer --}}
                        <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-[11px] text-slate-500">
                                Skala <span class="font-bold text-slate-700">0,1–3,0</span> (kelipatan 0,1). Kosongkan nilai untuk melewati / menghapus nilai materi.
                            </p>
                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 shrink-0 px-5 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/20 transition">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 13l4 4L19 7"/></svg>
                                Simpan Semua Nilai
                            </button>
                        </div>
                    </form>
                @endif
            </section>

            {{-- RIGHT COLUMN: Previous Per-Batch Chart (Filtered to This Batch Only) --}}
            @if ($showStatsChart)
                <div class="lg:col-span-4 space-y-3 [&_.grid]:!grid-cols-1">
                    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
                    @include('partials.batch-radar-charts', [
                        'batchRadarCharts' => $batchRadarCharts,
                        'employee' => $selectedParticipant->employee,
                        'sectionTitle' => 'Grafik Rata-rata Tangen (Gabungan Workshop)',
                        'badgeLabel' => 'Skala 0,1–3,0',
                    ])
                </div>
            @endif
        </div>

        {{-- Detached Delete Material Forms (avoids nested <form> tags) --}}
        @if ($canManageMaterials)
            @foreach ($workshop->materials as $material)
                <form id="delete-material-{{ $material->id }}"
                      method="POST"
                      action="{{ route('workshop-materials.destroy', [$workshop, $material]) }}"
                      onsubmit="return confirm('Hapus materi {{ addslashes($material->title) }} beserta semua nilainya?')"
                      class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        @endif

        @include('workshops.partials.evidence', ['workshop' => $workshop, 'myParticipant' => $myParticipant, 'totalWeeks' => $totalWeeks])
    </div>
@endsection
