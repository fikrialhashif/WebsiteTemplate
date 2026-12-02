@extends('errors.layout')

@section('code', '503')
@section('title', 'Sistem sedang maintenance')
@section('message', 'Kami sedang melakukan pemeliharaan. Coba lagi beberapa saat.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary">Muat ulang</a>
    <a href="{{ route('login') }}" class="btn btn-outline">Masuk (superadmin)</a>
@endsection
