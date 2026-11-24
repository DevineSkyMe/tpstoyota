@php
    $gradeModel = $gradeModel ?? $grade ?? null;
@endphp

@unless ($gradeModel)
    <div class="space-y-1.5 text-xs">
        <label class="font-bold text-slate-700">Peserta <span class="text-rose-500">*</span></label>
        @include('partials.searchable-select', [
            'name' => 'participant_id',
            'id' => 'grade-participant',
            'options' => $participantOptions ?? [],
            'selected' => old('participant_id'),
            'placeholder' => 'Cari nama atau NIK peserta...',
        ])
        @error('participant_id')
            <p class="text-[11px] font-semibold text-rose-500">{{ $message }}</p>
        @enderror
    </div>
@endunless

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Nilai <span class="text-rose-500">*</span></label>
        <input type="number" name="score" required min="0.1" max="3" step="0.1" inputmode="decimal"
               value="{{ old('score', $gradeModel ? number_format((float) $gradeModel->score, 1, '.', '') : '') }}"
               placeholder="Contoh: 2.5"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
        <p class="text-[11px] text-slate-400">Rentang 0,1 - 3,0 dengan kelipatan 0,1.</p>
        @error('score')
            <p class="text-[11px] font-semibold text-rose-500">{{ $message }}</p>
        @enderror
    </div>

    <div class="space-y-1.5">
        <label class="font-bold text-slate-700">Catatan (opsional)</label>
        <input type="text" name="notes" maxlength="1000" value="{{ old('notes', $gradeModel->notes ?? '') }}"
               placeholder="Contoh: konsisten menerapkan 5R"
               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
    </div>
</div>

<div class="flex items-center justify-end pt-2">
    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#1d63ed] hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition">
        {{ $gradeModel ? 'Simpan Perubahan' : 'Simpan Nilai' }}
    </button>
</div>
