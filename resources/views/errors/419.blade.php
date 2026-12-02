@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi kedaluwarsa')
@section('message', 'Halaman sudah terlalu lama terbuka. Muat ulang halaman lalu coba lagi.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
@endsection
