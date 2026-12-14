@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Tidak Diizinkan')
@section('badge_class', 'bg-rose-50 text-rose-600 border border-rose-200')
@section('message')
    @php
        $rawMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
        $isGenericEnglish = $rawMessage === '' || str_contains(strtolower($rawMessage), 'this action is unauthorized');
    @endphp
    {{ $isGenericEnglish ? 'Akun Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.' : $rawMessage }}
@endsection
@section('hint', 'Jika Anda merasa seharusnya memiliki akses, silakan hubungi Admin TPS Portal.')
