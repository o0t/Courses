@extends('layouts.app')
@section('title', $search === '' ? __('Search') : __('Search results for “:search”', ['search' => $search]))
@section('content')
@php($types = \App\Services\SiteSearch::TYPES)
<div class="page-wrapper">
    <div class="page-header d-print-none" data-bs-theme="dark">
        <div class="container-xl">
            <h1 class="page-title text-white mb-3">{{ __('Search') }}</h1>
            @include('layouts.__search', ['large' => true])
            @if ($isSearching)
                <div class="mt-3" style="color: rgba(255,255,255,.7)" role="status">
                    {{ trans_choice('{0} No results for “:search”|{1} :count result for “:search”|[2,*] :count results for “:search”', $total, ['search' => $search]) }}
                </div>
            @endif
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            @if ($total > 0)
                <ul class="nav nav-pills mb-4 gap-1">
                    <li class="nav-item"><a href="{{ route('search', ['q' => $search]) }}" @class(['nav-link', 'active' => ! $type])>{{ __('All') }} <span class="badge bg-secondary-lt ms-2">{{ $total }}</span></a></li>
                    @foreach ($types as $key => $details)
                        @if ($counts[$key] > 0 || $type === $key)
                            <li class="nav-item"><a href="{{ route('search', ['q' => $search, 'type' => $key]) }}" @class(['nav-link', 'active' => $type === $key])><i class="bx {{ $details['icon'] }} me-1"></i>{{ __($details['label']) }} <span class="badge bg-secondary-lt ms-2">{{ $counts[$key] }}</span></a></li>
                        @endif
                    @endforeach
                </ul>

                @if ($results)
                    <div class="row row-cards">
                        @forelse ($results as $result)
                            <div class="col-md-6 col-lg-4">@include('search._result')</div>
                        @empty
                            <div class="col-12 text-secondary">{{ __('No results found') }}</div>
                        @endforelse
                    </div>
                    <div class="mt-4">{{ $results->links() }}</div>
                @endif

                @foreach ($sections as $key => $items)
                    <section class="mb-5">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 class="mb-0"><i class="bx {{ $types[$key]['icon'] }} me-1 text-primary"></i>{{ __($types[$key]['label']) }}</h2>
                            @if ($counts[$key] > $items->count())
                                <a href="{{ route('search', ['q' => $search, 'type' => $key]) }}" class="btn btn-ghost-primary">{{ __('View all') }} ({{ $counts[$key] }})</a>
                            @endif
                        </div>
                        <div class="row row-cards">
                            @foreach ($items as $result)
                                <div class="col-md-6 col-lg-4">@include('search._result')</div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @else
                @if ($isSearching)
                    <div class="empty py-4">
                        <div class="empty-icon"><i class="bx bx-search-alt fs-1"></i></div>
                        <p class="empty-title">{{ __('No results found') }}</p>
                        <p class="empty-subtitle text-secondary">{{ __('Check the spelling, or try fewer or more general words.') }}</p>
                    </div>
                @else
                    <p class="text-secondary">{{ __('Type at least two letters to search courses, lessons, paths, articles and projects.') }}</p>
                @endif

                <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($categories as $category)
                        <a href="{{ route('category', $category->name) }}" class="btn btn-sm">{{ __($category->name) }}</a>
                    @endforeach
                </div>
                <h2 class="mb-3">{{ __('Popular courses') }}</h2>
                <div class="row row-cards">
                    @foreach ($popularCourses as $course)
                        <div class="col-sm-6 col-xl-3">@include('course._card')</div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
