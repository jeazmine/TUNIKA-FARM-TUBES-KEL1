@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif
@php($general = collect($errors->getMessages())->only(['status', 'customer', 'product', 'user', 'qty', 'area'])->flatten())
@if ($general->isNotEmpty())
    <div class="alert alert-danger" role="alert">
        @foreach ($general as $message)
            <div>{{ $message }}</div>
        @endforeach
    </div>
@endif
