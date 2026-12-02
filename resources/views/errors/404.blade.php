@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman tidak ditemukan')
@section('message', 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
@endsection
