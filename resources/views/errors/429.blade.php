@extends('layouts.public')
@section('title', 'Terlalu banyak percobaan')

@section('content')
<div class="card card-body" style="max-width: 560px">
    <h1 class="h3">Terlalu banyak percobaan</h1>
    <p class="text-muted">Tunggu sekitar satu menit, lalu coba lagi.</p>
    <div><a class="btn btn-primary" href="{{ url()->previous() }}">Kembali</a></div>
</div>
@endsection
