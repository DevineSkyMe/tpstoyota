@php
    $saving = $saving ?? null;
    $prefix = $prefix ?? 'ks-form';
    $defaultSavingKey = \App\Models\KaizenSaving::keyFromActivityCategory($activityCategory ?? null);
    $selectedSavingKey = old('saving_category', $saving?->saving_category ?? $defaultSavingKey);
    $displayAnnual = (int) ($saving?->annualized_saving ?: ($saving?->target_annual_saving ?? 0));
    $displayCost = (int) ($saving?->implementation_cost ?? 0);
    $displayNet = $displayAnnual - $displayCost;
    $hasExistingSaving = $saving !== null;

    $openSaving = old('include_saving') === '1'
        || old('target_annual_saving') !== null
        || old('implementation_cost') !== null
        || old('calculation_basis') !== null
        || $errors->hasAny(['saving_category', 'target_annual_saving', 'implementation_cost', 'calculation_basis', 'evidence']);

    $closedBtnLabel = $hasExistingSaving ? 'Ubah Kaizen Saving' : 'Tambah Kaizen Saving';
@endphp

<div class="rounded-xl border border-emerald-200/70 bg-emerald-50/40 p-4 text-xs space-y-4">
    <input type="hidden" name="include_saving" id="{{ $prefix }}-include" value="{{ $openSaving ? '1' : '0' }}">

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="font-extrabold text-emerald-900">
                Kaizen Cost Saving (Opsional)
                @if ($displayAnnual > 0)
                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-white border border-emerald-200 text-emerald-700 text-[10px] font-bold">
                        {{ \App\Models\KaizenSaving::formatRupiah($displayAnnual, true) }}/thn
                    </span>
                @endif
            </p>
            <p class="text-[11px] text-emerald-700/80">
                Klik tombol di samping untuk mengisi estimasi/realisasi saving, biaya investasi, dasar perhitungan, dan lampiran bukti.
            </p>
        </div>

        <button type="button"
                id="{{ $prefix }}-toggle"
                aria-expanded="{{ $openSaving ? 'true' : 'false' }}"
                aria-controls="{{ $prefix }}-fields"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition shrink-0">
            <svg id="{{ $prefix }}-icon" class="w-3.5 h-3.5 transition-transform duration-200 {{ $openSaving ? 'rotate-45' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span id="{{ $prefix }}-label">{{ $openSaving ? 'Sembunyikan' : $closedBtnLabel }}</span>
        </button>
    </div>

    <div id="{{ $prefix }}-fields" class="{{ $openSaving ? '' : 'hidden' }} space-y-4 pt-3 border-t border-emerald-200/60">
        {{-- Live 3-Tile KPI Preview --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="rounded-xl bg-white border border-emerald-200/80 p-3">
                <p class="text-[10px] uppercase font-bold tracking-wider text-emerald-700">Saving / Tahun</p>
                <p id="{{ $prefix }}-preview-annual" class="text-sm font-black text-emerald-700 mt-1">
                    {{ \App\Models\KaizenSaving::formatRupiah($displayAnnual) }}
                </p>
            </div>
            <div class="rounded-xl bg-white border border-slate-200/80 p-3">
                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Biaya Investasi</p>
                <p id="{{ $prefix }}-preview-cost" class="text-sm font-black text-slate-800 mt-1">
                    {{ \App\Models\KaizenSaving::formatRupiah($displayCost) }}
                </p>
            </div>
            <div class="rounded-xl bg-white border border-indigo-200/70 p-3">
                <p class="text-[10px] uppercase font-bold tracking-wider text-indigo-700">Net Saving Thn ke-1</p>
                <p id="{{ $prefix }}-preview-net" class="text-sm font-black text-indigo-700 mt-1">
                    {{ \App\Models\KaizenSaving::formatRupiah($displayNet) }}
                </p>
                <p id="{{ $prefix }}-preview-payback" class="text-[10px] text-slate-500 mt-0.5">
                    @if ($saving && $saving->paybackMonths() !== null)
                        Payback: {{ number_format($saving->paybackMonths(), 1, ',', '.') }} bulan
                    @elseif ($displayCost > 0)
                        Biaya: {{ \App\Models\KaizenSaving::formatRupiah($displayCost) }}
                    @else
                        Tanpa biaya investasi
                    @endif
                </p>
            </div>
        </div>

        {{-- Row 1: Category, Annual Saving, Implementation Cost --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="space-y-1">
                <label class="font-bold text-slate-700">Target Kaizen</label>
                <select name="saving_category" id="{{ $prefix }}-category" class="w-full px-3 py-2 bg-white border border-slate-200/90 rounded-xl cursor-pointer font-medium">
                    @foreach (\App\Models\KaizenSaving::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" {{ $selectedSavingKey === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label class="font-bold text-slate-700">Target / Realisasi Saving / Tahun (Rp)</label>
                <input type="number" name="target_annual_saving" id="{{ $prefix }}-annual" min="0" step="1000"
                       value="{{ old('target_annual_saving', $hasExistingSaving ? $displayAnnual : '') }}"
                       placeholder="Contoh: 24000000"
                       class="w-full px-3.5 py-2 bg-white border border-slate-200/90 rounded-xl font-semibold">
            </div>

            <div class="space-y-1">
                <label class="font-bold text-slate-700">Biaya Investasi (Rp)</label>
                <input type="number" name="implementation_cost" id="{{ $prefix }}-cost" min="0" step="1000"
                       value="{{ old('implementation_cost', $hasExistingSaving ? $displayCost : '') }}"
                       placeholder="0"
                       class="w-full px-3.5 py-2 bg-white border border-slate-200/90 rounded-xl font-semibold">
            </div>
        </div>

        {{-- Row 2: Calculation Basis & Evidence --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label class="font-bold text-slate-700">Dasar Perhitungan / Penjelasan</label>
                <textarea name="calculation_basis" rows="2" maxlength="2000"
                          placeholder="Mis. Pengurangan cycle time 12 detik/unit × 250 unit/hari × rate Rp 45.000/jam..."
                          class="w-full px-3 py-2 bg-white border border-slate-200/90 rounded-xl">{{ old('calculation_basis', $saving?->calculation_basis) }}</textarea>
            </div>

            <div class="space-y-1">
                <label class="font-bold text-slate-700">Lampiran Bukti Perhitungan / A3 (opsional)</label>
                <input type="file" name="evidence" accept=".jpg,.jpeg,.png,.webp,.pdf,.xls,.xlsx,.doc,.docx"
                       class="w-full px-2.5 py-2 bg-white border border-slate-200/90 rounded-xl text-[11px] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:text-[10px] file:font-bold">
                @error('evidence')
                    <p class="text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                @enderror
                @if ($saving?->evidence_url)
                    <p class="text-[10px] text-slate-500">
                        Lampiran saat ini: <a href="{{ $saving->evidence_url }}" target="_blank" class="font-bold text-blue-600 hover:underline">Lihat Lampiran</a>
                    </p>
                @else
                    <p class="text-[10px] text-slate-400">PDF, Excel, Word, atau Foto (maks. 5 MB).</p>
                @endif
            </div>
        </div>

        <p class="text-[11px] text-slate-500">
            Net Saving dihitung otomatis dari <strong>Saving / Tahun</strong> dikurangi <strong>Biaya Investasi</strong>.
        </p>
    </div>
</div>

<script>
    (function () {
        var prefix = @json($prefix);
        var closedText = @json($closedBtnLabel);
        var btn = document.getElementById(prefix + '-toggle');
        var fields = document.getElementById(prefix + '-fields');
        var icon = document.getElementById(prefix + '-icon');
        var label = document.getElementById(prefix + '-label');
        var includeInput = document.getElementById(prefix + '-include');

        if (btn && fields) {
            btn.addEventListener('click', function () {
                var expanded = !fields.classList.toggle('hidden');
                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                if (icon) icon.classList.toggle('rotate-45', expanded);
                if (label) label.textContent = expanded ? 'Sembunyikan' : closedText;
                if (includeInput) includeInput.value = expanded ? '1' : '0';
            });
        }

        var annualEl = document.getElementById(prefix + '-annual');
        var costEl = document.getElementById(prefix + '-cost');
        var previewAnnual = document.getElementById(prefix + '-preview-annual');
        var previewCost = document.getElementById(prefix + '-preview-cost');
        var previewNet = document.getElementById(prefix + '-preview-net');
        var previewPayback = document.getElementById(prefix + '-preview-payback');

        if (!annualEl) return;

        var formatRp = function (val) {
            var sign = val < 0 ? '-' : '';
            var abs = Math.round(Math.abs(val || 0));
            return sign + 'Rp ' + abs.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        var recalc = function () {
            var annual = Math.max(0, parseInt(annualEl.value, 10) || 0);
            var cost = Math.max(0, parseInt(costEl?.value, 10) || 0);
            var net = annual - cost;
            var monthly = annual / 12;

            if (previewAnnual) previewAnnual.textContent = formatRp(annual);
            if (previewCost) previewCost.textContent = formatRp(cost);
            if (previewNet) previewNet.textContent = formatRp(net);
            if (previewPayback) {
                if (cost > 0 && monthly > 0) {
                    previewPayback.textContent = 'Payback: ' + (cost / monthly).toFixed(1).replace('.', ',') + ' bulan';
                } else if (cost > 0) {
                    previewPayback.textContent = 'Biaya: ' + formatRp(cost);
                } else {
                    previewPayback.textContent = 'Tanpa biaya investasi';
                }
            }
        };

        annualEl.addEventListener('input', recalc);
        costEl?.addEventListener('input', recalc);

        // Keep Target Kaizen dropdown automatically synced with Activity's Kategori Kaizen
        var activityCatSelect = document.getElementById('activity-category-select');
        var savingCatSelect = document.getElementById(prefix + '-category');
        if (activityCatSelect && savingCatSelect) {
            activityCatSelect.addEventListener('change', function () {
                var selectedOpt = activityCatSelect.options[activityCatSelect.selectedIndex];
                var mappedKey = selectedOpt ? selectedOpt.getAttribute('data-saving-key') : null;
                if (mappedKey) {
                    savingCatSelect.value = mappedKey;
                }
            });
        }
    })();
</script>
