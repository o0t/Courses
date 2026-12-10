@extends('admin._layout')
@section('title', __('Admin panel'))
@section('admin-title', __('Dashboard'))
@section('admin-content')
<div class="row row-cards mb-4">
    @foreach ($stats as $label => $value)
        <div class="col-sm-6 col-lg">
            <div class="card card-sm">
                <div class="card-body">
                    <div class="text-secondary">{{ __($label) }}</div>
                    <div class="h1 mb-0">{{ number_format($value) }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row row-cards">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('New users') }}</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($latestUsers as $user)
                    <div class="list-group-item d-flex justify-content-between">
                        <span>{{ $user->first_name }} {{ $user->last_name }} <span class="text-secondary">{{ $user->email }}</span></span>
                        <span class="text-secondary">{{ $user->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <div class="list-group-item text-secondary">{{ __('No users yet') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Open reports') }}</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($latestReports as $report)
                    <a href="{{ route('admin.reports.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                        <span>{{ $report->title }}</span>
                        <span class="text-secondary">{{ $report->user?->username }}</span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">{{ __('No open reports') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
