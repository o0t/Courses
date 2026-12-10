@extends('layouts.app')
@section('title', __('Articles'))
@section('link.articles', 'active')
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('Articles')" :subtitle="__('Tips, tutorials and stories written by our students')">
        <x-slot:actions>
            <form method="GET" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="{{ __('Search articles') }}" aria-label="{{ __('Search articles') }}">
                <button class="btn btn-icon" aria-label="{{ __('Search') }}"><i class="bx bx-search"></i></button>
            </form>
            @can('create-articles')
                <a href="{{ route('article.create.get') }}" class="btn btn-primary"><i class="bx bx-edit me-1"></i>{{ __('Write an article') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards">
                @forelse ($Articles as $Article)
                    <div class="col-md-6 col-lg-4">
                        <a href="{{ route('articles.details', $Article->token) }}" class="card card-link card-link-pop h-100">
                            <div class="card-body d-flex flex-column">
                                @if ($Article->courses)
                                    <div class="mb-2"><span class="badge bg-blue-lt">{{ $Article->courses->title }}</span></div>
                                @endif
                                <h3 class="card-title mb-2">{{ $Article->title }}</h3>
                                <div class="text-secondary line-clamp-3 mb-3">{{ strip_tags($Article->article) }}</div>
                                <div class="mt-auto d-flex align-items-center gap-2">
                                    <x-avatar :user="$Article->user" size="xs" />
                                    <span class="small">{{ $Article->user?->first_name }} {{ $Article->user?->last_name }}</span>
                                    <span class="ms-auto text-secondary small">{{ $Article->created_at?->diffForHumans() }}</span>
                                </div>
                            </div>
                        </a>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="empty">
                            <div class="empty-icon"><i class="bx bx-news fs-1"></i></div>
                            <p class="empty-title">{{ __('No articles found') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>
            <div class="mt-4">{{ $Articles->links() }}</div>
        </div>
    </div>
</div>
@endsection
