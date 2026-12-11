@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu Banyak Permintaan')
@section('illustration')
    @include('errors.partials.toyota-mechanic', ['variant' => '429'])
@endsection
@section('message', 'Anda melakukan terlalu banyak permintaan dalam waktu singkat. Demi keamanan, akses ditahan sementara.')
@section('hint', 'Tunggu beberapa detik lalu coba kembali.')
