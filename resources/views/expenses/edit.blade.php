@extends('layouts.app')
@section('title', 'Ubah pengeluaran')

@section('content')
@include('partials.page-head', ['title' => 'Ubah pengeluaran'])
<form method="POST" action="{{ route('expenses.update', $expense) }}" class="card" novalidate style="max-width: 600px">
    @csrf @method('PUT')
    <div class="card-body d-flex flex-column gap-3">
        @include('expenses._fields', ['expense' => $expense])
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn btn-outline-secondary" href="{{ route('expenses.index') }}">Batal</a></div>
    </div>
</form>
@endsection
