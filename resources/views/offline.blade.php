@extends('errors.layout')

@section('code', 'Offline')
@section('title', 'Anda sedang offline')
@section('message', 'Tidak ada koneksi internet. Periksa jaringan Anda, lalu coba lagi.')
@section('actions')
    <button type="button" class="btn btn-primary" onclick="location.reload()">Coba lagi</button>
@endsection
