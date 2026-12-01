@php($wide = $wide ?? false)
<div class="row g-3">
    <div class="{{ $wide ? 'col-md-2' : 'col-sm-6' }}">
        <label class="form-label" for="spent_at">Tanggal</label>
        <input class="form-control @error('spent_at') is-invalid @enderror" type="date" id="spent_at" name="spent_at" max="{{ today()->toDateString() }}" value="{{ old('spent_at', $expense?->spent_at?->toDateString() ?? today()->toDateString()) }}">
        @error('spent_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="{{ $wide ? 'col-md-3' : 'col-sm-6' }}">
        <label class="form-label" for="category">Kategori</label>
        <select class="form-select @error('category') is-invalid @enderror" id="category" name="category">
            <option value="">Pilih kategori…</option>
            @foreach ($categories as $c)
                <option value="{{ $c }}" @selected(old('category', $expense?->category) === $c)>{{ $c }}</option>
            @endforeach
        </select>
        @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="{{ $wide ? 'col-md-4' : 'col-12' }}">
        <label class="form-label" for="description">Keterangan</label>
        <input class="form-control @error('description') is-invalid @enderror" id="description" name="description" maxlength="120" value="{{ old('description', $expense?->description) }}" placeholder="Contoh: Nutrisi AB Mix 10 liter">
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="{{ $wide ? 'col-md-3' : 'col-12' }}">
        <label class="form-label" for="amount">Jumlah (Rp)</label>
        <input class="form-control @error('amount') is-invalid @enderror" id="amount" name="amount" inputmode="numeric" value="{{ old('amount', $expense?->amount) }}" placeholder="Contoh: 420000">
        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
