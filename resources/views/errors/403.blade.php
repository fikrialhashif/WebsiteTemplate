@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses ditolak')
@section('message', 'Anda tidak memiliki izin untuk membuka halaman ini.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
@endsection
