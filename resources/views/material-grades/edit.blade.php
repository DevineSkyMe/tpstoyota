@extends('layouts.app')

@section('title', 'Edit Nilai — TPS Portal')

@section('content')
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="space-y-1">
            <nav class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-700">Home</a>
                <span class="text-slate-300">/</span>
                <a href="{{ route('workshop-materials.show', [$workshop, $material]) }}" class="text-slate-500 hover:text-slate-700">{{ $material->title }}</a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-900 font-semibold">Edit Nilai</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Edit Nilai</h1>
            <p class="text-xs text-slate-500">{{ $grade->participant?->employee?->name ?? 'Peserta' }} &bull; {{ $material->title }}</p>
        </div>

        <form method="POST" action="{{ route('material-grades.update', [$workshop, $material, $grade]) }}" class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-sm space-y-5">
            @csrf
            @method('PUT')
            @include('material-grades._form', ['gradeModel' => $grade])
        </form>
    </div>
@endsection
