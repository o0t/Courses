@extends('admin._layout')
@section('title', __('Testimonials'))
@section('admin-title', __('Testimonials'))
@section('admin-content')
<p class="text-secondary">{{ __('Featured testimonials appear on the home page, up to 6, newest first.') }}</p>
<div class="row g-3">
    @forelse ($testimonials as $testimonial)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex gap-2 align-items-center mb-2">
                        <x-avatar :user="$testimonial->user" size="sm" />
                        <div>
                            <div class="fw-bold">{{ $testimonial->user?->first_name }} {{ $testimonial->user?->last_name }}</div>
                            <div class="text-secondary small">{{ $testimonial->course?->title }}</div>
                        </div>
                        <span class="ms-auto text-yellow small text-nowrap"><i class="bx bxs-star"></i> {{ $testimonial->rating }}</span>
                    </div>
                    <p class="mb-0">“{{ $testimonial->body }}”</p>
                </div>
                <div class="card-footer d-flex gap-2 justify-content-between align-items-center">
                    <span class="badge {{ $testimonial->is_featured ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $testimonial->is_featured ? __('On the home page') : __('Hidden') }}</span>
                    <div class="d-flex gap-2">
                        <form action="{{ route('admin.testimonials.feature', $testimonial) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-sm {{ $testimonial->is_featured ? 'btn-outline-secondary' : 'btn-primary' }}">{{ $testimonial->is_featured ? __('Hide') : __('Show') }}</button>
                        </form>
                        <form action="{{ route('admin.testimonials.destroy', $testimonial) }}" method="POST" onsubmit="return confirm(@js(__('Delete this testimonial?')))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="{{ __('Delete') }}"><i class="bx bx-trash"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <p class="text-secondary">{{ __('No testimonials yet') }}</p>
    @endforelse
</div>
<div class="mt-3">{{ $testimonials->links() }}</div>
@endsection
