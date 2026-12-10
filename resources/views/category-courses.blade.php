@extends('layouts.app')
@section('title', __($category))
@section('content')
<div class="page-wrapper">
    <div class="page-header d-print-none" data-bs-theme="dark">
        <div class="container-xl">
            <div class="row g-3 align-items-center">
                <div class="col-auto">
                    <img src="{{ asset('images/Tags/'.$tag->img) }}" alt="" style="height: 56px; width: 56px; object-fit: contain;" class="rounded bg-white p-1">
                </div>
                <div class="col">
                    <div class="page-pretitle" style="color: rgba(255,255,255,.6)">{{ __('Category') }}</div>
                    <h2 class="page-title text-white">{{ __($category) }}</h2>
                    <div class="mt-1" style="color: rgba(255,255,255,.7)">{{ trans_choice(':count course|:count courses', $Courses->total()) }}</div>
                </div>
                <div class="col-12 col-md-auto">
                    <div class="btn-group flex-wrap" role="group" aria-label="{{ __('Sort') }}">
                        <a href="{{ route('category', $category) }}" @class(['btn', 'btn-primary' => $status === null])>{{ __('Popular') }}</a>
                        <a href="{{ route('category.courses.latest', $category) }}" @class(['btn', 'btn-primary' => $status === 'latest'])>{{ __('Latest') }}</a>
                        <a href="{{ route('category.courses.oldest', $category) }}" @class(['btn', 'btn-primary' => $status === 'oldest'])>{{ __('Oldest') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            @if ($Courses->isEmpty())
                <div class="empty">
                    <div class="empty-icon"><i class="bx bx-book-open fs-1"></i></div>
                    <p class="empty-title">{{ __('No courses in this category yet') }}</p>
                    <p class="empty-subtitle text-secondary">{{ __('Check back soon or explore another category.') }}</p>
                    <div class="empty-action"><a href="{{ route('index') }}" class="btn btn-primary">{{ __('Back to home') }}</a></div>
                </div>
            @else
                <div class="row row-cards">
                    @foreach ($Courses as $course)
                        <div class="col-sm-6 col-lg-3">@include('course._card')</div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $Courses->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
