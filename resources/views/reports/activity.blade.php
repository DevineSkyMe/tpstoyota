@extends('layouts.app')

@section('title', 'Laporan Activity Otomatis — TPS Portal')

@section('content')
    @include('reports.partials.print-styles')

    @php
        $user = auth()->user();

        $sortUrl = function (string $column) use ($filters): string {
            $nextDirection = ($filters['sort'] === $column && $filters['direction'] === 'asc') ? 'desc' : 'asc';

            return route('reports.activity', array_merge(request()->query(), [
                'sort' => $column,
                'direction' => $nextDirection,
                'page' => 1,
            ]));
        };
    @endphp

    {{-- KOP UNTUK CETAK / PDF --}}
    <div class="print-only report-print">
        @include('reports.partials.toyota-letterhead')

        <div style="text-align: center; margin-bottom: 18px;">
            <p style="font-size: 9pt; font-weight: 800; letter-spacing: 2px; color: #EB0A1E; margin: 0;">LAPORAN ACTIVITY OTOMATIS</p>
            <div style="font-size: 16pt; font-weight: 900; color: #0f172a; margin: 3px 0; text-transform: uppercase;">Kaizen TPS-G</div>
            <p style="font-size: 9pt; color: #475569; margin: 0;">
                Rekapitulasi seluruh proyek Kaizen &bull; Periode {{ $filters['start_date'] }} s/d {{ $filters['end_date'] }}
            </p>
        </div>
    </div>

    {{-- HEADER KORPORAT UNTUK LAYAR --}}
    @include('reports.partials.corporate-header')

    <div class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8">
        {{-- JUDUL DASHBOARD --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-[11px] font-extrabold uppercase tracking-[0.22em] text-[#EB0A1E]">Laporan Activity Otomatis</p>
                <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900 sm:text-[28px]">Kaizen TPS-G</h1>
                <p class="mt-1.5 text-sm text-slate-500">
                    Rekapitulasi seluruh proyek Kaizen berdasarkan periode, departemen, dan status.
                </p>
            </div>

            <div class="no-print flex flex-col gap-3 sm:items-end">
                <div class="inline-flex flex-col gap-0.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm sm:items-end">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Periode Laporan</span>
                    <strong class="text-sm font-extrabold text-slate-900">{{ $filters['start_date'] }} &mdash; {{ $filters['end_date'] }}</strong>
                </div>

                @if ($user?->isAdmin())
                    <button type="button"
                            onclick="document.getElementById('send-email-panel').classList.toggle('hidden')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1d63ed] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        Kirim ke Email
                    </button>
                @endif
            </div>
        </div>

        {{-- FLASH MESSAGES --}}
        @if (session('success'))
            <div class="no-print mt-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="no-print mt-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M5.07 19h13.86a2 2 0 0 0 1.73-3L13.73 4a2 2 0 0 0-3.46 0L3.34 16a2 2 0 0 0 1.73 3z"/></svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- KIRIM EMAIL --}}
        @if ($user->isAdmin())
            <div id="send-email-panel" class="no-print mt-5 hidden">
                <form method="POST" action="{{ route('reports.activity.send') }}"
                      class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf

                    <input type="hidden" name="start_date" value="{{ $filters['start_date'] }}">
                    <input type="hidden" name="end_date" value="{{ $filters['end_date'] }}">
                    <input type="hidden" name="department_id" value="{{ $filters['department_id'] ?? '' }}">
                    <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
                    <input type="hidden" name="search" value="{{ $filters['search'] }}">
                    <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                    <input type="hidden" name="direction" value="{{ $filters['direction'] }}">

                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-900">Distribusi Laporan via Email</p>
                            <p class="text-xs text-slate-500">PDF laporan dikirim sebagai lampiran sesuai filter aktif.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="font-bold text-slate-600">Tujuan Pengiriman</label>
                            <select name="target" id="activity-target"
                                    onchange="document.getElementById('activity-custom-email-wrap').classList.toggle('hidden', this.value !== 'custom')"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400">
                                <option value="admin">Inbox Admin</option>
                                <option value="custom">Email Tertentu</option>
                            </select>
                        </div>
                        <div id="activity-custom-email-wrap" class="hidden space-y-1.5">
                            <label class="font-bold text-slate-600">Alamat Email Tujuan</label>
                            <input type="email" name="custom_email" placeholder="contoh@gmail.com"
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <p class="text-xs text-slate-500">
                            {{ $summary['total'] }} activity pada periode ini akan dikirim.
                        </p>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#1d63ed] px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4 20-7Z"/></svg>
                            Kirim Laporan PDF
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- FILTER & EKSPOR --}}
        <form method="GET" action="{{ route('reports.activity') }}"
              class="no-print mt-6 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 md:grid-cols-12">
            <div class="space-y-1.5 md:col-span-4">
                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Cari Activity</label>
                <input type="search" name="search" value="{{ $filters['search'] }}"
                       placeholder="ID (KZ-001) atau judul activity"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>

            <div class="space-y-1.5 md:col-span-2">
                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Mulai</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>

            <div class="space-y-1.5 md:col-span-2">
                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Selesai</label>
                <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>

            <div class="space-y-1.5 md:col-span-4">
                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Departemen</label>
                <select name="department_id" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <option value="">Semua Departemen</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" {{ (string) $filters['department_id'] === (string) $department->id ? 'selected' : '' }}>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5 md:col-span-4">
                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</label>
                <select name="status" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <option value="">Semua Status</option>
                    @foreach (['not_started' => 'Not Started', 'in_progress' => 'In Progress', 'delay' => 'Delayed', 'completed' => 'Completed'] as $value => $label)
                        <option value="{{ $value }}" {{ $filters['status'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5 md:col-span-8">
                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Urutkan</label>
                <div class="flex gap-2">
                    <select name="sort" class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        @foreach (['id' => 'ID', 'title' => 'Judul', 'employee' => 'Karyawan', 'department' => 'Departemen', 'period' => 'Periode', 'status' => 'Status', 'progress' => 'Progress'] as $value => $label)
                            <option value="{{ $value }}" {{ $filters['sort'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="direction" aria-label="Arah pengurutan" class="w-24 rounded-lg border border-slate-200 bg-slate-50 px-2 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="desc" {{ $filters['direction'] === 'desc' ? 'selected' : '' }}>Desc</option>
                        <option value="asc" {{ $filters['direction'] === 'asc' ? 'selected' : '' }}>Asc</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-end gap-2 md:col-span-12">
                <button type="submit" class="rounded-lg bg-[#0F172A] px-4 py-2 text-xs font-bold text-white transition hover:bg-slate-800">Terapkan Filter</button>
                <a href="{{ route('reports.activity') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">Reset Filter</a>

                <div class="ml-auto flex flex-wrap gap-2">
                    <a href="{{ route('reports.activity.export', request()->query()) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">Export CSV</a>
                    <a href="{{ route('reports.activity.excel', request()->query()) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100">Export Excel</a>
                    <a href="{{ route('reports.activity.pdf', request()->query()) }}" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100">Export PDF</a>
                    <button type="button" onclick="window.print()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-50">Cetak</button>
                </div>
            </div>
        </form>

        {{-- SUMMARY CARDS --}}
        <div class="report-print mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3">
            @include('reports.partials.stat-card', ['label' => 'Total Activity', 'value' => $summary['total'], 'tone' => 'blue', 'icon' => 'layers', 'hint' => 'Seluruh activity pada filter aktif'])
            @include('reports.partials.stat-card', ['label' => 'Completed', 'value' => $summary['completed'], 'tone' => 'green', 'icon' => 'check', 'hint' => 'Activity selesai'])
            @include('reports.partials.stat-card', ['label' => 'In Progress', 'value' => $summary['in_progress'], 'tone' => 'cyan', 'icon' => 'clock', 'hint' => 'Sedang berjalan'])
            @include('reports.partials.stat-card', ['label' => 'Delayed', 'value' => $summary['delayed'], 'tone' => 'red', 'icon' => 'alert', 'hint' => 'Memblak dari jadwal'])
            @include('reports.partials.stat-card', ['label' => 'Not Started', 'value' => $summary['not_started'], 'tone' => 'slate', 'icon' => 'pause', 'hint' => 'Belum dimulai'])
            @include('reports.partials.stat-card', ['label' => 'Average Progress', 'value' => $summary['avg_progress'].'%', 'tone' => 'purple', 'icon' => 'chart', 'hint' => 'Rata-rata progres activity'])
        </div>

        {{-- TABEL ACTIVITY (LAYAR) --}}
        <div class="no-print mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Daftar Activity Kaizen</h2>
                    <p class="text-[11px] text-slate-500">Klik baris untuk melihat detail activity.</p>
                </div>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">{{ $activities->total() }} data</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-[1120px] w-full border-collapse text-left text-[13px]">
                    <thead class="bg-[#0F172A] text-white">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-[11px] font-bold uppercase tracking-wider">
                                <a href="{{ $sortUrl('id') }}" class="inline-flex items-center gap-1 hover:text-white">ID @if ($filters['sort'] === 'id') <span>{{ $filters['direction'] === 'asc' ? '↑' : '↓' }}</span> @endif</a>
                            </th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">
                                <a href="{{ $sortUrl('title') }}" class="inline-flex items-center gap-1 hover:text-white">Judul @if ($filters['sort'] === 'title') <span>{{ $filters['direction'] === 'asc' ? '↑' : '↓' }}</span> @endif</a>
                            </th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">
                                <a href="{{ $sortUrl('employee') }}" class="inline-flex items-center gap-1 hover:text-white">Karyawan @if ($filters['sort'] === 'employee') <span>{{ $filters['direction'] === 'asc' ? '↑' : '↓' }}</span> @endif</a>
                            </th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">
                                <a href="{{ $sortUrl('department') }}" class="inline-flex items-center gap-1 hover:text-white">Departemen @if ($filters['sort'] === 'department') <span>{{ $filters['direction'] === 'asc' ? '↑' : '↓' }}</span> @endif</a>
                            </th>
                            <th class="whitespace-nowrap px-4 py-3 text-[11px] font-bold uppercase tracking-wider">
                                <a href="{{ $sortUrl('period') }}" class="inline-flex items-center gap-1 hover:text-white">Periode @if ($filters['sort'] === 'period') <span>{{ $filters['direction'] === 'asc' ? '↑' : '↓' }}</span> @endif</a>
                            </th>
                            <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider">
                                <a href="{{ $sortUrl('status') }}" class="inline-flex items-center gap-1 hover:text-white">Status @if ($filters['sort'] === 'status') <span>{{ $filters['direction'] === 'asc' ? '↑' : '↓' }}</span> @endif</a>
                            </th>
                            <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider">Verified Saving</th>
                            <th class="px-4 py-3 text-right text-[11px] font-bold uppercase tracking-wider">
                                <a href="{{ $sortUrl('progress') }}" class="inline-flex items-center gap-1 hover:text-white">Progress @if ($filters['sort'] === 'progress') <span>{{ $filters['direction'] === 'asc' ? '↑' : '↓' }}</span> @endif</a>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($activities as $activity)
                            @php
                                $progressBar = match (true) {
                                    $activity->progress_pct >= 80 => 'bg-emerald-500',
                                    $activity->progress_pct >= 50 => 'bg-blue-500',
                                    $activity->progress_pct >= 25 => 'bg-amber-500',
                                    default => 'bg-rose-500',
                                };
                            @endphp
                            <tr tabindex="0" data-href="{{ route('activity.show', $activity->id) }}"
                                class="cursor-pointer border-b border-slate-100 odd:bg-white even:bg-slate-50/70 transition hover:bg-blue-50/70 focus:bg-blue-50 focus:outline-none">
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono font-bold text-blue-700">KZ-{{ sprintf('%03d', $activity->id) }}</td>
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('activity.show', $activity->id) }}" class="font-bold text-slate-900 hover:text-blue-700">{{ $activity->title }}</a>
                                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $activity->category }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-slate-800">{{ $activity->employee->name ?? '-' }}</p>
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $activity->employee->username ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-slate-700">{{ $activity->employee->department->name ?? '-' }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $activity->employee->plant->name ?? '-' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">
                                    {{ $activity->planned_start?->format('d M Y') }}
                                    <span class="mx-1 text-slate-300">&rarr;</span>
                                    {{ $activity->planned_end?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3.5">@include('reports.partials.status-badge', ['status' => $activity->status])</td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-bold {{ $activity->kaizenSaving?->isVerified() ? 'text-emerald-700' : 'text-slate-400' }}">
                                    {{ $activity->kaizenSaving?->isVerified() ? \App\Models\KaizenSaving::formatRupiah($activity->kaizenSaving->annualized_saving, true) : '-' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        <div class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full {{ $progressBar }}" style="width: {{ $activity->progress_pct }}%"></div>
                                        </div>
                                        <span class="w-10 text-right font-extrabold text-slate-900">{{ $activity->progress_pct }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-400">Tidak ada activity sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- PAGINASI --}}
        <div class="no-print mt-4 flex justify-end">
            {{ $activities->links() }}
        </div>

        {{-- TABEL UNTUK CETAK: SELURUH DATA TERFILTER --}}
        <div class="print-only report-print" style="margin-top: 18px;">
            <table class="print-table w-full border-collapse text-left">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Judul</th>
                        <th>Karyawan</th>
                        <th>Departemen</th>
                        <th>Periode</th>
                        <th>Status</th>
                        <th>Verified Saving</th>
                        <th>Progress</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($printActivities as $activity)
                        <tr>
                            <td>KZ-{{ sprintf('%03d', $activity->id) }}</td>
                            <td>
                                <strong>{{ $activity->title }}</strong><br>
                                <span>{{ $activity->category }}</span>
                            </td>
                            <td>{{ $activity->employee->name ?? '-' }}<br>{{ $activity->employee->username ?? '-' }}</td>
                            <td>{{ $activity->employee->department->name ?? '-' }}<br>{{ $activity->employee->plant->name ?? '-' }}</td>
                            <td>{{ $activity->planned_start?->format('d M Y') }} s/d {{ $activity->planned_end?->format('d M Y') }}</td>
                            <td>{{ $activity->status === 'delay' ? 'Delayed' : ucfirst(str_replace('_', ' ', $activity->status)) }}</td>
                            <td>{{ $activity->kaizenSaving?->isVerified() ? \App\Models\KaizenSaving::formatRupiah($activity->kaizenSaving->annualized_saving) : '-' }}</td>
                            <td>{{ $activity->progress_pct }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Tidak ada activity sesuai filter.</td></tr>
                    @endforelse
                </tbody>
                @if (($summary['verified_saving'] ?? 0) > 0)
                    <tfoot>
                        <tr>
                            <td colspan="6" style="text-align: right; font-weight: bold;">Total Verified Saving (Annualized)</td>
                            <td colspan="2" style="font-weight: bold;">{{ \App\Models\KaizenSaving::formatRupiah($summary['verified_saving']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <script>
        document.addEventListener('click', function (event) {
            const row = event.target.closest('tr[data-href]');
            if (! row || event.target.closest('a, button, input, select, label')) {
                return;
            }

            window.location.href = row.dataset.href;
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') {
                return;
            }

            const row = event.target.closest('tr[data-href]');
            if (! row) {
                return;
            }

            window.location.href = row.dataset.href;
        });
    </script>
@endsection
