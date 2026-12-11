@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman atau Data Tidak Ditemukan')
@section('illustration')
    @include('errors.partials.toyota-mechanic', ['variant' => '404'])
@endsection
@section('message')
    @php
        $rawMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
        $isTechnical = $rawMessage === ''
            || str_contains($rawMessage, 'No query results')
            || str_contains($rawMessage, 'The route')
            || str_contains($rawMessage, 'could not be found');
    @endphp
    {{ $isTechnical ? 'Halaman atau data yang Anda cari tidak ditemukan. Kemungkinan data sudah dihapus atau tautan yang dibuka sudah tidak berlaku.' : $rawMessage }}
@endsection
@section('hint', 'Silakan kembali ke halaman sebelumnya atau pilih menu dari halaman utama.')
