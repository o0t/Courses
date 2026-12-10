@extends('layouts.Auth')
@section('title', __('Login'))
@section('content')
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

    @if (config('app.demo_accounts'))
        <div class="hr-text mx-4 mt-0 mb-3">{{ __('Demo accounts') }}</div>
        <div class="card-body pt-0">
            <div class="row g-2">
                @foreach ([
                    ['email' => 'student@student.com', 'label' => 'Student', 'icon' => 'bx-book-reader', 'hint' => 'Sara: progress, streak, quizzes, projects'],
                    ['email' => 'test@test.com', 'label' => 'Teacher', 'icon' => 'bx-chalkboard', 'hint' => 'Omar: courses, students, reviews'],
                    ['email' => 'assistant@raqeeb.test', 'label' => 'Assistant', 'icon' => 'bx-support', 'hint' => 'Nora: answers questions, reviews projects'],
                    ['email' => 'admin@admin.com', 'label' => 'Admin', 'icon' => 'bx-shield-quarter', 'hint' => 'Approve courses, users, reports'],
                ] as $demo)
                    <div class="col-6">
                        <button type="button" class="btn w-100 h-100 flex-column py-3 demo-login" data-email="{{ $demo['email'] }}">
                            <i class="bx {{ $demo['icon'] }} fs-1 mb-1 text-primary"></i>
                            <strong>{{ __($demo['label']) }}</strong>
                            <small class="text-secondary d-block text-wrap" style="white-space: normal">{{ __($demo['hint']) }}</small>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
        @push('scripts')
            <script>
                document.querySelectorAll('.demo-login').forEach(function (button) {
                    button.addEventListener('click', function () {
                        const form = document.getElementById('login-form');
                        form.querySelector('[name=email_username]').value = button.dataset.email;
                        form.querySelector('[name=password]').value = button.dataset.email;
                        form.submit();
                    });
                });
            </script>
        @endpush
    @endif
</div>

@if (Route::has('register'))
    <div class="text-center text-secondary mt-3">
        {{ __("Don't have account yet?") }} <a href="{{ route('register') }}">{{ __('Sign up') }}</a>
    </div>
@endif
@endsection
