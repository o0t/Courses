@extends('layouts.Auth')
@section('title', __('Register'))
@section('content')
<form class="card card-md" method="POST" action="{{ route('register') }}" autocomplete="off">
    @csrf
    <div class="card-body">
        <h2 class="card-title text-center mb-4">{{ __('Create new account') }}</h2>

        <div class="row g-3">
            @foreach ([
                ['first_name', 'First Name', 'text', 'col-6', 'given-name'],
                ['last_name', 'Last Name', 'text', 'col-6', 'family-name'],
                ['username', 'Username', 'text', 'col-12', 'username'],
                ['email', 'Email Address', 'email', 'col-12', 'email'],
            ] as [$name, $label, $type, $col, $autocomplete])
                <div class="{{ $col }}">
                    <label class="form-label required" for="{{ $name }}">{{ __($label) }}</label>
                    <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}" required autocomplete="{{ $autocomplete }}"
                           class="form-control @error($name) is-invalid @enderror">
                    @error($name)
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            @endforeach

            <div class="col-6">
                <label class="form-label required" for="password">{{ __('Password') }}</label>
                <input id="password" type="password" name="password" required autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-6">
                <label class="form-label required" for="password-confirm">{{ __('Confirm Password') }}</label>
                <input id="password-confirm" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
            </div>
        </div>

        <div class="form-footer">
            <button type="submit" class="btn btn-primary w-100">{{ __('Create new account') }}</button>
        </div>
    </div>
</form>
<div class="text-center text-secondary mt-3">
    {{ __('Already have account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a>
</div>
@endsection
