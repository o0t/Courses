@extends('layouts.app')
@section('title', __('Invoice :number', ['number' => $order->number]))
@section('content')
<div class="page-wrapper">
    <x-page-header :pretitle="__('Invoice')" :title="$order->number">
        <x-slot:actions>
            <a href="{{ route('account.invoices') }}" class="btn btn-ghost-light"><i class="bx bx-arrow-back me-1 rtl-flip"></i>{{ __('All purchases') }}</a>
            @if (! $order->isRefunded())
                <a href="{{ route('course.content', $order->course->title) }}" class="btn btn-outline-light"><i class="bx bx-play-circle me-1"></i>{{ __('Start learning') }}</a>
            @endif
            <button type="button" class="btn btn-light" onclick="window.print()"><i class="bx bx-printer me-1"></i>{{ __('Print') }}</button>
        </x-slot:actions>
    </x-page-header>

    <div class="page-body">
        <div class="container-xl">
            <div class="card card-lg">
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-6">
                            <p class="h3 mb-1">{{ __('Raqeeb Courses') }}</p>
                            <div class="text-secondary small">{{ __('Demo invoice. No real payment was made.') }}</div>
                        </div>
                        <div class="col-6 text-end">
                            <p class="h3 mb-1">{{ $order->user?->first_name }} {{ $order->user?->last_name }}</p>
                            <div class="text-secondary small">{{ $order->user?->email }}</div>
                        </div>
                        <div class="col-12 my-4 d-flex flex-wrap gap-4">
                            <div><div class="text-secondary small">{{ __('Invoice number') }}</div><div class="fw-bold" dir="ltr">{{ $order->number }}</div></div>
                            <div><div class="text-secondary small">{{ __('Date') }}</div><div class="fw-bold">{{ $order->paid_at?->translatedFormat('j F Y') }}</div></div>
                            <div><div class="text-secondary small">{{ __('Payment method') }}</div><div class="fw-bold">{{ $order->paymentMethodLabel() }}</div></div>
                            <div><div class="text-secondary small">{{ __('Status') }}</div>
                                <span class="badge {{ $order->isRefunded() ? 'bg-red-lt' : 'bg-green-lt' }}">{{ $order->isRefunded() ? __('Refunded') : __('Paid') }}</span>
                            </div>
                        </div>
                    </div>
                    <table class="table table-transparent table-responsive">
                        <thead>
                            <tr><th>{{ __('Course') }}</th><th class="text-end">{{ __('Amount') }}</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $order->course?->title }}</div>
                                    <div class="text-secondary small">{{ __('Teacher') }}: {{ $order->course?->User?->first_name }} {{ $order->course?->User?->last_name }}</div>
                                </td>
                                <td class="text-end">{{ \App\Models\Order::money($order->price) }}</td>
                            </tr>
                            @if ($order->discount > 0)
                                <tr>
                                    <td class="text-green">{{ __('Coupon :code', ['code' => $order->coupon?->code]) }}</td>
                                    <td class="text-end text-green">−{{ \App\Models\Order::money($order->discount) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td class="fw-bold text-uppercase">{{ __('Total') }}</td>
                                <td class="fw-bold text-end h3">{{ \App\Models\Order::money($order->total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
