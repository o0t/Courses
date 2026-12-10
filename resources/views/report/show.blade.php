@extends('layouts.app')
@section('title', $report->title)
@section('content')
<div class="page-wrapper">
    <x-page-header :pretitle="__('Help and support')" :title="$report->title">
        <x-slot:actions>
            <a href="{{ route('report') }}" class="btn btn-ghost-light"><i class="bx bx-arrow-back me-1 rtl-flip"></i>{{ __('All tickets') }}</a>
            @unless ($report->isResolved())
                <form action="{{ route('report.resolve', $report) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="btn btn-outline-light"><i class="bx bx-check me-1"></i>{{ __('My problem is solved') }}</button>
                </form>
            @endunless
        </x-slot:actions>
    </x-page-header>

    <div class="page-body">
        <div class="container-xl">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    @include('report._thread', ['replyRoute' => route('report.reply', $report), 'attachmentRoute' => null])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
