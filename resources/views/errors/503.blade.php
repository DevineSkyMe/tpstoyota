@extends('errors.layout')

@section('code', '503')
@section('title', 'Portal Sedang Dalam Pemeliharaan')
@section('illustration')
    @include('errors.partials.toyota-mechanic', ['variant' => '503'])
@endsection
@section('message', 'TPS Portal sedang diperbarui sementara agar layanan berjalan lebih baik.')
@section('hint', 'Silakan muat ulang halaman dalam beberapa menit.')
@section('actions')
    <button type="button" onclick="window.location.reload()"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
        Muat Ulang Halaman
    </button>
@endsection
