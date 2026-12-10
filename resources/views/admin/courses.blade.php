@extends('admin._layout')
@section('title', __('Courses'))
@section('admin-title', __('Courses'))
@section('admin-content')
@php
    $statusLabels = ['private' => 'Draft', 'customized' => 'Draft (custom)', 'waiting' => 'In review', 'general' => 'Live', 'closed' => 'Closed'];
@endphp
<div class="mb-3 d-flex flex-wrap gap-2">
    <a href="{{ route('admin.courses.index') }}" @class(['btn btn-sm', 'btn-primary' => ! $status, 'btn-outline-secondary' => $status])>{{ __('All') }}</a>
    @foreach ($statuses as $option)
        <a href="{{ route('admin.courses.index', ['status' => $option]) }}" @class(['btn btn-sm', 'btn-primary' => $status === $option, 'btn-outline-secondary' => $status !== $option])>{{ __($statusLabels[$option] ?? $option) }}</a>
    @endforeach
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Teacher') }}</th>
                    <th>{{ __('Subscribers') }}</th>
                    <th>{{ __('Created') }}</th>
                    <th>{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($courses as $course)
                    <tr>
                        <td><a href="{{ route('course.view', $course->url) }}">{{ $course->title }}</a></td>
                        <td>{{ $course->User?->username }}</td>
                        <td>{{ $course->subscribers_count }}</td>
                        <td>{{ $course->created_at?->toDateString() }}</td>
                        <td>
                            @if ($course->status === 'waiting')
                                <div class="d-flex flex-column gap-2">
                                    <form action="{{ route('admin.courses.approve', $course) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <button class="btn btn-sm btn-success w-100"><i class="bx bx-check me-1"></i>{{ __('Approve and publish') }}</button>
                                    </form>
                                    <form action="{{ route('admin.courses.reject', $course) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="review_note" class="form-control form-control-sm" placeholder="{{ __('What should the teacher change?') }}" required minlength="5" aria-label="{{ __('Review note') }}">
                                        <button class="btn btn-sm btn-outline-danger text-nowrap">{{ __('Request changes') }}</button>
                                    </form>
                                    @if ($course->submitted_at)
                                        <span class="text-secondary small">{{ __('Sent :time', ['time' => $course->submitted_at->diffForHumans()]) }}</span>
                                    @endif
                                </div>
                            @else
                            <form action="{{ route('admin.courses.status', $course) }}" method="POST" class="d-flex gap-2">
                                @csrf
                                @method('PUT')
                                <select name="status" class="form-select form-select-sm" aria-label="{{ __('Status') }}">
                                    @foreach ($statuses as $option)
                                        <option value="{{ $option }}" @selected($course->status === $option)>{{ __($statusLabels[$option] ?? $option) }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary">{{ __('Save') }}</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-secondary">{{ __('No courses') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $courses->links() }}</div>
@endsection
