@extends('admin._layout')
@section('title', __('Learning paths'))
@section('admin-title', __('Learning paths'))
@section('admin-content')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('admin.paths.create') }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i>{{ __('New path') }}</a>
</div>

<div class="card">
    <div class="list-group list-group-flush">
        @forelse ($paths as $path)
            <div class="list-group-item d-flex flex-wrap gap-2 align-items-center justify-content-between">
                <div class="d-flex gap-3 align-items-center">
                    <span class="avatar bg-{{ $path->color }}-lt"><i class="bx {{ $path->icon }} fs-2"></i></span>
                    <div>
                        <div class="fw-bold">{{ $path->title }}</div>
                        <div class="text-secondary small">{{ trans_choice(':count course|:count courses', $path->courses_count) }} · {{ __(ucfirst($path->level)) }}</div>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge {{ $path->is_published ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $path->is_published ? __('Live') : __('Hidden') }}</span>
                    @if ($path->is_published)
                        <a href="{{ route('paths.show', $path) }}" class="btn btn-sm btn-outline-secondary" target="_blank">{{ __('View') }}</a>
                    @endif
                    <a href="{{ route('admin.paths.edit', $path) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                </div>
            </div>
        @empty
            <div class="list-group-item text-secondary">{{ __('No paths yet') }}</div>
        @endforelse
    </div>
</div>
@endsection
