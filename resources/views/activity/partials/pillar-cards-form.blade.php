@php
    $mode = $mode ?? 'create';
    $activity = $activity ?? null;
    $selectorId = $selectorId ?? 'pillar-cards-form';
    $standardCategories = array_values(\App\Models\KaizenSaving::CATEGORIES);
    $defaultStart = date('Y-m-d');
    $defaultEnd = date('Y-m-d', strtotime('+3 months'));

    $existingDetails = $activity ? $activity->pillarDetailsMap() : [];
    $selectedPillars = old('pillars');
    if (! is_array($selectedPillars)) {
        $selectedPillars = $activity && $activity->pillarList() !== []
            ? $activity->pillarList()
            : ['HITOZUKURI'];
    }
    $selectedPillars = array_map(static fn ($v) => strtoupper((string) $v), $selectedPillars);

    $cardMeta = [
        'HITOZUKURI' => [
            'subtitle' => 'Pengembangan SDM, kompetensi, pembinaan skill & budaya kerja',
            'placeholder_title' => 'Contoh: Pembinaan Skill Operator Multi-Process Welding Line 1',
            'border' => 'border-indigo-200',
            'header_bg' => 'bg-indigo-50/70 border-indigo-100',
            'badge' => 'bg-indigo-600 text-white',
            'title_color' => 'text-indigo-950',
        ],
        'MONOZUKURI' => [
            'subtitle' => 'Perbaikan proses, mesin, kualitas, lead time & efisiensi lini',
            'placeholder_title' => 'Contoh: Optimasi Cycle Time Robot Welding Station 4',
            'border' => 'border-teal-200',
            'header_bg' => 'bg-teal-50/70 border-teal-100',
            'badge' => 'bg-teal-600 text-white',
            'title_color' => 'text-teal-950',
        ],
    ];
@endphp

<div id="{{ $selectorId }}" class="space-y-6">
    {{-- Top Bar: Choose Category (1 or Both) --}}
    <div class="space-y-1.5 text-xs">
        <div class="flex items-center justify-between gap-2">
            <label class="font-bold text-slate-700">Choose Category <span class="text-rose-500">*</span></label>
            <span class="text-[10px] text-slate-400 font-medium">Centang 1 atau keduanya (2 card)</span>
        </div>

        <div class="grid grid-cols-2 gap-3">
            @foreach (\App\Models\ActivityPlan::PILLARS as $pillarOption)
                @php
                    $isChecked = in_array($pillarOption, $selectedPillars, true);
                    $isHito = $pillarOption === 'HITOZUKURI';
                @endphp
                <label data-pillar-card-toggle
                       data-pillar="{{ $pillarOption }}"
                       data-accent="{{ $isHito ? 'indigo' : 'teal' }}"
                       class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border-2 cursor-pointer transition select-none {{ $isChecked ? ($isHito ? 'bg-indigo-50 border-indigo-500 text-indigo-800' : 'bg-teal-50 border-teal-500 text-teal-800') : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                    <input type="checkbox"
                           name="pillars[]"
                           value="{{ $pillarOption }}"
                           data-pillar-checkbox
                           {{ $isChecked ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-slate-300 {{ $isHito ? 'text-indigo-600' : 'text-teal-600' }}">
                    <span class="font-bold tracking-wide text-xs">{{ $pillarOption }}</span>
                </label>
            @endforeach
        </div>

        <p id="{{ $selectorId }}-error" class="hidden text-[11px] font-semibold text-rose-600">
            Pilih minimal satu kategori (HITOZUKURI atau MONOZUKURI).
        </p>
    </div>

    {{-- Separate Cards Grid: 1 column when 1 pillar chosen, 2 side-by-side cards when both chosen --}}
    <div id="{{ $selectorId }}-grid" class="grid grid-cols-1 {{ count($selectedPillars) > 1 ? 'lg:grid-cols-2' : '' }} gap-5">
        @foreach (\App\Models\ActivityPlan::PILLARS as $p)
            @php
                $isActive = in_array($p, $selectedPillars, true);
                $meta = $cardMeta[$p];
                $item = $existingDetails[$p] ?? [];

                $valCategory = old("pillar_items.{$p}.category", $item['category'] ?? ($activity?->category ?? \App\Models\KaizenSaving::CATEGORIES[\App\Models\KaizenSaving::DEFAULT_CATEGORY]));
                $valTitle = old("pillar_items.{$p}.title", $item['title'] ?? '');
                $valDesc = old("pillar_items.{$p}.description", $item['description'] ?? '');
                $valStart = old("pillar_items.{$p}.planned_start", $item['planned_start'] ?? ($activity?->planned_start?->format('Y-m-d') ?? $defaultStart));
                $valEnd = old("pillar_items.{$p}.planned_end", $item['planned_end'] ?? ($activity?->planned_end?->format('Y-m-d') ?? $defaultEnd));
                $valStatus = old("pillar_items.{$p}.status", $item['status'] ?? ($activity?->status ?? 'in_progress'));
                $valProgress = old("pillar_items.{$p}.progress_pct", $item['progress_pct'] ?? ($activity?->progress_pct ?? 25));
            @endphp

            <div data-pillar-panel="{{ $p }}"
                 class="rounded-2xl border-2 {{ $meta['border'] }} bg-white overflow-hidden shadow-xs {{ $isActive ? '' : 'hidden' }}">
                {{-- Card Header --}}
                <div class="px-5 py-3.5 border-b {{ $meta['header_bg'] }} flex items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-extrabold tracking-wider {{ $meta['badge'] }}">
                                {{ $p }}
                            </span>
                            <h3 class="text-xs font-extrabold {{ $meta['title_color'] }}">
                                Detail Aktivitas {{ ucfirst(strtolower($p)) }}
                            </h3>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">{{ $meta['subtitle'] }}</p>
                    </div>
                </div>

                {{-- Card Body --}}
                <div class="p-5 space-y-4 text-xs">
                    {{-- Kategori Kaizen --}}
                    <div class="space-y-1">
                        <label class="font-bold text-slate-700">Kategori Kaizen <span class="text-rose-500">*</span></label>
                        <select name="pillar_items[{{ $p }}][category]"
                                data-pillar-input
                                data-pillar-category-select="{{ $p }}"
                                {{ $isActive ? 'required' : 'disabled' }}
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer font-medium">
                            @if ($valCategory && ! in_array($valCategory, $standardCategories, true))
                                <option value="{{ $valCategory }}" selected>{{ $valCategory }}</option>
                            @endif
                            @foreach (\App\Models\KaizenSaving::CATEGORIES as $catKey => $catLabel)
                                <option value="{{ $catLabel }}" data-saving-key="{{ $catKey }}" {{ $valCategory === $catLabel ? 'selected' : '' }}>
                                    {{ $catLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Title --}}
                    <div class="space-y-1">
                        <label class="font-bold text-slate-700">Theme Activity {{ ucfirst(strtolower($p)) }} <span class="text-rose-500">*</span></label>
                        <input type="text"
                               name="pillar_items[{{ $p }}][title]"
                               value="{{ $valTitle }}"
                               data-pillar-input
                               {{ $isActive ? 'required' : 'disabled' }}
                               placeholder="{{ $meta['placeholder_title'] }}"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 font-medium">
                    </div>

                    {{-- Description --}}
                    <div class="space-y-1">
                        <label class="font-bold text-slate-700">Deskripsi Masalah &amp; Target Indikator</label>
                        <textarea name="pillar_items[{{ $p }}][description]"
                                  rows="3"
                                  data-pillar-input
                                  {{ $isActive ? '' : 'disabled' }}
                                  placeholder="Jelaskan kondisi saat ini, akar masalah 5-Why, dan target indikator {{ strtolower($p) }}..."
                                  class="w-full p-3 bg-slate-50 border border-slate-200/90 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 leading-relaxed">{{ $valDesc }}</textarea>
                    </div>

                    {{-- Timeline --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Target Mulai <span class="text-rose-500">*</span></label>
                            <input type="date"
                                   name="pillar_items[{{ $p }}][planned_start]"
                                   value="{{ $valStart }}"
                                   data-pillar-input
                                   {{ $isActive ? 'required' : 'disabled' }}
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl">
                        </div>
                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Target Selesai <span class="text-rose-500">*</span></label>
                            <input type="date"
                                   name="pillar_items[{{ $p }}][planned_end]"
                                   value="{{ $valEnd }}"
                                   data-pillar-input
                                   {{ $isActive ? 'required' : 'disabled' }}
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl">
                        </div>
                    </div>

                    {{-- Status & Progress --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Status Aktivitas <span class="text-rose-500">*</span></label>
                            <select name="pillar_items[{{ $p }}][status]"
                                    data-pillar-input
                                    {{ $isActive ? 'required' : 'disabled' }}
                                    class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer">
                                <option value="not_started" {{ $valStatus === 'not_started' ? 'selected' : '' }}>Not Started</option>
                                <option value="in_progress" {{ $valStatus === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                <option value="delay" {{ $valStatus === 'delay' ? 'selected' : '' }}>Delayed</option>
                                <option value="completed" {{ $valStatus === 'completed' ? 'selected' : '' }}>Completed</option>
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Progress (%) <span class="text-rose-500">*</span></label>
                            <input type="number"
                                   min="0"
                                   max="100"
                                   name="pillar_items[{{ $p }}][progress_pct]"
                                   value="{{ $valProgress }}"
                                   data-pillar-input
                                   {{ $isActive ? 'required' : 'disabled' }}
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl">
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Shared PIC below Hitozukuri & Monozukuri cards --}}
    <div class="space-y-1.5 text-xs pt-2 border-t border-slate-100">
        <label class="font-bold text-slate-700">Penanggung Jawab / Key Person (PIC) <span class="text-rose-500">*</span></label>
        @if ($mode === 'create' && isset($lockedEmployee) && $lockedEmployee)
            <input type="hidden" name="employee_id" value="{{ $lockedEmployee->id }}">
            <div class="w-full px-3.5 py-2.5 bg-slate-100 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-700">
                {{ $lockedEmployee->name }} ({{ $lockedEmployee->username }} &bull; {{ $lockedEmployee->current_tps_level }})
            </div>
            <p class="text-[10px] text-slate-400">Activity otomatis tercatat atas nama Anda.</p>
        @else
            <select name="employee_id" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer">
                @if ($mode === 'create')
                    <option value="">Pilih Key Person</option>
                @endif
                @foreach($employees as $emp)
                    @php
                        $empSelected = $mode === 'edit'
                            ? old('employee_id', $activity?->employee_id) == $emp->id
                            : (old('employee_id') == $emp->id || request('employee_id') == $emp->id);
                    @endphp
                    <option value="{{ $emp->id }}" {{ $empSelected ? 'selected' : '' }}>
                        {{ $emp->name }} ({{ $emp->username }} &bull; {{ $emp->current_tps_level }})
                    </option>
                @endforeach
            </select>
        @endif
    </div>
</div>

<script>
    (function () {
        var root = document.getElementById(@json($selectorId));
        if (!root) return;

        var toggles = root.querySelectorAll('[data-pillar-card-toggle]');
        var checkboxes = root.querySelectorAll('[data-pillar-checkbox]');
        var panels = root.querySelectorAll('[data-pillar-panel]');
        var grid = document.getElementById(@json($selectorId) + '-grid');
        var errorEl = document.getElementById(@json($selectorId) + '-error');

        function syncCards() {
            var activePillars = [];

            toggles.forEach(function (label) {
                var cb = label.querySelector('[data-pillar-checkbox]');
                var pillar = label.getAttribute('data-pillar');
                var isHito = label.getAttribute('data-accent') === 'indigo';
                var checked = cb && cb.checked;

                if (checked) activePillars.push(pillar);

                label.classList.remove(
                    'bg-indigo-50', 'border-indigo-500', 'text-indigo-800',
                    'bg-teal-50', 'border-teal-500', 'text-teal-800',
                    'bg-slate-50', 'border-slate-200', 'text-slate-600'
                );

                if (checked) {
                    label.classList.add(
                        isHito ? 'bg-indigo-50' : 'bg-teal-50',
                        isHito ? 'border-indigo-500' : 'border-teal-500',
                        isHito ? 'text-indigo-800' : 'text-teal-800'
                    );
                } else {
                    label.classList.add('bg-slate-50', 'border-slate-200', 'text-slate-600');
                }
            });

            panels.forEach(function (panel) {
                var pillar = panel.getAttribute('data-pillar-panel');
                var isVisible = activePillars.indexOf(pillar) !== -1;
                panel.classList.toggle('hidden', !isVisible);

                panel.querySelectorAll('[data-pillar-input]').forEach(function (field) {
                    field.disabled = !isVisible;
                    var isTextarea = field.tagName === 'TEXTAREA';
                    if (!isTextarea) {
                        field.required = isVisible;
                    }
                });
            });

            if (grid) {
                grid.classList.toggle('lg:grid-cols-2', activePillars.length > 1);
            }

            if (errorEl) {
                errorEl.classList.toggle('hidden', activePillars.length > 0);
            }

            return activePillars.length;
        }

        checkboxes.forEach(function (cb) {
            cb.addEventListener('change', syncCards);
        });

        // Sync first active card's Kategori Kaizen to Target Kaizen dropdown in Kaizen Saving (on edit page)
        var savingCatSelect = document.getElementById('edit-ks-category');
        if (savingCatSelect) {
            root.querySelectorAll('[data-pillar-category-select]').forEach(function (sel) {
                sel.addEventListener('change', function () {
                    var opt = sel.options[sel.selectedIndex];
                    var key = opt ? opt.getAttribute('data-saving-key') : null;
                    if (key) savingCatSelect.value = key;
                });
            });
        }

        var form = root.closest('form');
        if (form) {
            form.addEventListener('submit', function (e) {
                if (syncCards() === 0) {
                    e.preventDefault();
                    root.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
    })();
</script>
