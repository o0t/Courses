@extends('admin._layout')
@section('title', __('Activity log'))
@section('admin-title', __('Activity log'))
@section('admin-content')
@php($levels = ['info' => ['Info', 'bg-blue-lt'], 'warning' => ['Warning', 'bg-yellow-lt'], 'danger' => ['Critical', 'bg-red-lt']])
<div class="alert alert-info d-flex gap-2 align-items-center">
    <i class="bx bx-info-circle fs-2"></i>
    <div>{{ __('Sample entries for the demo. They use the demo accounts and do not show real visitors, addresses or devices.') }}</div>
</div>

<div class="row row-cards mb-3">
    @foreach ($stats as [$label, $value, $icon, $color])
        <div class="col-6 col-lg-3">
            <div class="card card-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar bg-{{ $color }}-lt"><i class="bx {{ $icon }} fs-2"></i></span>
                    <div>
                        <div class="h2 mb-0">{{ number_format($value) }}</div>
                        <div class="text-secondary small">{{ __($label) }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header">
        <form action="{{ route('admin.activity') }}" method="GET" class="row g-2 w-100 align-items-end" data-no-live>
            <div class="col-12 col-md-4">
                <label class="form-label" for="log-search">{{ __('Search') }}</label>
                <input id="log-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Name or course') }}">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="log-type">{{ __('Event') }}</label>
                <select id="log-type" name="type" class="form-select">
                    <option value="">{{ __('All events') }}</option>
                    @foreach ($types as $value => $type)
                        <option value="{{ $value }}" @selected(($filters['type'] ?? null) === $value)>{{ __($type['label']) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="log-level">{{ __('Level') }}</label>
                <select id="log-level" name="level" class="form-select">
                    <option value="">{{ __('All levels') }}</option>
                    @foreach ($levels as $value => [$label])
                        <option value="{{ $value }}" @selected(($filters['level'] ?? null) === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">{{ __('Filter') }}</button>
                @if (array_filter($filters))
                    <a href="{{ route('admin.activity') }}" class="btn btn-outline-secondary" aria-label="{{ __('Reset') }}"><i class="bx bx-x"></i></a>
                @endif
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>{{ __('Event') }}</th>
                    <th>{{ __('User') }}</th>
                    <th>{{ __('Details') }}</th>
                    <th>{{ __('Level') }}</th>
                    <th>{{ __('Device') }}</th>
                    <th>{{ __('Time') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($entries as $entry)
                    @php($type = $types[$entry->type])
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm bg-{{ $type['color'] }}-lt"><i class="bx {{ $type['icon'] }}"></i></span>
                                <span class="text-nowrap">{{ __($type['label']) }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <x-avatar :user="$entry->userModel" size="xs" />
                                <div>
                                    <div class="text-nowrap">{{ $entry->user }}</div>
                                    <div class="text-secondary small">{{ __(ucfirst($entry->role)) }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-secondary">{{ $entry->subject ?: '—' }}</td>
                        <td><span class="badge {{ $levels[$entry->level][1] }}">{{ __($levels[$entry->level][0]) }}</span></td>
                        <td class="text-secondary small text-nowrap" dir="ltr">{{ $entry->device }}</td>
                        <td class="text-secondary small text-nowrap" title="{{ $entry->at->translatedFormat('j F Y H:i') }}">{{ $entry->at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-secondary">{{ __('No events match these filters.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $entries->links() }}</div>
@endsection
