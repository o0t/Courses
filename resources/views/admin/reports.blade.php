@extends('admin._layout')
@section('title', __('Reports'))
@section('admin-title', __('Reports'))
@section('admin-content')
<div class="mb-3 d-flex gap-2">
    @foreach (['open' => 'Open', 'resolved' => 'Resolved', 'all' => 'All'] as $value => $label)
        <a href="{{ route('admin.reports.index', ['status' => $value]) }}" @class(['btn btn-sm', 'btn-primary' => $status === $value, 'btn-outline-secondary' => $status !== $value])>{{ __($label) }}</a>
    @endforeach
</div>

@forelse ($reports as $report)
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between">
            <div>
                <h3 class="card-title">{{ $report->title }}</h3>
                <div class="text-secondary small">{{ $report->user?->username }} · {{ $report->user?->email }} · {{ $report->created_at?->diffForHumans() }}</div>
            </div>
            <form action="{{ route('admin.reports.toggle', $report) }}" method="POST">
                @csrf
                @method('PUT')
                <button class="btn btn-sm {{ $report->status === 'open' ? 'btn-success' : 'btn-outline-secondary' }}">
                    {{ $report->status === 'open' ? __('Mark resolved') : __('Reopen') }}
                </button>
            </form>
        </div>
        <div class="card-body">
            <p class="mb-2" style="white-space: pre-line">{{ $report->description }}</p>
            @if ($report->attachment)
                <a href="{{ route('admin.reports.attachment', $report) }}" target="_blank" rel="noopener">{{ __('View screenshot') }}</a>
            @endif
        </div>
    </div>
@empty
    <p class="text-secondary">{{ __('No reports') }}</p>
@endforelse

<div class="mt-3">{{ $reports->links() }}</div>
@endsection
