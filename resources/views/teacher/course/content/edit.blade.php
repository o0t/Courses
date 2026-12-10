@extends('layouts.app')
@section('title', __('Edit').' '.$Content->title)
@section('active.content.home','active')
@section('active.course.contents','active')
@section('content')

<div class="page-wrapper">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <a href="{{ route('teacher.course.contents.home', $Course->url) }}" class="btn btn-icon btn-danger" title="{{ __('Back') }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" style="fill: rgba(236, 236, 236, 1); {{ app()->getLocale() == 'ar' ? 'transform: rotate(180deg);' : '' }}"><path d="M21 11H6.414l5.293-5.293-1.414-1.414L2.586 12l7.707 7.707 1.414-1.414L6.414 13H21z"></path></svg>
                    </a>
                </div>
                <div class="col-auto ms-auto">
                    <h2 class="page-title">{{ $Course->title }}</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <form action="{{ route('teacher.course.contents.update', $Content) }}" method="POST" enctype="multipart/form-data" class="card">
                @csrf
                @method('PUT')

                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">{{ $Content->isSection() ? __('Section Title') : __('Content Title') }}</label>
                        <input type="text" class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title', $Content->title) }}" required>
                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if ($Content->type === 'txt')
                        <div class="mb-3">
                            <label class="form-label">{{ __('Content') }}</label>
                            <textarea id="tinymce-default" name="txt_content">{{ old('txt_content', $Content->content) }}</textarea>
                            @error('txt_content')
                                <div class="form-text text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    @if ($Content->hasFile())
                        <div class="mb-3">
                            <label class="form-label">{{ __('Replace file') }} <span class="text-secondary">({{ __('optional') }})</span></label>
                            <input type="file" name="file" class="form-control @error('file') is-invalid @enderror"
                                   accept="{{ collect($Content->type === 'video' ? config('content.video_extensions') : config('content.file_extensions'))->map(fn ($ext) => '.'.$ext)->implode(',') }}">
                            <div class="form-hint">{{ __('Current file') }}: {{ basename($Content->file_name) }}</div>
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('Description') }}</label>
                            <textarea id="tinymce-default" name="description">{{ old('description', $Content->description) }}</textarea>
                        </div>
                    @endif

                    @unless ($Content->isSection())
                        <label class="form-check form-switch">
                            <input class="form-check-input" name="allow_comments" type="checkbox" @checked(old('allow_comments', $Content->allow_comments === 'yes'))>
                            <span class="form-check-label">{{ __('Allow comments') }}</span>
                        </label>
                    @endunless
                </div>

                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        if (!window.tinyMCE || !document.getElementById('tinymce-default')) {
            return;
        }

        let options = {
            selector: '#tinymce-default',
            height: 300,
            menubar: false,
            statusbar: false,
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste code help wordcount'
            ],
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat',
        };

        if (localStorage.getItem("tablerTheme") === 'dark') {
            options.skin = 'oxide-dark';
            options.content_css = 'dark';
        }

        tinyMCE.init(options);
    });
</script>
@endsection
