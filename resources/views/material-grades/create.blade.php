@extends('layouts.app')

@section('title', 'Beri Nilai — TPS Portal')

@section('content')
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="space-y-1">
            <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                <span class="text-slate-300">/</span>
                @if ($workshop->batch)
                    <a href="{{ route('batches.show', $workshop->batch) }}" class="text-slate-500 hover:text-slate-700">{{ $workshop->batch->label }}</a>
                    <span class="text-slate-300">/</span>
                @endif
                <a href="{{ route('workshops.show', $workshop) }}" class="text-slate-500 hover:text-slate-700">{{ $workshop->title }}</a>
                <span class="text-slate-300">/</span>
                <a href="{{ route('workshop-materials.show', [$workshop, $material]) }}" class="text-slate-500 hover:text-slate-700">{{ $material->title }}</a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-900 font-semibold">Beri Nilai</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Beri Nilai Materi</h1>
            <p class="text-xs text-slate-500">OMDD menilai dalam rentang 0,1 - 3,0 (kelipatan 0,1); Admin hanya melihat hasilnya.</p>
        </div>

        <form method="POST" action="{{ route('material-grades.store', [$workshop, $material]) }}" class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm space-y-5">
            @csrf
            @include('material-grades._form')
        </form>
    </div>
@endsection
