@extends('admin._layout')
@section('title', __('Revenue'))
@section('admin-title', __('Revenue'))
@section('admin-content')
<div class="alert alert-info"><i class="bx bx-info-circle me-1"></i>{{ __('Demo figures: payments on this site are simulated and no real money moves.') }}</div>

<div class="row row-cards mb-3">
    @foreach ($totals as $total)
        <div class="col-6 col-lg-3">
            <div class="card card-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar bg-{{ $total['color'] }}-lt"><i class="bx {{ $total['icon'] }} fs-2"></i></span>
                    <div>
                        <div class="h3 mb-0">{{ $total['value'] }}</div>
                        <div class="text-secondary small">{{ __($total['label']) }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">{{ __('Sales in the last 6 months') }}</h3></div>
            <div class="card-body">
                @php($maxValue = max(1, $chart->max('value')))
                <div class="d-flex align-items-end gap-2" style="height: 12rem">
                    @foreach ($chart as $bar)
                        <div class="flex-fill d-flex flex-column align-items-center justify-content-end h-100" title="{{ \App\Models\Order::money($bar['value']) }}">
                            <div class="small text-secondary mb-1">{{ number_format($bar['value']) }}</div>
                            <div class="bg-primary rounded-top w-100" style="height: {{ max(2, round($bar['value'] / $maxValue * 100)) }}%"></div>
                            <div class="small mt-1">{{ $bar['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">{{ __('Best-selling courses') }}</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($topCourses as $row)
                    <div class="list-group-item d-flex justify-content-between gap-2">
                        <div>
                            <div class="fw-bold">{{ $row->course?->title }}</div>
                            <div class="text-secondary small">{{ $row->course?->User?->first_name }} {{ $row->course?->User?->last_name }} · {{ trans_choice(':count sale|:count sales', $row->sales) }}</div>
                        </div>
                        <span class="fw-bold text-nowrap">{{ \App\Models\Order::money((float) $row->revenue) }}</span>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">{{ __('No sales yet') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">{{ __('Orders') }}</h3></div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr><th>{{ __('Invoice number') }}</th><th>{{ __('Student') }}</th><th>{{ __('Course') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><a href="{{ route('account.invoices.show', $order) }}" dir="ltr">{{ $order->number }}</a><div class="text-secondary small">{{ $order->paid_at?->diffForHumans() }}</div></td>
                        <td>{{ $order->user?->first_name }} {{ $order->user?->last_name }}</td>
                        <td>{{ $order->course?->title }}</td>
                        <td class="text-nowrap">{{ \App\Models\Order::money($order->total) }}</td>
                        <td><span class="badge {{ $order->isRefunded() ? 'bg-red-lt' : 'bg-green-lt' }}">{{ $order->isRefunded() ? __('Refunded') : __('Paid') }}</span></td>
                        <td class="text-end">
                            @unless ($order->isRefunded())
                                <form action="{{ route('admin.finance.refund', $order) }}" method="POST" onsubmit="return confirm(@js(__('Refund this order? The student loses access to the course.')))">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Refund') }}</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-secondary">{{ __('No orders yet') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
