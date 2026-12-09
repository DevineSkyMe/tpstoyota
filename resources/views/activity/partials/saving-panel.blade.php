@php
    $embedded = (bool) ($embedded ?? false);
    $saving = $activity->kaizenSaving;
    $savingLocked = $saving && $saving->isVerified() && ! $isAdmin;
    $payback = $saving?->paybackMonths();
    $displayAnnualSaving = (int) ($saving?->annualized_saving ?: ($saving?->target_annual_saving ?? 0));
    $defaultCategoryKey = \App\Models\KaizenSaving::keyFromActivityCategory($activity->category);
    $selectedSavingCategory = old('saving_category', $saving?->saving_category ?? $defaultCategoryKey);
    $savingFieldErrors = $errors->hasAny([
        'saving_category',
        'target_annual_saving',
        'implementation_cost',
        'calculation_basis',
        'evidence',
    ]);
    $verifyFieldErrors = $errors->has('verifier_note');
@endphp

<section id="kaizen-saving-panel" class="{{ $embedded ? 'pt-5 border-t border-slate-100 space-y-4' : 'bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden' }}">
    {{-- Header --}}
    <div class="{{ $embedded ? 'flex flex-wrap items-center justify-between gap-3' : 'px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3' }}">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/70 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Kaizen Cost Saving &amp; Verifikasi</h3>
                <p class="text-[11px] text-slate-500">
                    Ringkasan target estimasi, biaya investasi, dan realisasi penghematan tahunan.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($saving)
                <span class="px-3 py-1 rounded-full border text-[11px] font-bold {{ $saving->statusBadgeClass() }}">
                    {{ $saving->statusLabel() }}
                </span>
            @else
                <span class="px-3 py-1 rounded-full border border-slate-200 bg-slate-50 text-slate-500 text-[11px] font-bold">
                    Belum Ada Data Saving
                </span>
            @endif

            @if ($canSubmit && ! $savingLocked)
                <button type="button"
                        id="ks-toggle-form-btn"
                        aria-expanded="{{ $savingFieldErrors ? 'true' : 'false' }}"
                        aria-controls="ks-claim-form-wrap"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                    <svg id="ks-toggle-form-icon" class="w-3.5 h-3.5 transition-transform duration-200 {{ $savingFieldErrors ? 'rotate-45' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                    <span id="ks-toggle-form-label"
                          data-label-open="{{ $saving ? 'Ubah / Ajukan Saving' : 'Input Kaizen Saving' }}"
                          data-label-close="Tutup Form">
                        {{ $savingFieldErrors ? 'Tutup Form' : ($saving ? 'Ubah / Ajukan Saving' : 'Input Kaizen Saving') }}
                    </span>
                </button>
            @endif

            @if ($isAdmin && $saving)
                <button type="button"
                        id="ks-toggle-verify-btn"
                        aria-expanded="{{ $verifyFieldErrors ? 'true' : 'false' }}"
                        aria-controls="ks-verify-form-wrap"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                    <svg class="w-3.5 h-3.5 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/>
                    </svg>
                    <span id="ks-toggle-verify-label"
                          data-label-open="Verifikasi Admin"
                          data-label-close="Tutup Verifikasi">
                        {{ $verifyFieldErrors ? 'Tutup Verifikasi' : 'Verifikasi Admin' }}
                    </span>
                </button>
            @endif
        </div>
    </div>

    <div class="{{ $embedded ? 'space-y-4' : 'p-6 space-y-5' }}">
        {{-- 3 Summary KPI Tiles --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="rounded-xl bg-emerald-50/60 border border-emerald-200/80 p-3.5">
                <p class="text-[10px] uppercase font-bold tracking-wider text-emerald-700">Saving / Tahun</p>
                <p id="ks-preview-annual" class="text-sm font-black text-emerald-700 mt-1">
                    {{ \App\Models\KaizenSaving::formatRupiah($displayAnnualSaving) }}
                </p>
                <p class="text-[10px] text-emerald-600/80 mt-0.5">{{ $saving ? $saving->categoryLabel() : (\App\Models\KaizenSaving::CATEGORIES[$defaultCategoryKey] ?? $activity->category) }}</p>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3.5">
                <p class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Biaya Investasi</p>
                <p id="ks-preview-cost" class="text-sm font-black text-slate-800 mt-1">
                    {{ \App\Models\KaizenSaving::formatRupiah($saving?->implementation_cost ?? 0) }}
                </p>
                <p class="text-[10px] text-slate-400 mt-0.5">Biaya implementasi awal</p>
            </div>
            <div class="rounded-xl bg-indigo-50/50 border border-indigo-200/70 p-3.5">
                <p class="text-[10px] uppercase font-bold tracking-wider text-indigo-700">Net Saving Thn ke-1</p>
                <p id="ks-preview-net" class="text-sm font-black text-indigo-700 mt-1">
                    {{ \App\Models\KaizenSaving::formatRupiah($saving?->net_saving ?? 0) }}
                </p>
                <p id="ks-preview-payback" class="text-[10px] text-slate-500 mt-0.5">
                    @if ($payback !== null)
                        Payback: {{ number_format($payback, 1, ',', '.') }} bulan
                    @elseif (($saving?->implementation_cost ?? 0) > 0)
                        Biaya: {{ \App\Models\KaizenSaving::formatRupiah($saving->implementation_cost) }}
                    @else
                        Tanpa biaya investasi
                    @endif
                </p>
            </div>
        </div>

        {{-- Verifier Note Banner --}}
        @if ($saving && ($saving->verifier_note || $saving->verified_at))
            <div class="rounded-xl border px-4 py-3 text-xs {{ $saving->isVerified() ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-rose-50/80 border-rose-200 text-rose-900' }}">
                <p class="font-bold">
                    {{ $saving->isVerified() ? 'Terverifikasi (ACC)' : 'Catatan Revisi Verifikator' }}
                    @if ($saving->verifier)
                        <span class="font-normal opacity-80">oleh {{ $saving->verifier->display_name }} &bull; {{ $saving->verified_at?->format('d M Y H:i') }}</span>
                    @endif
                </p>
                @if ($saving->verifier_note)
                    <p class="mt-1 leading-relaxed">{{ $saving->verifier_note }}</p>
                @endif
            </div>
        @endif

        {{-- Existing Evidence Link --}}
        @if ($saving?->evidence_url)
            <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 border border-slate-200/80 px-4 py-2.5 text-xs">
                <span class="text-slate-600 font-medium">Lampiran bukti perhitungan / A3 tersedia.</span>
                <a href="{{ $saving->evidence_url }}" target="_blank" class="inline-flex items-center gap-1.5 font-bold text-blue-600 hover:underline shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Lihat Lampiran
                </a>
            </div>
        @endif

        {{-- Collapsible Claim / Update Form (Hidden by default until button clicked) --}}
        @if ($canSubmit && ! $savingLocked)
            <div id="ks-claim-form-wrap" class="{{ $savingFieldErrors ? '' : 'hidden' }} pt-4 border-t border-slate-100">
                <form method="POST" action="{{ route('activity.saving.upsert', $activity->id) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Target Kaizen <span class="text-rose-500">*</span></label>
                            <select name="saving_category" id="ks-category" required
                                    class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl font-medium cursor-pointer focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                @foreach (\App\Models\KaizenSaving::CATEGORIES as $key => $label)
                                    <option value="{{ $key }}" {{ $selectedSavingCategory === $key ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Target / Realisasi Saving / Tahun (Rp)</label>
                            <input type="number" name="target_annual_saving" id="ks-annual" min="0" step="1000"
                                   value="{{ old('target_annual_saving', $displayAnnualSaving) }}"
                                   placeholder="Contoh: 24000000"
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        </div>

                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Biaya Investasi (Rp)</label>
                            <input type="number" name="implementation_cost" id="ks-cost" min="0" step="1000"
                                   value="{{ old('implementation_cost', $saving?->implementation_cost ?? 0) }}"
                                   placeholder="0"
                                   class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl font-semibold focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Tema Activity</label>
                            <textarea name="calculation_basis" rows="2" maxlength="2000"
                                      placeholder="Mis. Pengurangan cycle time 12 detik/unit × 250 unit/hari × rate Rp 45.000/jam..."
                                      class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">{{ old('calculation_basis', $saving?->calculation_basis) }}</textarea>
                        </div>
                        <div class="space-y-1">
                            <label class="font-bold text-slate-700">Lampiran Bukti Perhitungan / A3 (opsional)</label>
                            <input type="file" name="evidence" accept=".jpg,.jpeg,.png,.webp,.pdf,.xls,.xlsx,.doc,.docx"
                                   class="w-full px-2.5 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-[11px] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-emerald-50 file:text-emerald-700 file:text-[10px] file:font-bold">
                            @error('evidence')
                                <p class="text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p class="text-[10px] text-slate-400">PDF, Excel, Word, atau Foto (maks. 5 MB).</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <p class="text-[11px] text-slate-400">
                            Net Saving dihitung otomatis dari <strong>Saving / Tahun</strong> dikurangi <strong>Biaya Investasi</strong>.
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit" name="submit_action" value="draft"
                                    class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                                Simpan Estimasi
                            </button>
                            <button type="submit" name="submit_action" value="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm shadow-emerald-500/20 transition">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 13l4 4L19 7"/></svg>
                                Ajukan Verifikasi Saving
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        @elseif ($savingLocked)
            <p class="text-[11px] text-emerald-700 font-medium pt-1">
                Data Kaizen Saving telah diverifikasi (ACC) dan terkunci. Hubungi Admin jika dibutuhkan penyesuaian.
            </p>
        @endif

        {{-- Collapsible Admin Verification Controls --}}
        @if ($isAdmin && $saving)
            <div id="ks-verify-form-wrap" class="{{ $verifyFieldErrors ? '' : 'hidden' }} rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-extrabold text-slate-900">Keputusan Verifikasi Admin</p>
                    @if ($saving->submitted_at)
                        <span class="text-[10px] text-slate-400">
                            Diajukan {{ $saving->submitter?->display_name ?? '-' }} &bull; {{ $saving->submitted_at->format('d M Y H:i') }}
                        </span>
                    @endif
                </div>

                <form method="POST" action="{{ route('activity.saving.verify', $activity->id) }}" class="space-y-2.5">
                    @csrf
                    @method('PATCH')
                    <textarea name="verifier_note" rows="2" maxlength="1000"
                              placeholder="Catatan verifikasi (wajib diisi jika meminta revisi perhitungan)..."
                              class="w-full px-3 py-2 bg-white border border-slate-200/90 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20">{{ old('verifier_note', $saving->verifier_note) }}</textarea>
                    @error('verifier_note')
                        <p class="text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" name="decision" value="verified"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                            ACC / Verifikasi Saving
                        </button>
                        <button type="submit" name="decision" value="revision"
                                class="px-4 py-2 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-bold transition">
                            Minta Revisi
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</section>

<script>
    (function () {
        var toggleFormBtn = document.getElementById('ks-toggle-form-btn');
        var claimFormWrap = document.getElementById('ks-claim-form-wrap');
        var toggleFormIcon = document.getElementById('ks-toggle-form-icon');
        var toggleFormLabel = document.getElementById('ks-toggle-form-label');

        if (toggleFormBtn && claimFormWrap) {
            toggleFormBtn.addEventListener('click', function () {
                var isHidden = claimFormWrap.classList.toggle('hidden');
                var expanded = !isHidden;
                toggleFormBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                if (toggleFormIcon) {
                    toggleFormIcon.classList.toggle('rotate-45', expanded);
                }
                if (toggleFormLabel) {
                    toggleFormLabel.textContent = expanded
                        ? toggleFormLabel.getAttribute('data-label-close')
                        : toggleFormLabel.getAttribute('data-label-open');
                }
            });
        }

        var toggleVerifyBtn = document.getElementById('ks-toggle-verify-btn');
        var verifyFormWrap = document.getElementById('ks-verify-form-wrap');
        var toggleVerifyLabel = document.getElementById('ks-toggle-verify-label');

        if (toggleVerifyBtn && verifyFormWrap) {
            toggleVerifyBtn.addEventListener('click', function () {
                var isHidden = verifyFormWrap.classList.toggle('hidden');
                var expanded = !isHidden;
                toggleVerifyBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                if (toggleVerifyLabel) {
                    toggleVerifyLabel.textContent = expanded
                        ? toggleVerifyLabel.getAttribute('data-label-close')
                        : toggleVerifyLabel.getAttribute('data-label-open');
                }
            });
        }

        var annualEl = document.getElementById('ks-annual');
        var costEl = document.getElementById('ks-cost');
        var previewAnnual = document.getElementById('ks-preview-annual');
        var previewCost = document.getElementById('ks-preview-cost');
        var previewNet = document.getElementById('ks-preview-net');
        var previewPayback = document.getElementById('ks-preview-payback');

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
    })();
</script>
