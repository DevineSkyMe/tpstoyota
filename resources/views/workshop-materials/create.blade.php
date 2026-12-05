@extends('layouts.app')

@section('title', 'Tambah Materi — TPS Portal')

@section('content')
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="space-y-1">
            <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                <span class="text-slate-300">/</span>
                <a href="{{ $workshop->batch ? route('batches.show', $workshop->batch) : route('batches.index') }}" class="text-slate-500 hover:text-slate-700">{{ $workshop->batch?->label ?? 'Batch OMDD' }}</a>
                <span class="text-slate-300">/</span>
                <a href="{{ route('workshops.show', $workshop) }}" class="text-slate-500 hover:text-slate-700">{{ $workshop->title }}</a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-900 font-semibold">Tambah Materi</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Tambah Materi Workshop</h1>
            <p class="text-xs text-slate-500">Setiap materi dapat dinilai secara terpisah untuk setiap peserta.</p>
        </div>

        @if (! empty($availableTangens))
            @php
                $tangen6 = collect($availableTangens)->where('group', '6/12 Tangen')->values();
                $tangen12 = collect($availableTangens)->where('group', '12 Tangen')->values();
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm space-y-3">
                <div>
                    <label for="preset-tangen-select" class="text-xs font-extrabold text-slate-900">Pilih Cepat Materi Tangen</label>
                    <p class="text-[11px] text-slate-400 mt-0.5">Pilih dari dropdown untuk mengisi judul, deskripsi, dan urutan otomatis.</p>
                </div>

                <select id="preset-tangen-select"
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-violet-500/20 cursor-pointer"
                        onchange="var opt=this.options[this.selectedIndex]; if(!opt.value) return; var f=document.getElementById('material-create-form'); f.querySelector('[name=title]').value=opt.dataset.title; f.querySelector('[name=sort_order]').value=opt.dataset.order; f.querySelector('[name=description]').value=opt.dataset.desc;">
                    <option value="">-- Pilih Materi Tangen yang Belum Ada --</option>
                    @if ($tangen6->isNotEmpty())
                        <optgroup label="6/12 Tangen">
                            @foreach ($tangen6 as $item)
                                <option value="{{ $item['tangen'] }}"
                                        data-title="{{ $item['title'] }}"
                                        data-order="{{ $item['tangen'] }}"
                                        data-desc="Materi kurikulum {{ $item['group'] }} TPS.">
                                    {{ $item['title'] }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if ($tangen12->isNotEmpty())
                        <optgroup label="12 Tangen">
                            @foreach ($tangen12 as $item)
                                <option value="{{ $item['tangen'] }}"
                                        data-title="{{ $item['title'] }}"
                                        data-order="{{ $item['tangen'] }}"
                                        data-desc="Materi kurikulum {{ $item['group'] }} TPS.">
                                    {{ $item['title'] }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
            </div>
        @endif

        <form id="material-create-form" method="POST" action="{{ route('workshop-materials.store', $workshop) }}" class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm space-y-5">
            @csrf
            @include('workshop-materials._form')
        </form>
    </div>
@endsection
