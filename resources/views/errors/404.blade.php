@extends('layouts.public')
@section('title', 'Halaman tidak ditemukan')

@section('content')
<div class="card card-body" style="max-width: 560px">
    <h1 class="h3">Halaman tidak ditemukan</h1>
    <p class="text-muted">Alamat yang kamu buka tidak ada atau sudah tidak berlaku.</p>
    <div><a class="btn btn-primary" href="{{ route('catalog') }}">Ke halaman utama</a></div>
</div>
@endsection
