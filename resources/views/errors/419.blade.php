@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Formulir Sudah Berakhir')
@section('illustration')
    @include('errors.partials.toyota-mechanic', ['variant' => '419'])
@endsection
@section('message', 'Halaman terlalu lama dibiarkan terbuka sehingga sesi keamanan berakhir. Data belum tersimpan.')
@section('hint', 'Klik tombol Muat Ulang Halaman di bawah, lalu kirim kembali formulir Anda.')
@section('actions')
    <button type="button" onclick="window.location.reload()"
            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm transition">
        Muat Ulang Halaman
    </button>
@endsection
