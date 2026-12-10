@extends('admin._layout')
@section('title', __('Coupons'))
@section('admin-title', __('Coupons'))
@section('admin-content')
<div class="row g-3">
    <div class="col-lg-4">
        <form action="{{ route('admin.coupons.store') }}" method="POST" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">{{ __('New coupon') }}</h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="coupon-code">{{ __('Code') }}</label>
                    <input id="coupon-code" name="code" value="{{ old('code') }}" dir="ltr" maxlength="40" required class="form-control text-uppercase @error('code') is-invalid @enderror" placeholder="SUMMER30">
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label required" for="coupon-percent">{{ __('Discount %') }}</label>
                    <input id="coupon-percent" type="number" name="percent_off" min="1" max="100" value="{{ old('percent_off', 20) }}" required class="form-control @error('percent_off') is-invalid @enderror">
                    @error('percent_off')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="coupon-course">{{ __('Course') }}</label>
                    <select id="coupon-course" name="course_id" class="form-select">
                        <option value="">{{ __('All paid courses') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>{{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="coupon-uses">{{ __('Max uses') }}</label>
                        <input id="coupon-uses" type="number" name="max_uses" min="1" value="{{ old('max_uses') }}" class="form-control" placeholder="∞">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="coupon-expires">{{ __('Expires on') }}</label>
                        <input id="coupon-expires" type="date" name="expires_at" value="{{ old('expires_at') }}" class="form-control @error('expires_at') is-invalid @enderror">
                        @error('expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary">{{ __('Create coupon') }}</button>
            </div>
        </form>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="list-group list-group-flush">
                @forelse ($coupons as $coupon)
                    <div class="list-group-item d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold" dir="ltr">{{ $coupon->code }} <span class="badge bg-green-lt ms-1">−{{ $coupon->percent_off }}%</span></div>
                            <div class="text-secondary small">
                                {{ $coupon->course?->title ?? __('All paid courses') }}
                                · {{ __('Used :used of :max', ['used' => $coupon->used_count, 'max' => $coupon->max_uses ?? '∞']) }}
                                @if ($coupon->expires_at)
                                    · {{ __('Expires :date', ['date' => $coupon->expires_at->translatedFormat('j F Y')]) }}
                                @endif
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="btn btn-sm {{ $coupon->is_active ? 'btn-outline-secondary' : 'btn-success' }}">{{ $coupon->is_active ? __('Turn off') : __('Turn on') }}</button>
                            </form>
                            <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" onsubmit="return confirm(@js(__('Delete this coupon?')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="{{ __('Delete') }}"><i class="bx bx-trash"></i></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">{{ __('No coupons yet') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
