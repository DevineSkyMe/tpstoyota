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
    @endphp

    <div class="space-y-5" x-data>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('workshops.index') }}" class="text-slate-500 hover:text-slate-700">Workshop</a>
                    <span class="text-slate-300">/</span>
                    @if ($workshop->batch)
                        <a href="{{ route('batches.show', $workshop->batch) }}" class="text-slate-500 hover:text-slate-700">{{ $workshop->batch->label }}</a>
                        <span class="text-slate-300">/</span>
                    @endif
                    <span class="text-slate-900 font-semibold">Workshop</span>
                </nav>
                <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $workshop->title }}</h1>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $statusStyles[$workshop->status] ?? '' }}">{{ ucfirst($workshop->status) }}</span>
                    <span class="text-[11px] text-slate-500">{{ $workshop->start_date?->format('d M Y') }} – {{ $workshop->end_date?->format('d M Y') }}</span>
                    <span class="text-[11px] text-slate-400">&bull; {{ $workshop->location ?? 'Lokasi belum ditentukan' }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2 self-start">
                @if ($canManage)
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 space-y-5">
            <!-- Grade recap for one participant across all materials -->
            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Rekap Materi &amp; Nilai Peserta</h2>
                        <p class="text-[11px] text-slate-500">Pilih peserta untuk melihat semua materi dan nilainya di workshop ini.</p>
                    </div>

                    @if ($participantOptions)
                        <form method="GET" action="{{ route('workshops.show', $workshop) }}" class="w-full sm:w-72">
                            @include('partials.searchable-select', [
                                'name' => 'participant_id',
                                'id' => 'recap-participant',
                                'options' => $participantOptions,
                                'selected' => $selectedParticipant?->id,
                                'placeholder' => 'Cari nama atau NIK peserta...',
                                'redirectUrl' => route('workshops.show', $workshop).'?participant_id=__ID__',
                            ])
                            <button type="submit" class="mt-2 w-full px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                                Tampilkan Rekap
                            </button>
                        </form>
                    @endif
                </div>

                @if ($selectedParticipant)
                    <div class="px-5 py-3 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2">
                        @include('partials.avatar', [
                            'photo' => $selectedParticipant->employee?->photo,
                            'name' => $selectedParticipant->employee?->name ?? '?',
                            'size' => 'w-7 h-7 text-[10px]',
                            'rounded' => 'rounded-lg',
                            'bgClass' => 'bg-slate-900',
                        ])
                        <p class="text-xs font-bold text-slate-800">{{ $selectedParticipant->employee?->name ?? 'Karyawan dihapus' }}</p>
                        <span class="text-[11px] text-slate-400 font-mono">{{ $selectedParticipant->employee?->username ?? '-' }}</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-white border-b border-slate-100">
                                <tr class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">
                                    <th class="px-5 py-2.5">Materi</th>
                                    <th class="px-3 py-2.5 text-center">Nilai</th>
                                    <th class="px-3 py-2.5">Catatan</th>
                                    <th class="px-5 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($workshop->materials as $material)
                                    @php($grade = $participantGrades->get($material->id))
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="px-5 py-3">
                                            <p class="font-bold text-slate-800">{{ $material->title }}</p>
                                            <p class="text-[10px] text-slate-400">{{ $material->week_no ? 'Minggu ke-'.$material->week_no : 'Materi workshop' }}</p>
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            @if ($grade)
                                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-black {{ $grade->score >= 4 ? 'bg-emerald-50 text-emerald-600' : ($grade->score >= 3 ? 'bg-blue-50 text-blue-600' : 'bg-rose-50 text-rose-600') }}">{{ $grade->score }}</span>
                                            @else
                                                <span class="text-[10px] font-bold text-amber-600">Belum dinilai</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-[11px] text-slate-500 italic">{{ $grade?->notes ?: '-' }}</td>
                                        <td class="px-5 py-3 text-right">
                                            @if ($grade && $canGrade)
                                                <a href="{{ route('material-grades.edit', [$workshop, $material, $grade]) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white text-[10px] font-bold transition">Edit Nilai</a>
                                            @elseif ($canGrade)
                                                <a href="{{ route('workshop-materials.show', [$workshop, $material]) }}#form-nilai" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 text-[10px] font-bold transition">Beri Nilai</a>
                                            @else
                                                <span class="text-[10px] text-slate-300">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-xs text-slate-400">Belum ada materi di workshop ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-5 py-8 text-center text-xs text-slate-400">Belum ada peserta yang bisa ditampilkan.</div>
                @endif
            </section>

            <!-- Materials & grades -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Materi &amp; Nilai</h2>
                        <p class="text-[11px] text-slate-500">{{ $workshop->materials->count() }} materi dalam workshop ini</p>
                    </div>
                    @if ($canManageMaterials)
                        <a href="{{ route('workshop-materials.create', $workshop) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-[11px] font-bold shadow-sm transition">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                            Tambah Materi
                        </a>
                    @endif
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($workshop->materials as $material)
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="w-9 h-9 shrink-0 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center text-[11px] font-black">
                                    {{ $material->week_no ? 'M'.$material->week_no : 'M' }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $material->title }}</p>
                                    <p class="text-[11px] text-slate-500">
                                        {{ $material->grades_count }} nilai &bull;
                                        @if ($material->grades_count)
                                            rata-rata {{ round($material->grades_avg_score, 2) }}
                                        @else
                                            belum dinilai
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if ($canEvaluate)
                                    <a href="{{ route('workshop-materials.show', [$workshop, $material]) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white text-[11px] font-bold transition">Lihat Nilai</a>
                                @endif
                                @if ($canManageMaterials)
                                    <a href="{{ route('workshop-materials.edit', [$workshop, $material]) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 text-[11px] font-bold transition">Edit</a>
                                    <form method="POST" action="{{ route('workshop-materials.destroy', [$workshop, $material]) }}" onsubmit="return confirm('Hapus materi ini beserta nilainya?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-500 hover:bg-rose-50 text-[11px] font-bold transition">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center">
                            <p class="text-xs text-slate-400">Belum ada materi. Tambahkan materi untuk mulai mencatat nilai per peserta.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Participant list -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Peserta Workshop</h2>
                        <p class="text-[11px] text-slate-500">{{ $workshop->participants->count() }} peserta terdaftar</p>
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($workshop->participants as $participant)
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                @include('partials.avatar', [
                                    'photo' => $participant->employee?->photo,
                                    'name' => $participant->employee->name ?? '?',
                                    'size' => 'w-9 h-9 text-[11px]',
                                    'rounded' => 'rounded-xl',
                                    'bgClass' => 'bg-slate-900',
                                ])
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $participant->employee->name ?? 'Karyawan dihapus' }}</p>
                                    <p class="text-[11px] text-slate-500 font-mono">{{ $participant->employee->username ?? '-' }} &bull; {{ $participant->employee->current_tps_level ?? '-' }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $participant->confirmation_status === 'confirmed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ ucfirst($participant->confirmation_status) }}
                                </span>

                                @if ($participant->evaluation)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $participant->evaluation->isPassed() ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $participant->evaluation->composite_score }}% {{ $participant->evaluation->result_label }}
                                    </span>
                                @endif

                                @if ($canEvaluate && $participant->confirmation_status === 'confirmed')
                                    <a href="{{ route('evaluations.show', $participant) }}" class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white text-[11px] font-bold transition">Nilai</a>
                                @endif

                                @if ($canManageParticipants)
                                    @if ($participant->confirmation_status !== 'confirmed')
                                        <form method="POST" action="{{ route('workshops.participants.confirm', [$workshop, $participant]) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white text-[11px] font-bold transition">Konfirmasi</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('workshops.participants.destroy', [$workshop, $participant]) }}" onsubmit="return confirm('Keluarkan peserta ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-500 hover:bg-rose-50 hover:text-rose-600 text-[11px] font-bold transition">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-slate-400">Belum ada peserta terdaftar.</p>
                    @endforelse
                </div>
            </div>
            </div>

            <!-- Sidebar actions -->
            <div class="space-y-5">
                @if ($canManageParticipants)
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm space-y-3">
                        <h2 class="text-sm font-bold text-slate-900">Tambah Peserta</h2>
                        <p class="text-[11px] text-slate-500">Peserta yang ditambahkan juga menjadi peserta workshop lain dalam batch yang sama.</p>

                        @if ($eligibleEmployees->isEmpty())
                            <p class="text-xs text-slate-400">Semua karyawan aktif sudah terdaftar.</p>
                        @else
                            <form method="POST" action="{{ route('workshops.participants.store', $workshop) }}" class="space-y-2">
                                @csrf
                                @include('partials.searchable-select', [
                                    'name' => 'employee_id',
                                    'id' => 'workshop-participant',
                                    'options' => $eligibleEmployeeOptions,
                                    'selected' => old('employee_id'),
                                    'placeholder' => 'Cari nama atau NIK karyawan...',
                                ])
                                @error('employee_id')
                                    <p class="text-[11px] font-semibold text-rose-500">{{ $message }}</p>
                                @enderror
                                <button type="submit" class="w-full px-3 py-2 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold transition">Tambahkan</button>
                            </form>
                        @endif
                    </div>
                @endif

                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm space-y-3 text-xs">
                    <h2 class="text-sm font-bold text-slate-900">Ringkasan</h2>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Total peserta</span><strong class="text-slate-900">{{ $workshop->participants->count() }}</strong>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Materi</span><strong class="text-violet-600">{{ $workshop->materials->count() }}</strong>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Nilai materi</span><strong class="text-slate-900">{{ $workshop->grades->count() }}</strong>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Sudah dinilai</span><strong class="text-slate-900">{{ $workshop->evaluations->count() }}</strong>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Lulus</span><strong class="text-emerald-600">{{ $workshop->evaluations->filter->isPassed()->count() }}</strong>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Kuota</span><strong class="text-slate-900">{{ $workshop->quota ?? 'Tidak dibatasi' }}</strong>
                    </div>

                    @if ($canManage)
                        <a href="{{ route('reports.workshop', $workshop) }}" class="mt-2 w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold transition">
                            Lihat Laporan Hasil
                        </a>
                    @endif
                </div>
            </div>
        </div>

        @include('workshops.partials.evidence', ['workshop' => $workshop, 'myParticipant' => $myParticipant, 'totalWeeks' => $totalWeeks, 'canManage' => $canManage, 'canEvaluate' => $canEvaluate])
    </div>
@endsection
