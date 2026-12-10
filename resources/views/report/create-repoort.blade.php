@extends('layouts.app')
@section('title', __('Help and support'))
@section('content')

<div class="page-wrapper">
    <x-page-header :title="__('Help and support')" :subtitle="__('Tell us about a problem or ask a question. The support team replies here.')" />

    <div class="page-body">
        <div class="container-xl">
            <div class="row g-3">
                <div class="col-lg-5 order-lg-2">
                    <form action="{{ route('report.store') }}" method="POST" enctype="multipart/form-data" class="card">
                        @csrf
                        <div class="card-header"><h3 class="card-title">{{ __('Open a new ticket') }}</h3></div>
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
                            <button type="submit" class="btn btn-primary">{{ __('Send') }}</button>
                        </div>
                    </form>
                </div>
                <div class="col-lg-7 order-lg-1">
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">{{ __('Your tickets') }}</h3></div>
                        <div class="list-group list-group-flush">
                            @forelse ($reports as $report)
                                <a href="{{ route('report.show', $report) }}" class="list-group-item list-group-item-action d-flex flex-wrap gap-2 justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold">{{ $report->title }}</div>
                                        <div class="text-secondary small">{{ $report->updated_at?->diffForHumans() }} · <i class="bx bx-message-square-dots"></i> {{ $report->messages_count }}</div>
                                    </div>
                                    @include('report._status')
                                </a>
                            @empty
                                <div class="list-group-item text-secondary">{{ __('You have no tickets yet.') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
