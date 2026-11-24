@php
    $name = $name ?? 'participant_id';
    $inputId = $id ?? 'searchable-'.uniqid();
    $options = $options ?? [];
    $selected = $selected ?? null;
    $placeholder = $placeholder ?? 'Cari peserta...';
    $redirectUrl = $redirectUrl ?? null;
    $selectedOption = collect($options)->firstWhere('id', (string) $selected);
@endphp

<div class="relative searchable-select" data-searchable-select
     @if ($redirectUrl) data-redirect-url="{{ $redirectUrl }}" @endif>
    <input type="hidden" name="{{ $name }}" id="{{ $inputId }}-value" data-search-value value="{{ $selected }}">

    <div class="relative">
        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
        </svg>
        <input type="text" data-search-input autocomplete="off"
               value="{{ $selectedOption['label'] ?? '' }}"
               placeholder="{{ $placeholder }}"
               aria-label="{{ $placeholder }}"
               class="w-full pl-9 pr-9 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-300">
        <button type="button" data-search-toggle
                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 rounded-lg"
                aria-label="Buka daftar peserta">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="m6 9 6 6 6-6"/>
            </svg>
        </button>
    </div>

    <div data-search-list class="hidden absolute z-30 mt-1 w-full max-h-60 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-lg divide-y divide-slate-100">
        @forelse ($options as $option)
            <button type="button" data-search-option data-value="{{ $option['id'] }}"
                    class="w-full text-left px-3 py-2 hover:bg-blue-50 focus:bg-blue-50 focus:outline-none transition">
                <span class="block text-xs font-bold text-slate-800" data-option-label>{{ $option['label'] }}</span>
                @if (! empty($option['meta']))
                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $option['meta'] }}</span>
                @endif
            </button>
        @empty
            <p class="px-3 py-3 text-[11px] text-slate-400">Tidak ada peserta yang tersedia.</p>
        @endforelse
    </div>
</div>

@pushOnce('scripts')
<script>
    (function () {
        const normalize = (value) => (value || '').toString().toLocaleLowerCase('id');

        const closeAll = (except) => {
            document.querySelectorAll('[data-searchable-select]').forEach((root) => {
                if (root !== except) {
                    root.querySelector('[data-search-list]')?.classList.add('hidden');
                }
            });
        };

        document.addEventListener('focusin', (event) => {
            const input = event.target.closest('[data-search-input]');
            if (! input) {
                return;
            }
            const root = input.closest('[data-searchable-select]');
            closeAll(root);
            root.querySelector('[data-search-list]')?.classList.remove('hidden');
        });

        document.addEventListener('input', (event) => {
            const input = event.target.closest('[data-search-input]');
            if (! input) {
                return;
            }
            const root = input.closest('[data-searchable-select]');
            const query = normalize(input.value);
            root.querySelectorAll('[data-search-option]').forEach((option) => {
                option.classList.toggle('hidden', ! normalize(option.textContent).includes(query));
            });
        });

        document.addEventListener('click', (event) => {
            const option = event.target.closest('[data-search-option]');
            if (option) {
                const root = option.closest('[data-searchable-select]');
                const hidden = root.querySelector('[data-search-value]');
                hidden.value = option.dataset.value;
                root.querySelector('[data-search-input]').value =
                    option.querySelector('[data-option-label]')?.textContent ?? option.textContent.trim();
                root.querySelector('[data-search-list]')?.classList.add('hidden');
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
                return;
            }

            const toggle = event.target.closest('[data-search-toggle]');
            if (toggle) {
                const root = toggle.closest('[data-searchable-select]');
                const list = root.querySelector('[data-search-list]');
                const willOpen = list.classList.contains('hidden');
                closeAll(root);
                list.classList.toggle('hidden', ! willOpen);
                return;
            }

            if (! event.target.closest('[data-searchable-select]')) {
                closeAll();
            }
        });

        document.addEventListener('change', (event) => {
            const hidden = event.target.closest('[data-search-value]');
            if (! hidden || ! hidden.value) {
                return;
            }
            const root = hidden.closest('[data-searchable-select]');
            const url = root?.dataset.redirectUrl;
            if (url) {
                window.location.href = url.replace('__ID__', encodeURIComponent(hidden.value));
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }
            closeAll();
            event.target.closest('[data-search-input]')?.blur();
        });
    })();
</script>
@endpushOnce
