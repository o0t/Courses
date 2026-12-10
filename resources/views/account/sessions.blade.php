@extends('layouts.app')
@section('title', __('Signed-in devices'))
@section('content')
<div class="page-wrapper">
    <x-page-header :title="__('Signed-in devices')" :subtitle="__('Where your account is open right now')" />
    <div class="page-body">
        <div class="container-xl">
            <div class="card">
                <div class="row g-0">
                    @include('account._nav')
                    <div class="col-12 col-md-9">
                        <div class="card-body">
                            @unless ($supported)
                                <div class="alert alert-info mb-0">{{ __('The device list needs sessions stored in the database (SESSION_DRIVER=database).') }}</div>
                            @else
                                <div class="list-group mb-3">
                                    @foreach ($sessions as $session)
                                        <div class="list-group-item d-flex gap-3 align-items-center">
                                            <span class="avatar bg-secondary-lt"><i class="bx {{ $session->device['mobile'] ? 'bx-mobile' : 'bx-desktop' }} fs-2"></i></span>
                                            <div class="flex-fill">
                                                <div class="fw-bold">{{ $session->device['browser'] }} · {{ $session->device['platform'] }}</div>
                                                <div class="text-secondary small"><span dir="ltr">{{ $session->ip }}</span> · {{ $session->lastActive->diffForHumans() }}</div>
                                            </div>
                                            @if ($session->isCurrent)
                                                <span class="badge bg-green-lt">{{ __('This device') }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                @if ($sessions->count() > 1)
                                    <form action="{{ route('account.sessions.destroy') }}" method="POST" data-no-live>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger"><i class="bx bx-log-out me-1"></i>{{ __('Sign out of all other devices') }}</button>
                                    </form>
                                @endif
                            @endunless
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
