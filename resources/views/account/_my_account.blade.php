@extends('layouts.app')
@section('title',__('Account Settings'))
@section('content')

    {{-- Content --}}
    <div class="page-wrapper">
        <x-page-header :title="__('Account Settings')" />
        <!-- Page body -->
        <div class="page-body">
          <div class="container-xl">
            <div class="card">
              <div class="row g-0">
                @include('account._nav')
                <div class="col-12 col-md-9 d-flex flex-column">
                    @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                    <form action="{{ route('account.settings.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <h2 class="mb-4">{{ __('My Account') }}</h2>
                            <h3 class="card-title">{{ __('Profile Details') }}</h3>
                            <div class="row align-items-center">
                            <div class="col-auto">
                                <x-avatar :user="Auth::user()" size="xl" />
                            </div>
                            <div class="col-auto">
                                <input type="file" name="avatar" class="form-control" accept="image/png,image/jpeg">
                                @error('avatar')
                                    <div class="form-text text-danger">{{ $errors->first('avatar') }}</div>
                                @enderror
                            </div>
                            </div>
                            <div class="hr"></div>

                            <div class="row g-3">
                            <div class="col-md">
                                <div class="form-label">{{ __('First Name') }}</div>
                                <input type="text" class="form-control" name="first_name" value="{{ old('first_name', Auth::user()->first_name) }}">
                                @error('first_name')
                                    <div class="form-text text-danger">{{ $errors->first('first_name') }}</div>
                                @enderror
                            </div>
                            <div class="col-md">
                                <div class="form-label">{{ __('Last Name') }}</div>
                                <input type="text" class="form-control" name="last_name" value="{{ old('last_name', Auth::user()->last_name) }}">
                                @error('last_name')
                                    <div class="form-text text-danger">{{ $errors->first('last_name') }}</div>
                                @enderror
                            </div>
                            <div class="col-md">
                                <div class="form-label">{{ __('username') }}</div>
                                <input type="text" class="form-control" name="username" value="{{ old('username', Auth::user()->username) }}" @readonly($identityLocked)>
                                @error('username')
                                    <div class="form-text text-danger">{{ $errors->first('username') }}</div>
                                @enderror
                            </div>
                            </div>

                            <br>

                            <div class="row g-3">
                                <div class="col-md-6">
                                <div class="form-label">{{ __('Phone') }} <span class="text-secondary small">({{ __('optional') }})</span></div>
                                <input type="tel" class="form-control" name="phone" placeholder="05xxxxxxxx" dir="ltr" value="{{ old('phone', Auth::user()->phone) }}">
                                @error('phone')
                                    <div class="form-text text-danger">{{ $errors->first('phone') }}</div>
                                @enderror
                                </div>

                                <div class="col-md-6">
                                    <div class="form-label">{{ __('Email') }}</div>
                                    <input type="email" class="form-control" name="email" value="{{ old('email', Auth::user()->email) }}" @readonly($identityLocked)>
                                    @if ($identityLocked)
                                        <div class="form-text">{{ __('Demo accounts keep their email and username so everyone can sign in.') }}</div>
                                    @endif
                                    @error('email')
                                        <div class="form-text text-danger">{{ $errors->first('email') }}</div>
                                    @enderror
                                </div>
                            </div>


                            <br>

                            <div class="col-md-12">
                                <div class="mb-3 mb-0">
                                <label class="form-label">{{ __('About Me') }}</label>
                                <textarea rows="4" class="form-control" name="about" placeholder="....">{{ old('about', Auth::user()->about) }}</textarea>
                                @error('about')
                                    <div class="form-text text-danger">{{ $errors->first('about') }}</div>
                                @enderror
                                </div>
                            </div>




                            {{-- <h3 class="card-title mt-4">Password</h3>
                            <p class="card-subtitle">You can set a permanent password if you don't want to use temporary login codes.</p>
                            <div>
                            <a href="#" class="btn">
                                Set new password
                            </a>
                            </div> --}}
                            <h3 class="card-title mt-4">{{ __('Public profile') }}</h3>
                            <p class="card-subtitle">{{ __('Making your profile public means that anyone will be able to find you.') }}</p>
                            <div>
                            <label class="form-check form-switch form-switch-lg">
                                @if (Auth::user()->public_profile == 'on')
                                    <input class="form-check-input" type="checkbox" name="public_profile" checked>
                                @else
                                    <input class="form-check-input" type="checkbox" name="public_profile">
                                @endif
                                <span class="form-check-label form-check-label-on">{{ __("You're currently visible") }}</span>
                                <span class="form-check-label form-check-label-off">{{ __("You're currently invisible") }}</span>
                            </label>
                            </div>

                        </div>

                        <div class="card-footer bg-transparent mt-auto text-end">
                            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>{{ __('Save changes') }}</button>
                        </div>
                    </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    {{-- Content / End --}}
@endsection
