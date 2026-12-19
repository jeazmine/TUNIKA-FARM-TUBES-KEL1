@extends('layouts.public')
@section('title', 'Pesanan Saya')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 d-flex flex-column gap-4">
        <h1 class="h2 mb-0">Pesanan Saya</h1>
        @foreach ($orders as $order)
            <div class="card card-body">{{ $order->code }}</div>
        @endforeach
        {{ $orders->links() }}
    </div>
</div>
@endsection
