{{-- Invites a first-time visitor to try the demo. Shown once per browser, to guests only. --}}
@if (config('app.demo_accounts') && auth()->guest() && ! request()->routeIs('certificates.*'))
    <div class="modal modal-blur fade" id="demo-welcome" tabindex="-1" aria-labelledby="demo-welcome-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                <div class="modal-body text-center pt-4 pb-2">
                    <span class="avatar avatar-lg bg-blue-lt mb-3"><i class="bx bx-play-circle fs-1"></i></span>
                    <h2 class="h2 mb-2" id="demo-welcome-title">{{ __('Welcome to Raqeeb! Try the demo') }}</h2>
                    <p class="text-secondary mb-0">{{ __('Pick an account to explore the platform. No sign-up needed.') }}</p>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                        <div class="btn-group" role="group" aria-label="{{ __('Language') }}">
                            @foreach (['ar' => 'العربية', 'en' => 'English'] as $locale => $language)
                                <a href="{{ url('lan/'.$locale) }}" lang="{{ $locale }}" data-welcome-language
                                    @class(['btn btn-sm', 'btn-primary' => app()->getLocale() === $locale])
                                    @if (app()->getLocale() === $locale) aria-current="true" @endif>{{ $language }}</a>
                            @endforeach
                        </div>
                        <div class="btn-group" role="group" aria-label="{{ __('Appearance') }}">
                            <button type="button" class="btn btn-sm" data-welcome-theme="light"><i class="bx bx-sun me-1"></i>{{ __('Light') }}</button>
                            <button type="button" class="btn btn-sm" data-welcome-theme="dark"><i class="bx bx-moon me-1"></i>{{ __('Dark') }}</button>
                        </div>
                    </div>
                    @include('auth._demo-accounts')
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-ghost-secondary" data-bs-dismiss="modal">{{ __('Browse as a guest') }}</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const key = 'demo-welcome-seen';
            const modal = document.getElementById('demo-welcome');
            const themeButtons = modal.querySelectorAll('[data-welcome-theme]');

            const markTheme = function () {
                const current = document.body.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
                themeButtons.forEach(function (button) {
                    const active = button.dataset.welcomeTheme === current;
                    button.classList.toggle('btn-primary', active);
                    button.setAttribute('aria-pressed', active);
                });
            };

            themeButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    // The same key and attribute that demo-theme.min.js reads on every page.
                    localStorage.setItem('tablerTheme', button.dataset.welcomeTheme);
                    if (button.dataset.welcomeTheme === 'dark') {
                        document.body.setAttribute('data-bs-theme', 'dark');
                    } else {
                        document.body.removeAttribute('data-bs-theme');
                    }
                    markTheme();
                });
            });

            // Changing the language reloads the page, so let the window open once more.
            modal.querySelectorAll('[data-welcome-language]').forEach(function (link) {
                link.addEventListener('click', function () { localStorage.removeItem(key); });
            });

            markTheme();

            try {
                if (localStorage.getItem(key)) { return; }
                localStorage.setItem(key, '1');
            } catch (error) {
                return; // Without storage it would open on every page.
            }

            window.bootstrap?.Modal.getOrCreateInstance(modal).show();
        });
    </script>
@endif
