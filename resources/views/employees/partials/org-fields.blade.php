@php
    $selectedPlantId = old('plant_id', $employee?->plant_id ?? '');
    $selectedDivisionId = old('division_id', $employee?->division_id ?? '');
    $selectedDepartmentId = old('department_id', $employee?->department_id ?? '');
    $newDivisionName = old('new_division_name', '');
    $newDepartmentName = old('new_department_name', '');
    $isNewDivision = $selectedDivisionId === '__new__' || $newDivisionName !== '';
    $isNewDepartment = $selectedDepartmentId === '__new__' || $newDepartmentName !== '';
@endphp

<!-- Section 2: Penempatan & Departemen -->
<div class="space-y-4 pt-2">
    <h3 class="text-xs font-bold uppercase tracking-wider text-blue-600 border-b border-slate-100 pb-2">
        2. Penempatan Pabrik &amp; Organisasi
    </h3>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <!-- Plant -->
        <div class="space-y-1">
            <label class="font-bold text-slate-700">Plant <span class="text-rose-500">*</span></label>
            <select name="plant_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer">
                @if(! $employee)
                    <option value="">Pilih Plant</option>
                @endif
                @foreach($plants as $plant)
                    <option value="{{ $plant->id }}" {{ (string) $selectedPlantId === (string) $plant->id ? 'selected' : '' }}>{{ $plant->name }}</option>
                @endforeach
            </select>
        </div>

        <!-- Division -->
        <div class="space-y-1.5" data-inline-org-field="division">
            <div class="flex items-center justify-between gap-2">
                <label class="font-bold text-slate-700">Divisi <span class="text-rose-500">*</span></label>
                <button type="button" data-org-toggle class="text-[11px] font-bold text-blue-600 hover:text-blue-700 hover:underline transition">
                    {{ $isNewDivision ? 'Pilih yang Ada' : '+ Divisi Baru' }}
                </button>
            </div>
            <select name="division_id" data-org-select {{ $isNewDivision ? '' : 'required' }} class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer {{ $isNewDivision ? 'hidden' : '' }}">
                @if(! $employee)
                    <option value="">Pilih Divisi</option>
                @endif
                @foreach($divisions as $div)
                    <option value="{{ $div->id }}" {{ ! $isNewDivision && (string) $selectedDivisionId === (string) $div->id ? 'selected' : '' }}>{{ $div->name }}</option>
                @endforeach
                <option value="__new__" {{ $isNewDivision ? 'selected' : '' }}>+ Tambah Divisi Baru...</option>
            </select>
            <div data-org-new-wrap class="{{ $isNewDivision ? '' : 'hidden' }} space-y-1">
                <input type="text"
                       name="new_division_name"
                       data-org-new-input
                       value="{{ $newDivisionName }}"
                       {{ $isNewDivision ? 'required' : 'disabled' }}
                       maxlength="100"
                       placeholder="Ketik nama divisi baru (mis. PWPD, OMDD)..."
                       class="w-full px-3 py-2 bg-blue-50/50 border border-blue-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <p class="text-[10px] text-slate-400">Divisi baru otomatis dibuat dan langsung dipasang ke pegawai ini.</p>
            </div>
        </div>

        <!-- Department -->
        <div class="space-y-1.5" data-inline-org-field="department">
            <div class="flex items-center justify-between gap-2">
                <label class="font-bold text-slate-700">Departemen <span class="text-rose-500">*</span></label>
                <button type="button" data-org-toggle class="text-[11px] font-bold text-blue-600 hover:text-blue-700 hover:underline transition">
                    {{ $isNewDepartment ? 'Pilih yang Ada' : '+ Dept Baru' }}
                </button>
            </div>
            <select name="department_id" data-org-select {{ $isNewDepartment ? '' : 'required' }} class="w-full px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl cursor-pointer {{ $isNewDepartment ? 'hidden' : '' }}">
                @if(! $employee)
                    <option value="">Pilih Departemen</option>
                @endif
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" {{ ! $isNewDepartment && (string) $selectedDepartmentId === (string) $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                @endforeach
                <option value="__new__" {{ $isNewDepartment ? 'selected' : '' }}>+ Tambah Departemen Baru...</option>
            </select>
            <div data-org-new-wrap class="{{ $isNewDepartment ? '' : 'hidden' }} space-y-1">
                <input type="text"
                       name="new_department_name"
                       data-org-new-input
                       value="{{ $newDepartmentName }}"
                       {{ $isNewDepartment ? 'required' : 'disabled' }}
                       maxlength="100"
                       placeholder="Ketik nama departemen baru..."
                       class="w-full px-3 py-2 bg-blue-50/50 border border-blue-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <p class="text-[10px] text-slate-400">Departemen baru otomatis dibuat dan langsung dipasang ke pegawai ini.</p>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        document.querySelectorAll('[data-inline-org-field]').forEach(function (container) {
            var fieldType = container.getAttribute('data-inline-org-field');
            var toggleBtn = container.querySelector('[data-org-toggle]');
            var selectEl = container.querySelector('[data-org-select]');
            var newWrap = container.querySelector('[data-org-new-wrap]');
            var newInput = container.querySelector('[data-org-new-input]');
            var addLabel = fieldType === 'division' ? '+ Divisi Baru' : '+ Dept Baru';
            var lastValidValue = selectEl.value && selectEl.value !== '__new__' ? selectEl.value : '';

            function setMode(isNew) {
                if (isNew) {
                    if (selectEl.value && selectEl.value !== '__new__') {
                        lastValidValue = selectEl.value;
                    }
                    selectEl.value = '__new__';
                    selectEl.required = false;
                    selectEl.classList.add('hidden');
                    newWrap.classList.remove('hidden');
                    newInput.disabled = false;
                    newInput.required = true;
                    toggleBtn.textContent = 'Pilih yang Ada';
                    newInput.focus();
                } else {
                    newInput.value = '';
                    newInput.required = false;
                    newInput.disabled = true;
                    newWrap.classList.add('hidden');
                    selectEl.classList.remove('hidden');
                    selectEl.required = true;
                    selectEl.value = lastValidValue || (selectEl.options.length > 0 && selectEl.options[0].value !== '__new__' ? selectEl.options[0].value : '');
                    toggleBtn.textContent = addLabel;
                }
            }

            selectEl.addEventListener('change', function () {
                if (selectEl.value === '__new__') {
                    setMode(true);
                } else {
                    lastValidValue = selectEl.value;
                }
            });

            toggleBtn.addEventListener('click', function () {
                var currentlyNew = !newWrap.classList.contains('hidden');
                setMode(!currentlyNew);
            });
        });
    })();
</script>
