@extends('admin._layout')
@section('title', __('Categories'))
@section('admin-title', __('Categories'))
@section('admin-content')
<form action="{{ route('admin.tags.store') }}" method="POST" enctype="multipart/form-data" class="card mb-4">
    @csrf
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">{{ __('Name') }}</label>
            <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-5">
            <label class="form-label">{{ __('Image') }}</label>
            <input type="file" name="img" accept="image/*" class="form-control @error('img') is-invalid @enderror" required>
            @error('img') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100">{{ __('Add category') }}</button>
        </div>
    </div>
</form>

<div class="row row-cards">
    @foreach ($tags as $tag)
        <div class="col-sm-6 col-lg-4">
            <div class="card">
                @if ($tag->img)
                    <img src="{{ asset('images/Tags/'.$tag->img) }}" class="card-img-top" style="height: 140px; object-fit: contain;" alt="{{ $tag->name }}">
                @endif
                <div class="card-body">
                    <form action="{{ route('admin.tags.update', $tag) }}" method="POST" enctype="multipart/form-data" class="mb-2">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $tag->name }}" class="form-control mb-2" required aria-label="{{ __('Name') }}">
                        <input type="file" name="img" accept="image/*" class="form-control mb-2" aria-label="{{ __('Image') }}">
                        <button class="btn btn-sm btn-outline-primary">{{ __('Save') }}</button>
                    </form>
                    <form action="{{ route('admin.tags.destroy', $tag) }}" method="POST" onsubmit="return confirm(@json(__('Delete this category?')));">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
