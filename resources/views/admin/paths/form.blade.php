@extends('admin._layout')
@section('title', $path->exists ? $path->title : __('New path'))
@section('admin-title', __('Learning paths'))
@section('admin-content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.paths.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bx bx-arrow-back me-1 rtl-flip"></i>{{ __('All paths') }}</a>
    @if ($path->exists)
        <form action="{{ route('admin.paths.destroy', $path) }}" method="POST" data-no-live onsubmit="return confirm(@js(__('Delete this path? Its courses stay.')))">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bx bx-trash me-1"></i>{{ __('Delete') }}</button>
        </form>
    @endif
</div>

<form action="{{ $path->exists ? route('admin.paths.update', $path) : route('admin.paths.store') }}" method="POST" @unless ($path->exists) data-no-live @endunless>
    @csrf
    @if ($path->exists)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">{{ __('Details') }}</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="path-title">{{ __('Title') }}</label>
                        <input id="path-title" name="title" value="{{ old('title', $path->title) }}" maxlength="120" required class="form-control @error('title') is-invalid @enderror">
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label required" for="path-summary">{{ __('Summary') }}</label>
                        <input id="path-summary" name="summary" value="{{ old('summary', $path->summary) }}" maxlength="500" required class="form-control @error('summary') is-invalid @enderror">
                        @error('summary')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="path-description">{{ __('Description') }}</label>
                        <textarea id="path-description" name="description" rows="4" maxlength="5000" class="form-control @error('description') is-invalid @enderror">{{ old('description', $path->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="path-level">{{ __('Level') }}</label>
                            <select id="path-level" name="level" class="form-select">
                                @foreach (['beginner', 'intermediate', 'professional', 'all'] as $level)
                                    <option value="{{ $level }}" @selected(old('level', $path->level) === $level)>{{ __(ucfirst($level)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="path-color">{{ __('Color') }}</label>
                            <select id="path-color" name="color" class="form-select">
                                @foreach ($colors as $color)
                                    <option value="{{ $color }}" @selected(old('color', $path->color) === $color)>{{ $color }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="path-icon">{{ __('Icon') }} <span class="text-secondary small">(Boxicons, bx-code-alt)</span></label>
                            <input id="path-icon" name="icon" value="{{ old('icon', $path->icon) }}" dir="ltr" class="form-control @error('icon') is-invalid @enderror">
                            @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="path-sort">{{ __('Order on the paths page') }}</label>
                            <input id="path-sort" type="number" name="sort" min="0" max="1000" value="{{ old('sort', $path->sort ?? 0) }}" class="form-control">
                        </div>
                    </div>
                    <label class="form-check form-switch mt-3 mb-0">
                        <input type="hidden" name="is_published" value="0">
                        <input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $path->is_published))>
                        <span class="form-check-label">{{ __('Show this path to visitors') }}</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">{{ __('Courses in this path') }}</h3>
                        <div class="text-secondary small">{{ __('Give each course its step number. Leave it empty to leave the course out.') }}</div>
                    </div>
                </div>
                <div class="list-group list-group-flush overflow-auto" style="max-height: 32rem">
                    @foreach ($courses->sortBy(fn ($course) => $positions[$course->id] ?? 999) as $course)
                        <label class="list-group-item d-flex gap-2 align-items-center">
                            <input type="number" name="courses[{{ $course->id }}]" min="1" max="100" value="{{ old('courses.'.$course->id, $positions[$course->id] ?? '') }}" class="form-control form-control-sm" style="width: 4.5rem" aria-label="{{ __('Step number') }}">
                            <span>{{ $course->title }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>{{ __('Save') }}</button>
    </div>
</form>
@endsection
