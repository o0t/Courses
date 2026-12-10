@extends('layouts.app')
@section('title', __('Projects'))
@section('link.projects', 'active')
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('Projects')" :subtitle="__('What students built while learning on Raqeeb')">
        <x-slot:actions>
            <form method="GET" class="d-flex gap-2">
                <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="{{ __('Search projects') }}" aria-label="{{ __('Search projects') }}">
                <button class="btn btn-icon" aria-label="{{ __('Search') }}"><i class="bx bx-search"></i></button>
            </form>
            @can('create-projects')
                <a href="{{ route('project.create.get') }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i>{{ __('Upload a project') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards">
                @forelse ($Projects as $Project)
                    <div class="col-sm-6 col-lg-4">
                        <div class="card card-link-pop h-100">
                            <a href="{{ route('projects.details', $Project->token) }}" class="d-block bg-body-tertiary text-center p-3">
                                <img src="{{ asset('projects_img/'.($Project->image_out ?: 'projects.png')) }}" alt="{{ $Project->name }}" style="height: 150px; width: 100%; object-fit: contain;" loading="lazy">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <h3 class="card-title mb-1"><a href="{{ route('projects.details', $Project->token) }}" class="text-reset">{{ $Project->name }}</a></h3>
                                @if ($Project->technologies)
                                    <div class="text-secondary small mb-2">{{ $Project->technologies }}</div>
                                @endif
                                <div class="text-secondary line-clamp-2 mb-3">{{ strip_tags($Project->description) }}</div>
                                <div class="mt-auto d-flex align-items-center gap-2">
                                    <x-avatar :user="$Project->user" size="xs" />
                                    <span class="small">{{ $Project->user?->first_name }} {{ $Project->user?->last_name }}</span>
                                    <span class="ms-auto text-secondary small"><i class="bx bx-show"></i> {{ $Project->views }}</span>
                                    <span class="text-secondary small"><i class="bx bx-heart"></i> {{ $Project->likes }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="empty">
                            <div class="empty-icon"><i class="bx bx-rocket fs-1"></i></div>
                            <p class="empty-title">{{ __('No projects found') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>
            <div class="mt-4">{{ $Projects->links() }}</div>
        </div>
    </div>
</div>
@endsection
