@extends('layouts.app')
@section('title', __('My certificates'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('My certificates')" :subtitle="__('Finish every lesson of a course to earn its certificate')" />
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="row g-0">
                    @include('account._nav')
                    <div class="col-12 col-md-9">
                        <div class="card-body">
                            <div class="row row-cards">
                                @forelse ($certificates as $certificate)
                                    <div class="col-md-6">
                                        <div class="card h-100">
                                            <div class="card-status-top bg-yellow"></div>
                                            <div class="card-body">
                                                <div class="d-flex align-items-center gap-3 mb-3">
                                                    <span class="avatar avatar-lg bg-yellow-lt"><i class="bx bx-certification fs-1"></i></span>
                                                    <div>
                                                        <h3 class="mb-0">{{ $certificate->course?->title }}</h3>
                                                        <div class="text-secondary small">{{ __('Issued :date', ['date' => $certificate->issued_at->translatedFormat('j F Y')]) }}</div>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small text-secondary" for="cert-link-{{ $certificate->id }}">{{ __('Public verification link') }}</label>
                                                    <div class="input-group input-group-sm">
                                                        <input type="text" readonly id="cert-link-{{ $certificate->id }}" class="form-control" dir="ltr" value="{{ route('certificates.show', $certificate) }}">
                                                        <button type="button" class="btn" onclick="navigator.clipboard.writeText(document.getElementById('cert-link-{{ $certificate->id }}').value); this.innerText = @js(__('Copied'));">{{ __('Copy') }}</button>
                                                    </div>
                                                </div>
                                                <div class="btn-list">
                                                    <a href="{{ route('certificates.show', $certificate) }}" target="_blank" class="btn btn-primary"><i class="bx bx-show me-1"></i>{{ __('View and download') }}</a>
                                                    <a href="https://www.linkedin.com/profile/add?startTask=CERTIFICATION_NAME&name={{ urlencode($certificate->course?->title) }}&certId={{ $certificate->code }}&certUrl={{ urlencode(route('certificates.show', $certificate)) }}" target="_blank" rel="noopener" class="btn"><i class="bx bxl-linkedin-square me-1"></i>{{ __('Add to LinkedIn') }}</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12">
                                        <div class="empty">
                                            <div class="empty-icon"><i class="bx bx-certification fs-1"></i></div>
                                            <p class="empty-title">{{ __('No certificates yet') }}</p>
                                            <p class="empty-subtitle text-secondary">{{ __('Finish every lesson of a course to earn its certificate.') }}</p>
                                            <div class="empty-action"><a href="{{ route('home') }}" class="btn btn-primary">{{ __('Continue learning') }}</a></div>
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
