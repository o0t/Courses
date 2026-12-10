@extends('layouts.Auth')
@section('title', config('app.demo_accounts') ? __('Try the demo') : __('Login'))
@section('content')
@if (config('app.demo_accounts'))
    <div class="card card-md">
        <div class="card-body text-center pb-2">
            <h2 class="h2 mb-2">{{ __('Try the demo') }}</h2>
            <p class="text-secondary mb-0">{{ __('Pick an account to explore the platform. Every account has real, connected data.') }}</p>
        </div>
        <div class="card-body">
            <div class="row g-2">
                @foreach ([
                    'student' => ['label' => 'Student', 'icon' => 'bx-book-reader', 'hint' => 'Sara: progress, streak, quizzes, projects'],
                    'teacher' => ['label' => 'Teacher', 'icon' => 'bx-chalkboard', 'hint' => 'Omar: courses, students, reviews'],
                    'assistant' => ['label' => 'Assistant', 'icon' => 'bx-support', 'hint' => 'Nora: answers questions, reviews projects'],
                    'admin' => ['label' => 'Admin', 'icon' => 'bx-shield-quarter', 'hint' => 'Approve courses, users, reports'],
                ] as $account => $demo)
                    <div class="col-6">
                        <form action="{{ route('demo.login', $account) }}" method="POST" class="h-100" data-no-live>
                            @csrf
                            <button type="submit" class="btn w-100 h-100 flex-column py-3 demo-login" data-account="{{ $account }}">
                                <i class="bx {{ $demo['icon'] }} fs-2 mb-1 text-primary"></i>
                                <strong>{{ __($demo['label']) }}</strong>
                                <small class="text-secondary d-block text-wrap mt-1" style="white-space: normal">{{ __($demo['hint']) }}</small>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card-footer text-center text-secondary small">
            <i class="bx bx-info-circle me-1"></i>{{ __('This is a demo. Data resets from time to time.') }}
        </div>
    </div>
@else
<div class="card card-md">
    <div class="card-body">
        <h2 class="h2 text-center mb-4">{{ __('Login to your account') }}</h2>
        <form method="POST" action="{{ route('login') }}" id="login-form" autocomplete="off">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email_username">{{ __('Email Address or UserName') }}</label>
                <input id="email_username" type="text" name="email_username" value="{{ old('email_username') }}" required autofocus autocomplete="username"
                       class="form-control @error('email_username') is-invalid @enderror" placeholder="you@example.com">
                @error('email_username')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-2">
                <label class="form-label" for="password">
                    {{ __('Password') }}
                    @if (Route::has('password.request'))
                        <span class="form-label-description"><a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a></span>
                    @endif
                </label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="form-control @error('password') is-invalid @enderror">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-check">
                    <input type="checkbox" class="form-check-input" name="remember" @checked(old('remember'))>
                    <span class="form-check-label">{{ __('Remember me') }}</span>
                </label>
            </div>

            <div class="form-footer">
                <button type="submit" class="btn btn-primary w-100">{{ __('Login') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
