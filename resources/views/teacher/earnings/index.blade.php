@extends('layouts.app')
@section('title', __('My earnings'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('My earnings')" :subtitle="__('Your share is :percent% of each sale. Payments are simulated on this demo site.', ['percent' => 100 - \App\Models\Order::PLATFORM_FEE_PERCENT])" />
    <div class="page-body">
        <div class="container-xl">
            <div class="row row-cards mb-3">
                @foreach ([
                    ['Total earned', \App\Models\Order::money($summary['earned']), 'bx-wallet', 'green'],
                    ['This month', \App\Models\Order::money($summary['thisMonth']), 'bx-calendar', 'blue'],
                    ['Sales', number_format($summary['sales']), 'bx-cart', 'orange'],
                    ['Refunds', number_format($summary['refunds']), 'bx-undo', 'red'],
                ] as [$label, $value, $icon, $color])
                    <div class="col-6 col-lg-3">
                        <div class="card card-sm">
                            <div class="card-body d-flex align-items-center gap-3">
                                <span class="avatar bg-{{ $color }}-lt"><i class="bx {{ $icon }} fs-2"></i></span>
                                <div>
                                    <div class="h3 mb-0">{{ $value }}</div>
                                    <div class="text-secondary small">{{ __($label) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row g-3">
                <div class="col-lg-5">
                    <div class="card h-100">
                        <div class="card-header"><h3 class="card-title">{{ __('By course') }}</h3></div>
                        <div class="list-group list-group-flush">
                            @forelse ($byCourse as $row)
                                <div class="list-group-item d-flex justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold">{{ $row->course?->title }}</div>
                                        <div class="text-secondary small">{{ trans_choice(':count sale|:count sales', $row->sales) }}</div>
                                    </div>
                                    <span class="fw-bold text-nowrap">{{ \App\Models\Order::money((float) $row->earned) }}</span>
                                </div>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('No sales yet. Set a price for a course from its settings page.') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="card h-100">
                        <div class="card-header"><h3 class="card-title">{{ __('Latest sales') }}</h3></div>
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table">
                                <thead>
                                    <tr><th>{{ __('Student') }}</th><th>{{ __('Course') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Your share') }}</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($recent as $order)
                                        <tr>
                                            <td>{{ $order->user?->first_name }} {{ $order->user?->last_name }}<div class="text-secondary small">{{ $order->paid_at?->diffForHumans() }}</div></td>
                                            <td>{{ $order->course?->title }}</td>
                                            <td class="text-nowrap">{{ \App\Models\Order::money($order->total) }}</td>
                                            <td class="text-nowrap fw-bold text-green">{{ \App\Models\Order::money($order->teacher_share) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-secondary">{{ __('No sales yet') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
