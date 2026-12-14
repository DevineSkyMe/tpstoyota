@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Gangguan pada Sistem')
@section('illustration')
    @include('errors.partials.toyota-mechanic', ['variant' => '500'])
@endsection
@section('message', 'Maaf, permintaan Anda belum dapat diproses karena terjadi kendala di server. Tim mekanik kami siap menanganinya.')
@section('hint', 'Silakan coba beberapa saat lagi. Jika masih berulang, laporkan ke Admin TPS Portal.')
