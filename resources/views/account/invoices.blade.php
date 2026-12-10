@extends('layouts.app')
@section('title', __('Purchases and invoices'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('Purchases and invoices')" :subtitle="__('The paid courses you bought, with an invoice for each')" />
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="row g-0">
                    @include('account._nav')
                    <div class="col-12 col-md-9">
                        <div class="card-body">
                            <div class="list-group">
                                @forelse ($orders as $order)
                                    <a href="{{ route('account.invoices.show', $order) }}" class="list-group-item list-group-item-action d-flex flex-wrap gap-2 justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold">{{ $order->course?->title }}</div>
                                            <div class="text-secondary small"><span dir="ltr">{{ $order->number }}</span> · {{ $order->paid_at?->translatedFormat('j F Y') }}</div>
                                        </div>
                                        <div class="d-flex gap-2 align-items-center">
                                            <span class="fw-bold">{{ \App\Models\Order::money($order->total) }}</span>
                                            <span class="badge {{ $order->isRefunded() ? 'bg-red-lt' : 'bg-green-lt' }}">{{ $order->isRefunded() ? __('Refunded') : __('Paid') }}</span>
                                        </div>
                                    </a>
                                @empty
                                    <div class="text-secondary">{{ __('You have not bought any course yet.') }} <a href="{{ route('courses.catalog') }}">{{ __('Browse courses') }}</a></div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
