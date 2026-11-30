@extends(auth()->check() ? 'layouts.app' : 'layouts.public')
@section('title', 'Akses ditolak')

@section('content')
<div class="card card-body" style="max-width: 560px">
    <h1 class="h3">Akses ditolak</h1>
    <p class="text-muted">{{ $exception->getMessage() ?: 'Kamu tidak punya izin untuk membuka halaman ini.' }}</p>
    <div><a class="btn btn-primary" href="{{ auth()->check() ? route('dashboard') : route('catalog') }}">Kembali</a></div>
</div>
@endsection
