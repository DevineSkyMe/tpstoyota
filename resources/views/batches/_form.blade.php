@php
    $model = $model ?? null;
    $statuses = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'ongoing' => 'Ongoing', 'completed' => 'Completed'];
    $fromLevels = array_slice(\App\Models\Employee::TPS_LEVELS, 0, -1);
    $targetLevels = array_slice(\App\Models\Employee::TPS_LEVELS, 1);
    $selectedFrom = old('from_tps_level', $model->from_tps_level ?? '');
    $selectedTarget = old('target_tps_level', $model->target_tps_level ?? '');
    $progressions = \App\Models\Batch::levelProgressions();
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Nama Batch <span class="text-rose-500">*</span></label>
        <input type="text" name="name" maxlength="100" required
               value="{{ old('name', $model->name ?? '') }}" placeholder="Contoh: Batch 1"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Tahun <span class="text-rose-500">*</span></label>
        <input type="number" name="year" min="2000" max="2100" required
               value="{{ old('year', $model->year ?? date('Y')) }}"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
</div>

{{-- Jalur Kenaikan Level TPS: KP1 -> Advance -> KP3 -> KP4 --}}
<div class="rounded-2xl border border-blue-100 bg-blue-50/50 p-4 space-y-3 text-xs">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <p class="font-bold text-slate-800">Jalur Level TPS (Dari &rarr; Menuju)</p>
            <p class="text-[11px] text-slate-500">Urutan resmi: <span class="font-semibold text-slate-700">KP1 &rarr; Advance &rarr; KP3 &rarr; KP4</span>. Memudahkan filter pencarian &amp; kontrol penambahan peserta.</p>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Pilih cepat jalur level TPS">
        <button type="button" data-level-preset data-from="" data-to=""
                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold border transition cursor-pointer {{ $selectedFrom === '' && $selectedTarget === '' ? 'bg-[#1d63ed] text-white border-[#1d63ed]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Semua Level
        </button>
        @foreach ($progressions as $step)
            @php($isSelectedStep = $selectedFrom === $step['from'] && $selectedTarget === $step['to'])
            <button type="button" data-level-preset data-from="{{ $step['from'] }}" data-to="{{ $step['to'] }}"
                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold border transition cursor-pointer {{ $isSelectedStep ? 'bg-[#1d63ed] text-white border-[#1d63ed]' : 'bg-white text-slate-700 border-slate-200 hover:bg-blue-50' }}">
                {{ $step['label'] }}
            </button>
        @endforeach
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div class="space-y-1.5">
            <label for="batch-from-tps-level" class="font-bold text-slate-700">Dari Level (Asal Peserta)</label>
            <select id="batch-from-tps-level" name="from_tps_level" class="w-full px-3 py-2.5 bg-white border border-slate-200/90 rounded-xl">
                <option value="">Semua Level (Tanpa Filter)</option>
                @foreach ($fromLevels as $level)
                    <option value="{{ $level }}" {{ $selectedFrom === $level ? 'selected' : '' }}>{{ $level }}</option>
                @endforeach
            </select>
            @error('from_tps_level')
                <p class="text-[11px] font-semibold text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="batch-target-tps-level" class="font-bold text-slate-700">Menuju Level (Target Batch)</label>
            <select id="batch-target-tps-level" name="target_tps_level" class="w-full px-3 py-2.5 bg-white border border-slate-200/90 rounded-xl">
                <option value="">Belum ditentukan</option>
                @foreach ($targetLevels as $level)
                    <option value="{{ $level }}" {{ $selectedTarget === $level ? 'selected' : '' }}>{{ $level }}</option>
                @endforeach
            </select>
            @error('target_tps_level')
                <p class="text-[11px] font-semibold text-rose-500">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
    (function () {
        const fromSelect = document.getElementById('batch-from-tps-level');
        const targetSelect = document.getElementById('batch-target-tps-level');
        const presets = Array.from(document.querySelectorAll('[data-level-preset]'));
        const nextLevelMap = {
            KP1: 'Advance',
            Advance: 'KP3',
            KP3: 'KP4',
        };
        const levelOrder = { KP1: 0, Advance: 1, KP3: 2, KP4: 3 };

        if (!fromSelect || !targetSelect) {
            return;
        }

        const syncUI = () => {
            const from = fromSelect.value;
            const target = targetSelect.value;

            Array.from(targetSelect.options).forEach((option) => {
                if (!option.value || !from) {
                    option.disabled = false;
                    return;
                }
                option.disabled = (levelOrder[option.value] ?? 99) <= (levelOrder[from] ?? 99);
            });

            presets.forEach((btn) => {
                const active = btn.dataset.from === from && btn.dataset.to === target;
                btn.classList.toggle('bg-[#1d63ed]', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('border-[#1d63ed]', active);
                btn.classList.toggle('bg-white', !active);
                btn.classList.toggle('text-slate-700', !active);
                btn.classList.toggle('border-slate-200', !active);
            });
        };

        fromSelect.addEventListener('change', () => {
            const from = fromSelect.value;
            if (!from) {
                targetSelect.value = '';
            } else if (!targetSelect.value || (levelOrder[targetSelect.value] ?? 99) <= (levelOrder[from] ?? 99)) {
                targetSelect.value = nextLevelMap[from] || '';
            }
            syncUI();
        });

        targetSelect.addEventListener('change', syncUI);

        presets.forEach((btn) => {
            btn.addEventListener('click', () => {
                fromSelect.value = btn.dataset.from || '';
                targetSelect.value = btn.dataset.to || '';
                syncUI();
            });
        });

        syncUI();
    })();
</script>
@endpushOnce

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Lokasi Training</label>
        <input type="text" name="location" maxlength="150"
               value="{{ old('location', $model->location ?? '') }}"
               placeholder="Contoh: Toyota Learning Center (TLC) Karawang"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Kuota Peserta</label>
        <input type="number" name="quota" min="1" max="500"
               value="{{ old('quota', $model->quota ?? '') }}"
               placeholder="Kosongkan bila tidak dibatasi"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Mulai <span class="text-rose-500">*</span></label>
        <input type="date" name="start_date" required
               value="{{ old('start_date', $model?->start_date?->format('Y-m-d') ?? now()->toDateString()) }}"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Sampai <span class="text-rose-500">*</span></label>
        <input type="date" name="end_date" required
               value="{{ old('end_date', $model?->end_date?->format('Y-m-d') ?? now()->addWeeks(2)->toDateString()) }}"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
</div>
<p class="-mt-2 text-[11px] text-slate-400">Periode, lokasi, dan kuota berlaku untuk seluruh workshop dalam batch ini.</p>

<div class="space-y-1.5 text-xs">
    <label class="font-bold text-slate-700">Deskripsi</label>
    <textarea name="description" rows="3" maxlength="1000" placeholder="Tujuan atau fokus batch ini..."
              class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">{{ old('description', $model->description ?? '') }}</textarea>
</div>

<div class="space-y-1.5 text-xs">
    <label class="font-bold text-slate-700">Status <span class="text-rose-500">*</span></label>
    <select name="status" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
        @foreach ($statuses as $value => $label)
            <option value="{{ $value }}" {{ old('status', $model->status ?? 'draft') === $value ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</div>

<div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
    <a href="{{ route('batches.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">Batal</a>
    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">Simpan Batch</button>
</div>
