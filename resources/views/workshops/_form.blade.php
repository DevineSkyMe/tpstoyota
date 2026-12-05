@php
    $model = $workshop ?? null;
    $cancelBatch = $fixedBatch ?? $model?->batch ?? null;
    $lockedBatch = $cancelBatch;
    $statuses = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'ongoing' => 'Ongoing', 'completed' => 'Completed'];
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
    <div class="space-y-1.5 sm:col-span-2">
        <label class="font-bold text-slate-700">Batch OMDD <span class="text-rose-500">*</span></label>
        @if ($lockedBatch)
            <input type="hidden" name="batch_id" value="{{ $lockedBatch->id }}">
            <div class="w-full px-3 py-2.5 bg-blue-50 border border-blue-200 rounded-xl text-blue-800 font-bold">
                {{ $lockedBatch->label }} — {{ ucfirst($lockedBatch->status) }}
            </div>
        @else
            <select name="batch_id" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
                <option value="">Pilih batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}" {{ (string) old('batch_id', $model->batch_id ?? request('batch_id', '')) === (string) $batch->id ? 'selected' : '' }}>
                        {{ $batch->label }} — {{ $batch->status }}
                    </option>
                @endforeach
            </select>
        @endif
        <p class="text-[11px] text-slate-400">Tahun, lokasi, kuota, dan peserta workshop mengikuti batch yang dipilih.</p>
    </div>
</div>

<div class="space-y-1.5 text-xs">
    <label class="font-bold text-slate-700">Judul Workshop <span class="text-rose-500">*</span></label>
    <input type="text" name="title" maxlength="150" required
           value="{{ old('title', $model->title ?? '') }}"
           placeholder="Contoh: TPS-G Batch 1 — OMDD Key Person Development"
           class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
</div>

<div class="space-y-1.5 text-xs">
    <label class="font-bold text-slate-700">Status <span class="text-rose-500">*</span></label>
    <select name="status" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
        @foreach ($statuses as $value => $label)
            <option value="{{ $value }}" {{ old('status', $model->status ?? 'scheduled') === $value ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Tanggal Mulai <span class="text-rose-500">*</span></label>
        <input type="date" name="start_date" required
               value="{{ old('start_date', $model?->start_date?->format('Y-m-d') ?? now()->addWeek()->toDateString()) }}"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>

    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Tanggal Selesai <span class="text-rose-500">*</span></label>
        <input type="date" name="end_date" required
               value="{{ old('end_date', $model?->end_date?->format('Y-m-d') ?? now()->addWeek()->addDays(5)->toDateString()) }}"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
</div>

@unless ($model)
    @php
        $selectedPackage = old('material_package', '6_tangen');
    @endphp
    <div class="space-y-2.5 text-xs pt-2 border-t border-slate-100">
        <div>
            <label class="font-bold text-slate-700">Paket Materi Tangen (Otomatis)</label>
            <p class="text-[11px] text-slate-400 mt-0.5">Pilih paket kurikulum TPS untuk langsung mengisi daftar materi workshop saat dibuat.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <label class="relative flex flex-col gap-1.5 p-3.5 rounded-xl border cursor-pointer transition hover:border-blue-300 {{ $selectedPackage === '6_tangen' ? 'border-blue-500 bg-blue-50/50 ring-1 ring-blue-500/30' : 'border-slate-200 bg-slate-50/50' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-extrabold text-slate-900">6/12 Tangen</span>
                    <input type="radio" name="material_package" value="6_tangen" {{ $selectedPackage === '6_tangen' ? 'checked' : '' }} class="accent-blue-600">
                </div>
                <p class="text-[10px] text-slate-500 leading-relaxed">
                    6 materi dasar: Tangen 1 (Basic Concept TPS), 2 (JIT), 3 (Jidouka), 4 (Standardized Work), 5 (MIFC), 8 (Kanban Concept).
                </p>
            </label>

            <label class="relative flex flex-col gap-1.5 p-3.5 rounded-xl border cursor-pointer transition hover:border-violet-300 {{ $selectedPackage === '12_tangen' ? 'border-violet-500 bg-violet-50/50 ring-1 ring-violet-500/30' : 'border-slate-200 bg-slate-50/50' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-extrabold text-slate-900">12 Tangen Lengkap</span>
                    <input type="radio" name="material_package" value="12_tangen" {{ $selectedPackage === '12_tangen' ? 'checked' : '' }} class="accent-violet-600">
                </div>
                <p class="text-[10px] text-slate-500 leading-relaxed">
                    Semua 12 materi: 6/12 Tangen + Tangen 6 (Shoujinka), 7 (Problem Solving), 9 (JIT Logistic), 10 (SPP), 11 (Line Capacity), 12 (Layout Concept).
                </p>
            </label>

            <label class="relative flex flex-col gap-1.5 p-3.5 rounded-xl border cursor-pointer transition hover:border-slate-300 {{ $selectedPackage === 'none' ? 'border-slate-500 bg-slate-100/70' : 'border-slate-200 bg-slate-50/50' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-extrabold text-slate-900">Kosong (Manual)</span>
                    <input type="radio" name="material_package" value="none" {{ $selectedPackage === 'none' ? 'checked' : '' }} class="accent-slate-700">
                </div>
                <p class="text-[10px] text-slate-500 leading-relaxed">
                    Buat workshop tanpa materi awal. Anda tetap bisa memuat paket Tangen atau menambah materi manual nanti.
                </p>
            </label>
        </div>
    </div>
@endunless

<div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
    <a href="{{ $cancelBatch ? route('batches.show', $cancelBatch) : route('batches.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">Batal</a>
    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
        Simpan Workshop
    </button>
</div>
