@extends('admin._layout')
@section('title', $report->title)
@section('admin-title', __('Support tickets'))
@section('admin-content')
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bx bx-arrow-back me-1 rtl-flip"></i>{{ __('All tickets') }}</a>
    <form action="{{ route('admin.reports.toggle', $report) }}" method="POST">
        @csrf
        @method('PUT')
        <button type="submit" class="btn btn-sm {{ $report->isResolved() ? 'btn-outline-secondary' : 'btn-success' }}">
            {{ $report->isResolved() ? __('Reopen') : __('Mark resolved') }}
        </button>
    </form>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        @include('report._thread', ['replyRoute' => route('admin.reports.reply', $report), 'attachmentRoute' => route('admin.reports.attachment', $report)])
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Member') }}</h3></div>
            <div class="card-body d-flex gap-3 align-items-center">
                <x-avatar :user="$report->user" />
                <div>
                    <div class="fw-bold">{{ $report->user?->first_name }} {{ $report->user?->last_name }}</div>
                    <div class="text-secondary small">{{ $report->user?->email }}</div>
                    <div class="text-secondary small">{{ __(ucfirst($report->user?->getRoleNames()->first() ?? 'member')) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
