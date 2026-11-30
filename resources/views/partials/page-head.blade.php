<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        @isset($sub) <div class="small text-muted mb-1">{{ $sub }}</div> @endisset
        <h1 class="h3 mb-0">{{ $title }}</h1>
    </div>
    @isset($actions) <div class="d-flex flex-wrap gap-2">{!! $actions !!}</div> @endisset
</div>
