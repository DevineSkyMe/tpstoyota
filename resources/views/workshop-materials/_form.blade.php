@php
    $model = $material ?? null;
@endphp

<div class="space-y-1.5 text-xs">
    <label class="font-bold text-slate-700">Judul Materi <span class="text-rose-500">*</span></label>
    <input type="text" name="title" maxlength="150" required
           value="{{ old('title', $model->title ?? '') }}" placeholder="Contoh: Value Stream Mapping"
           class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
</div>

<div class="space-y-1.5 text-xs">
    <label class="font-bold text-slate-700">Deskripsi</label>
    <textarea name="description" rows="3" maxlength="2000" placeholder="Ringkasan materi dan tujuan pembelajaran..."
              class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">{{ old('description', $model->description ?? '') }}</textarea>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Minggu ke-</label>
        <input type="number" name="week_no" min="1" max="52" value="{{ old('week_no', $model->week_no ?? '') }}"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Urutan Tampil</label>
        <input type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $model->sort_order ?? 0) }}"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
</div>

<div class="space-y-1.5 text-xs">
    <label class="font-bold text-slate-700">Link Materi (opsional)</label>
    <input type="url" name="link_url" maxlength="255" value="{{ old('link_url', $model->link_url ?? '') }}"
           placeholder="https://..."
           class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
</div>

<div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
    <a href="{{ route('workshops.show', $workshop) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">Batal</a>
    <button type="submit" class="px-6 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold shadow-md shadow-violet-500/20 transition">Simpan Materi</button>
</div>
