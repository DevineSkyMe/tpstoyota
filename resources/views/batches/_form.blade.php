@php
    $model = $model ?? null;
    $statuses = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'ongoing' => 'Ongoing', 'completed' => 'Completed'];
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
