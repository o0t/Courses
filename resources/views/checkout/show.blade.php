@extends('layouts.app')
@section('title', __('Checkout'))
@section('content')
<div class="page-wrapper">
    <x-page-header :pretitle="__('Checkout')" :title="$course->title" />

    <div class="page-body">
        <div class="container-xl">
            <div class="alert alert-info d-flex gap-2 align-items-start">
                <i class="bx bx-info-circle fs-2"></i>
                <div>
                    <strong>{{ __('Demo payment') }}</strong>
                    <div>{{ __('This is a demo site. No real payment is made and no card details are requested. Confirming the order adds the course to your account.') }}</div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-7">
                    <form action="{{ route('checkout.store', $course->title) }}" method="POST" data-no-live class="card">
                        @csrf
                        <input type="hidden" name="coupon" value="{{ $coupon?->code }}">
                        <div class="card-header"><h3 class="card-title">{{ __('Payment method') }}</h3></div>
                        <div class="card-body">
                            <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column gap-2">
                                @foreach ($methods as $value => $method)
                                    <label class="form-selectgroup-item flex-fill">
                                        <input type="radio" name="payment_method" value="{{ $value }}" class="form-selectgroup-input" @checked(old('payment_method', 'card') === $value)>
                                        <div class="form-selectgroup-label d-flex align-items-center gap-3 p-3">
                                            <span class="form-selectgroup-check"></span>
                                            <i class="bx {{ $method['icon'] }} fs-1"></i>
                                            <span class="fw-bold">{{ __($method['label']) }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            @error('payment_method')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                            @error('coupon')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary w-100 btn-lg">
                                <i class="bx bx-lock-alt me-2"></i>{{ __('Pay :amount (demo)', ['amount' => \App\Models\Order::money($quote['total'])]) }}
                            </button>
                        </div>
                    </form>
                </div>

                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">{{ __('Order summary') }}</h3></div>
                        <div class="card-body">
                            <div class="d-flex gap-3 align-items-center mb-3">
                                <img src="{{ asset($course->photo) }}" alt="" class="rounded" style="width: 4rem; height: 4rem; object-fit: contain">
                                <div>
                                    <div class="fw-bold">{{ $course->title }}</div>
                                    <div class="text-secondary small">{{ $course->User?->first_name }} {{ $course->User?->last_name }}</div>
                                </div>
                            </div>
                            <dl class="row mb-0">
                                <dt class="col-7 fw-normal">{{ __('Price') }}</dt>
                                <dd class="col-5 text-end">{{ \App\Models\Order::money($quote['price']) }}</dd>
                                @if ($coupon)
                                    <dt class="col-7 fw-normal text-green">{{ __('Coupon :code (:percent% off)', ['code' => $coupon->code, 'percent' => $coupon->percent_off]) }}</dt>
                                    <dd class="col-5 text-end text-green">−{{ \App\Models\Order::money($quote['discount']) }}</dd>
                                @endif
                                <dt class="col-7 border-top pt-2">{{ __('Total') }}</dt>
                                <dd class="col-5 text-end border-top pt-2 fw-bold h3 mb-0">{{ \App\Models\Order::money($quote['total']) }}</dd>
                            </dl>
                        </div>
                        <div class="card-footer">
                            <form action="{{ route('checkout.show', $course->title) }}" method="GET" data-no-live>
                                <label class="form-label" for="coupon-code">{{ __('Coupon code') }}</label>
                                <div class="input-group">
                                    <input id="coupon-code" name="coupon" value="{{ $couponCode }}" dir="ltr" class="form-control text-uppercase @if ($couponProblem) is-invalid @endif" placeholder="WELCOME20">
                                    <button type="submit" class="btn btn-outline-primary">{{ __('Apply') }}</button>
                                </div>
                                @if ($couponProblem)
                                    <div class="text-danger small mt-1">{{ $couponProblem }}</div>
                                @endif
                                <div class="text-secondary small mt-2">{{ __('Try the demo coupon :code', ['code' => 'WELCOME20']) }}</div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
