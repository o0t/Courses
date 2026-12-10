@extends('layouts.app')
@section('title', __('Home'))
@section('content')
<div class="page-wrapper">
    {{-- Hero --}}
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row align-items-center pb-2">
                <div class="col-lg-7">
                    <h1 class="display-6 fw-bold mb-2 text-white">{{ __('what do you want to learn ?') }}</h1>
                    <p class="fs-3 mb-4" style="color: rgba(255,255,255,.7)">{{ __('Free courses in programming, security, data and more — taught by practitioners, built around real projects.') }}</p>
                    <div class="d-lg-none mb-3">@include('layouts.__search')</div>
                    <div class="btn-list">
                        <a href="#popular" class="btn btn-primary btn-lg">{{ __('Browse courses') }}</a>
                        @guest
                            <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-lg">{{ __('Create a free account') }}</a>
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            {{-- Stats --}}
            <div class="row row-cards mb-5">
                @foreach ([
                    ['value' => $Information->courses, 'label' => 'Courses', 'icon' => 'bx-book-content', 'color' => 'blue'],
                    ['value' => $Information->Lessons, 'label' => 'Lessons', 'icon' => 'bx-play-circle', 'color' => 'green'],
                    ['value' => $Information->students, 'label' => 'Students', 'icon' => 'bx-group', 'color' => 'orange'],
                    ['value' => $Information->teachers, 'label' => 'Teachers', 'icon' => 'bx-chalkboard', 'color' => 'purple'],
                ] as $stat)
                    <div class="col-6 col-lg-3">
                        <div class="card card-sm">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="avatar avatar-md bg-{{ $stat['color'] }}-lt"><i class="bx {{ $stat['icon'] }} fs-1"></i></span>
                                <div>
                                    <div class="h2 mb-0">{{ number_format($stat['value']) }}</div>
                                    <div class="text-secondary">{{ __($stat['label']) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Popular courses --}}
            <div id="popular" class="d-flex align-items-end justify-content-between mb-3">
                <div>
                    <h2 class="mb-1">{{ __('Popular courses') }}</h2>
                    <div class="text-secondary">{{ __('The courses students join the most') }}</div>
                </div>
            </div>
            <div class="row row-cards mb-5">
                @forelse ($popularCourses as $course)
                    <div class="col-sm-6 col-lg-3">@include('course._card')</div>
                @empty
                    <div class="col-12"><div class="empty"><p class="empty-title">{{ __('No courses yet') }}</p></div></div>
                @endforelse
            </div>

            {{-- Categories --}}
            <h2 class="mb-1">{{ __('Course Categories') }}</h2>
            <div class="text-secondary mb-3">{{ __('Pick a field and start learning') }}</div>
            <div class="row row-cards mb-5">
                @foreach ($categories as $category)
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="{{ route('category', $category->name) }}" class="card card-link card-link-pop text-center h-100">
                            <div class="card-body">
                                <img src="{{ asset('images/Tags/'.$category->img) }}" alt="" style="height: 72px; object-fit: contain;" class="mb-3" loading="lazy">
                                <div class="fw-medium">{{ __($category->name) }}</div>
                                <div class="text-secondary small">{{ trans_choice(':count course|:count courses', $courseCounts[$category->id] ?? 0) }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

            <div class="row row-cards">
                {{-- Latest projects --}}
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h3 class="card-title"><i class="bx bx-rocket me-2"></i>{{ __('Student projects') }}</h3>
                            <div class="card-actions"><a href="{{ route('projects.home') }}">{{ __('View all') }}</a></div>
                        </div>
                        <div class="list-group list-group-flush">
                            @forelse ($latestProjects as $project)
                                <a href="{{ route('projects.details', $project->token) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                                    <x-avatar :user="$project->user" />
                                    <div class="flex-fill">
                                        <div class="fw-medium">{{ $project->name }}</div>
                                        <div class="text-secondary small">{{ $project->technologies }}</div>
                                    </div>
                                    <span class="text-secondary small"><i class="bx bx-heart"></i> {{ $project->likes }}</span>
                                </a>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('No projects yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Latest articles --}}
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h3 class="card-title"><i class="bx bx-news me-2"></i>{{ __('Latest articles') }}</h3>
                            <div class="card-actions"><a href="{{ route('articles.home') }}">{{ __('View all') }}</a></div>
                        </div>
                        <div class="list-group list-group-flush">
                            @forelse ($latestArticles as $article)
                                <a href="{{ route('articles.details', $article->token) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                                    <x-avatar :user="$article->user" />
                                    <div class="flex-fill">
                                        <div class="fw-medium">{{ $article->title }}</div>
                                        <div class="text-secondary small">{{ $article->name }} · {{ $article->created_at?->diffForHumans() }}</div>
                                    </div>
                                </a>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('No articles yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
