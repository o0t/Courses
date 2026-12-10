@extends('layouts.app')
@section('title', $Article->title)
@section('link.articles', 'active')
@section('content')
<div class="page-wrapper">
    <x-page-header :pretitle="__('Articles')" :title="$Article->title" />

    <div class="page-body">
        <div class="container-xl">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <div class="card">
                        <div class="card-body border-bottom d-flex align-items-center gap-3">
                            <x-avatar :user="$Article->user" size="md" />
                            <div>
                                <div class="fw-medium">{{ $Article->user?->first_name }} {{ $Article->user?->last_name }}</div>
                                <div class="text-secondary small">{{ $Article->created_at?->format('M j, Y') }} · {{ __(':count views', ['count' => number_format($Article->views)]) }}</div>
                            </div>
                            @if ($Article->courses)
                                <a href="{{ route('course.view', $Article->courses->url) }}" class="badge bg-blue-lt ms-auto">{{ $Article->courses->title }}</a>
                            @endif
                        </div>
                        @if ($Article->image && $Article->image !== 'articles.png')
                            <img src="{{ \App\Models\Articles::imageUrl($Article->image) }}" class="card-img-top" style="max-height: 420px; object-fit: cover;" alt="">
                        @endif
                        <div class="card-body markdown fs-3 lh-lg">
                            {!! clean($Article->article) !!}
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('articles.home') }}" class="btn btn-ghost-secondary"><i class="bx bx-arrow-back me-1"></i>{{ __('All articles') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
