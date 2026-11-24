@php
    $tones = [
        'blue' => ['card' => 'border-blue-200 bg-blue-50/60', 'icon' => 'bg-blue-600 text-white', 'value' => 'text-blue-700'],
        'green' => ['card' => 'border-emerald-200 bg-emerald-50/60', 'icon' => 'bg-emerald-600 text-white', 'value' => 'text-emerald-700'],
        'cyan' => ['card' => 'border-cyan-200 bg-cyan-50/60', 'icon' => 'bg-cyan-600 text-white', 'value' => 'text-cyan-700'],
        'red' => ['card' => 'border-rose-200 bg-rose-50/60', 'icon' => 'bg-rose-600 text-white', 'value' => 'text-rose-700'],
        'slate' => ['card' => 'border-slate-200 bg-slate-100/70', 'icon' => 'bg-slate-600 text-white', 'value' => 'text-slate-700'],
        'purple' => ['card' => 'border-purple-200 bg-purple-50/60', 'icon' => 'bg-purple-600 text-white', 'value' => 'text-purple-700'],
    ];

    $tone = $tones[$tone] ?? $tones['slate'];
@endphp

<div class="report-card rounded-xl border p-3 transition-colors hover:border-slate-300 {{ $tone['card'] }}">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="report-label text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $label }}</p>
            <p class="report-value mt-1 text-xl font-black leading-none tabular-nums {{ $tone['value'] }}">{{ $value }}</p>
        </div>

        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $tone['icon'] }}">
            @switch($icon)
                @case('layers')
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/></svg>
                    @break
                @case('check')
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 13 4 4L19 7"/></svg>
                    @break
                @case('clock')
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    @break
                @case('alert')
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01"/><path d="M10.3 3.9 2.6 17.3A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.7L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                    @break
                @case('pause')
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 5v14M15 5v14"/></svg>
                    @break
                @default
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V9m5 10V5m5 14v-7m5 7V8"/></svg>
            @endswitch
        </span>
    </div>
</div>
