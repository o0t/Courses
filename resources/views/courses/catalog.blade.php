@extends('layouts.app')
@section('title', __('All courses'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('All courses')" :pretitle="__('Course catalog')" :subtitle="trans_choice(':count course|:count courses', $courses->total())">
        <x-slot:actions>
            <a href="{{ route('paths.index') }}" class="btn btn-ghost-light"><i class="bx bx-git-branch me-1"></i>{{ __('Learning paths') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="page-body">
        <div class="container-xl">
            <div class="row g-3 g-lg-4">
                <div class="col-lg-3">
                    <form method="GET" action="{{ route('courses.catalog') }}" class="card sticky-lg-top" style="top: 1rem;" id="catalog-filters">
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="filter-q">{{ __('Search') }}</label>
                                <div class="input-icon">
                                    <span class="input-icon-addon"><i class="bx bx-search"></i></span>
                                    <input type="search" id="filter-q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Course name') }}">
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-label">{{ __('Level') }}</div>
                                <label class="form-check">
                                    <input class="form-check-input" type="radio" name="level" value="" @checked(empty($filters['level']))>
                                    <span class="form-check-label">{{ __('All levels') }}</span>
                                </label>
                                @foreach ($levels as $level)
                                    <label class="form-check">
                                        <input class="form-check-input" type="radio" name="level" value="{{ $level }}" @checked(($filters['level'] ?? null) === $level)>
                                        <span class="form-check-label">{{ __($level === 'all' ? 'For everyone' : ucfirst($level)) }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="filter-language">{{ __('Programming language') }}</label>
                                <select id="filter-language" name="language" class="form-select">
                                    <option value="">{{ __('Any language') }}</option>
                                    @foreach ($languages as $language)
                                        <option value="{{ $language }}" @selected(($filters['language'] ?? null) === $language)>{{ $language }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="filter-category">{{ __('Category') }}</label>
                                <select id="filter-category" name="category" class="form-select">
                                    <option value="">{{ __('All categories') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->name }}" @selected(($filters['category'] ?? null) === $category->name)>{{ __($category->name) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <div class="form-label">{{ __('Price') }}</div>
                                <div class="btn-group w-100" role="group">
                                    @foreach (['' => 'All', 'free' => 'Free', 'paid' => 'Paid'] as $value => $label)
                                        <input type="radio" class="btn-check" name="price" id="price-{{ $value ?: 'all' }}" value="{{ $value }}" @checked(($filters['price'] ?? '') === $value)>
                                        <label class="btn" for="price-{{ $value ?: 'all' }}">{{ __($label) }}</label>
                                    @endforeach
                                </div>
                            </div>

                            <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'popular' }}">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary flex-fill">{{ __('Apply') }}</button>
                                <a href="{{ route('courses.catalog') }}" class="btn btn-ghost-secondary">{{ __('Reset') }}</a>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="col-lg-9">
                    <div class="d-flex justify-content-end mb-3">
                        <div class="btn-group flex-wrap" role="group" aria-label="{{ __('Sort') }}">
                            @foreach (['popular' => 'Popular', 'latest' => 'Latest', 'rating' => 'Top rated'] as $value => $label)
                                <a href="{{ request()->fullUrlWithQuery(['sort' => $value, 'page' => null]) }}" @class(['btn', 'btn-primary' => ($filters['sort'] ?? 'popular') === $value])>{{ __($label) }}</a>
                            @endforeach
                        </div>
                    </div>

                    @if ($courses->isEmpty())
                        <div class="empty">
                            <div class="empty-icon"><i class="bx bx-filter-alt fs-1"></i></div>
                            <p class="empty-title">{{ __('No courses match these filters') }}</p>
                            <p class="empty-subtitle text-secondary">{{ __('Try removing a filter or searching for something else.') }}</p>
                            <div class="empty-action"><a href="{{ route('courses.catalog') }}" class="btn btn-primary">{{ __('Reset filters') }}</a></div>
                        </div>
                    @else
                        <div class="row row-cards">
                            @foreach ($courses as $course)
                                <div class="col-sm-6 col-xl-4">@include('course._card')</div>
                            @endforeach
                        </div>
                        <div class="mt-4">{{ $courses->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('#catalog-filters input[type=radio], #catalog-filters select').forEach(function (field) {
        field.addEventListener('change', function () { field.form.submit(); });
    });
</script>
@endpush
