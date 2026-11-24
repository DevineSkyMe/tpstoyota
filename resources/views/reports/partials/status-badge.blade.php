@php
    $styles = [
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'in_progress' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'delay' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'not_started' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];

    $labels = [
        'completed' => 'Completed',
        'in_progress' => 'In Progress',
        'delay' => 'Delayed',
        'not_started' => 'Not Started',
    ];
@endphp

<span class="status-badge status-{{ $status }} inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-bold ring-1 ring-inset {{ $styles[$status] ?? $styles['not_started'] }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $labels[$status] ?? ucfirst(str_replace('_', ' ', (string) $status)) }}
</span>
