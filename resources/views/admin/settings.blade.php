@extends('admin._layout')
@section('title', __('Settings'))
@section('admin-title', __('Settings'))
@section('admin-content')
<form action="{{ route('admin.settings.update') }}" method="POST">
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">{{ __('Site notice') }}</h3>
                        <div class="text-secondary small">{{ __('Shown at the top of every page. Leave it empty to hide it.') }}</div>
                    </div>
                </div>
                <div class="card-body">
                    @foreach (['en' => 'English', 'ar' => 'العربية'] as $locale => $language)
                        <label class="form-label" for="notice-{{ $locale }}">{{ $language }}</label>
                        <input id="notice-{{ $locale }}" name="announcement[{{ $locale }}]" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" maxlength="300" value="{{ old('announcement.'.$locale, $announcement[$locale] ?? '') }}" class="form-control mb-3">
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title">{{ __('Demo mode') }}</h3></div>
                <div class="card-body">
                    <label class="form-check form-switch">
                        <input type="hidden" name="demo_accounts" value="0">
                        <input class="form-check-input" type="checkbox" name="demo_accounts" value="1" @checked(old('demo_accounts', $demoAccounts)) @disabled($demoLocked)>
                        <span class="form-check-label">{{ __('Sign in with one click to the demo accounts') }}</span>
                    </label>
                    <div class="text-secondary small">{{ $demoLocked ? __('The shared demo admin cannot turn demo mode off.') : __('When this is off, the normal sign-in form comes back.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">{{ __('Frequently asked questions') }}</h3>
                        <div class="text-secondary small">{{ __('One question per line: Question :: Answer. Leave it empty to show the default questions.') }}</div>
                    </div>
                </div>
                <div class="card-body row g-3">
                    @foreach (['en' => 'English', 'ar' => 'العربية'] as $locale => $language)
                        <div class="col-lg-6">
                            <label class="form-label" for="faq-{{ $locale }}">{{ $language }}</label>
                            <textarea id="faq-{{ $locale }}" name="faq[{{ $locale }}]" rows="8" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" class="form-control">{{ old('faq.'.$locale, $faq[$locale]) }}</textarea>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <div class="mt-3 text-end">
        <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>{{ __('Save') }}</button>
    </div>
</form>
@endsection
