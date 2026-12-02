@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi kesalahan')
@section('message', 'Terjadi kesalahan pada server. Silakan coba lagi beberapa saat.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
@endsection
