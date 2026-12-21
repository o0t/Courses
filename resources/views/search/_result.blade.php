{{-- One search result. Expects $result from SiteSearch. --}}
<a href="{{ $result['url'] }}" class="card card-link card-link-pop h-100 text-reset text-decoration-none">
    <div class="card-body d-flex align-items-center gap-3">
        @if ($result['image'])
            <span class="avatar avatar-lg bg-body-tertiary flex-shrink-0"><img src="{{ $result['image'] }}" alt="" loading="lazy" style="width: 100%; height: 100%; object-fit: contain;"></span>
        @else
            <span class="avatar avatar-md bg-blue-lt flex-shrink-0"><i class="bx {{ $result['icon'] }} fs-2"></i></span>
        @endif
        <div style="min-width: 0">
            <h3 class="card-title mb-1">{{ $result['title'] }}</h3>
            <div class="text-secondary small line-clamp-2">{{ $result['subtitle'] }}</div>
        </div>
    </div>
</a>
