@extends('layouts.app')
@section('title', __('Verify a certificate'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('Verify a certificate')" :subtitle="__('Enter the certificate ID printed on the certificate')" />
    <div class="page-body">
        <div class="container-tight">
            <form method="GET" action="{{ route('certificates.verify') }}" class="card">
                <div class="card-body">
                    @if ($notFound)
                        <div class="alert alert-danger">{{ __('No certificate has the ID :code.', ['code' => $code]) }}</div>
                    @endif
                    <label class="form-label" for="certificate-code">{{ __('Certificate ID') }}</label>
                    <input type="text" id="certificate-code" name="code" value="{{ $code ?? '' }}" class="form-control mb-3" placeholder="RQB-XXXX-XXXX" dir="ltr" required maxlength="20">
                    <button type="submit" class="btn btn-primary w-100"><i class="bx bx-search me-1"></i>{{ __('Verify') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
