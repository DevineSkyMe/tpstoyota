@php
    $gradeModel = $gradeModel ?? $grade ?? null;
    $scores = [5 => 'Sangat Baik', 4 => 'Baik', 3 => 'Cukup', 2 => 'Kurang', 1 => 'Sangat Kurang'];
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
        <select name="score" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl">
            <option value="">Pilih nilai</option>
            @foreach ($scores as $value => $label)
                <option value="{{ $value }}" {{ (string) old('score', $gradeModel->score ?? '') === (string) $value ? 'selected' : '' }}>
                    {{ $value }} — {{ $label }}
                </option>
            @endforeach
        </select>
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
