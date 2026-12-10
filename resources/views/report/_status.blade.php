{{-- Status badge for a support ticket. Expects $report. --}}
@php
    [$statusLabel, $statusClass] = [
        'open' => ['Waiting for support', 'bg-yellow-lt'],
        'answered' => ['Support replied', 'bg-blue-lt'],
        'resolved' => ['Resolved', 'bg-green-lt'],
    ][$report->status] ?? [$report->status, 'bg-secondary-lt'];
@endphp
<span class="badge {{ $statusClass }}">{{ __($statusLabel) }}</span>
