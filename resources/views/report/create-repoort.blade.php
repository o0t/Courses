@extends('layouts.app')
@section('title', __('Report'))
@section('content')

<div class="page-wrapper">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <h2 class="page-title text-light">{{ __('Report a problem') }}</h2>
        </div>
    </div>

    <div class="page-body">
        <div class="container-xl">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <form action="{{ route('report.store') }}" method="POST" enctype="multipart/form-data" class="card">
                        @csrf
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label required">{{ __('Title') }}</label>
                                <input type="text" name="title" value="{{ old('title') }}" maxlength="150" required
                                       class="form-control @error('title') is-invalid @enderror">
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label required">{{ __('Description') }}</label>
                                <textarea name="description" rows="6" maxlength="5000" required
                                          class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                                @error('description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Screenshot') }} <span class="text-secondary">({{ __('optional') }})</span></label>
                                <input type="file" name="attachment" accept=".png,.jpg,.jpeg,.webp"
                                       class="form-control @error('attachment') is-invalid @enderror">
                                @error('attachment')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="card-footer text-end">
                            <button type="submit" class="btn btn-primary">{{ __('Send report') }}</button>
                        </div>
                    </form>

                    @if ($reports->isNotEmpty())
                        <div class="card mt-4">
                            <div class="card-header">
                                <h3 class="card-title">{{ __('Your reports') }}</h3>
                            </div>
                            <div class="list-group list-group-flush">
                                @foreach ($reports as $report)
                                    <div class="list-group-item d-flex justify-content-between">
                                        <span>{{ $report->title }}</span>
                                        <span class="badge {{ $report->status === 'resolved' ? 'bg-green-lt' : 'bg-yellow-lt' }}">
                                            {{ __($report->status === 'resolved' ? 'Resolved' : 'Open') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
