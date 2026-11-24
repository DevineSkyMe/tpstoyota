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

        <form method="POST" action="{{ route('workshop-materials.store', $workshop) }}" class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm space-y-5">
            @csrf
            @include('workshop-materials._form')
        </form>
    </div>
@endsection
