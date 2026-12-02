@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu banyak permintaan')
@section('message', 'Anda mengirim terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.')
@section('actions')
    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
@endsection
