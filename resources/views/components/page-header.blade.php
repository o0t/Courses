@props(['title', 'pretitle' => null, 'subtitle' => null])
<div class="page-header d-print-none" data-bs-theme="dark">
    <div class="container-xl">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-md">
                @if ($pretitle)
                    <div class="page-pretitle" style="color: rgba(255,255,255,.6)">{{ $pretitle }}</div>
                @endif
                <h2 class="page-title text-white">{{ $title }}</h2>
                @if ($subtitle)
                    <div class="mt-1" style="color: rgba(255,255,255,.7)">{{ $subtitle }}</div>
                @endif
            </div>
            @isset($actions)
                <div class="col-12 col-md-auto d-flex flex-wrap gap-2 align-items-center">{{ $actions }}</div>
            @endisset
        </div>
    </div>
</div>
