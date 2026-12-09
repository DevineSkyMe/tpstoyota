@php
    $selectedPillars = old('pillars');
    if (! is_array($selectedPillars)) {
        $selectedPillars = $initialPillars ?? ['HITOZUKURI'];
    }
    $selectedPillars = array_map(static fn ($v) => strtoupper((string) $v), $selectedPillars);
    $selectorId = $selectorId ?? 'pillar-selector';
@endphp

<div class="space-y-1.5" id="{{ $selectorId }}">
    <div class="flex items-center justify-between gap-2">
        <label class="font-bold text-slate-700">Choose Category <span class="text-rose-500">*</span></label>
        <span class="text-[10px] text-slate-400 font-medium">Bisa pilih 1 atau keduanya</span>
    </div>

    <div class="grid grid-cols-2 gap-2.5">
        @foreach (\App\Models\ActivityPlan::PILLARS as $pillarOption)
            @php
                $isChecked = in_array($pillarOption, $selectedPillars, true);
                $isHito = $pillarOption === 'HITOZUKURI';
            @endphp
            <label data-pillar-card
                   data-accent="{{ $isHito ? 'indigo' : 'teal' }}"
                   class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border-2 cursor-pointer transition select-none {{ $isChecked ? ($isHito ? 'bg-indigo-50 border-indigo-500 text-indigo-800' : 'bg-teal-50 border-teal-500 text-teal-800') : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                <input type="checkbox"
                       name="pillars[]"
                       value="{{ $pillarOption }}"
                       data-pillar-checkbox
                       {{ $isChecked ? 'checked' : '' }}
                       class="w-4 h-4 rounded border-slate-300 {{ $isHito ? 'text-indigo-600 focus:ring-indigo-500/30' : 'text-teal-600 focus:ring-teal-500/30' }}">
                <span class="font-bold tracking-wide text-xs">{{ $pillarOption }}</span>
            </label>
        @endforeach
    </div>

    <p id="{{ $selectorId }}-error" class="hidden text-[11px] font-semibold text-rose-600">
        Pilih minimal satu kategori (HITOZUKURI atau MONOZUKURI).
    </p>
</div>

<script>
    (function () {
        var root = document.getElementById(@json($selectorId));
        if (!root) return;

        var cards = root.querySelectorAll('[data-pillar-card]');
        var checkboxes = root.querySelectorAll('[data-pillar-checkbox]');
        var errorEl = document.getElementById(@json($selectorId) + '-error');

        function syncStyles() {
            var checkedCount = 0;
            cards.forEach(function (card) {
                var cb = card.querySelector('[data-pillar-checkbox]');
                var isHito = card.getAttribute('data-accent') === 'indigo';
                var checked = cb && cb.checked;
                if (checked) checkedCount++;

                card.classList.remove(
                    'bg-indigo-50', 'border-indigo-500', 'text-indigo-800',
                    'bg-teal-50', 'border-teal-500', 'text-teal-800',
                    'bg-slate-50', 'border-slate-200', 'text-slate-600'
                );

                if (checked) {
                    if (isHito) {
                        card.classList.add('bg-indigo-50', 'border-indigo-500', 'text-indigo-800');
                    } else {
                        card.classList.add('bg-teal-50', 'border-teal-500', 'text-teal-800');
                    }
                } else {
                    card.classList.add('bg-slate-50', 'border-slate-200', 'text-slate-600');
                }
            });

            if (errorEl) {
                errorEl.classList.toggle('hidden', checkedCount > 0);
            }
            return checkedCount;
        }

        checkboxes.forEach(function (cb) {
            cb.addEventListener('change', syncStyles);
        });

        var form = root.closest('form');
        if (form) {
            form.addEventListener('submit', function (e) {
                if (syncStyles() === 0) {
                    e.preventDefault();
                    root.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
    })();
</script>
