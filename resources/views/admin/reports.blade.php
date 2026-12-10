@extends('admin._layout')
@section('title', __('Support tickets'))
@section('admin-title', __('Support tickets'))
@section('admin-content')
<div class="mb-3 d-flex flex-wrap gap-2">
    @foreach (['open' => 'Waiting for support', 'answered' => 'Support replied', 'resolved' => 'Resolved', 'all' => 'All'] as $value => $label)
        <a href="{{ route('admin.reports.index', ['status' => $value]) }}" @class(['btn btn-sm', 'btn-primary' => $status === $value, 'btn-outline-secondary' => $status !== $value])>
            {{ __($label) }}
            @if ($value !== 'all')
                <span class="badge ms-1 {{ $status === $value ? 'bg-white text-primary' : 'bg-secondary-lt' }}">{{ $counts[$value] ?? 0 }}</span>
            @endif
        </a>
    @endforeach
</div>

<div class="card">
    <div class="list-group list-group-flush">
        @forelse ($reports as $report)
            <a href="{{ route('admin.reports.show', $report) }}" class="list-group-item list-group-item-action">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div class="d-flex gap-3 align-items-center">
                        <x-avatar :user="$report->user" size="sm" />
                        <div>
                            <div class="fw-bold">{{ $report->title }}</div>
                            <div class="text-secondary small">
                                {{ $report->user?->first_name }} {{ $report->user?->last_name }} · {{ $report->updated_at?->diffForHumans() }}
                                · <i class="bx bx-message-square-dots"></i> {{ $report->messages_count }}
                            </div>
                        </div>
                    </div>
                    @include('report._status')
                </div>
            </a>
        @empty
            <div class="list-group-item text-secondary">{{ __('No tickets here') }}</div>
        @endforelse
    </div>
</div>

<div class="mt-3">{{ $reports->links() }}</div>
@endsection
