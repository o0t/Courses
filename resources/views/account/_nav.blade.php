<div class="col-12 col-md-3 border-end account-nav">
    <div class="card-body">
        <h4 class="subheader d-none d-md-block">{{ __('Settings') }}</h4>
        <div class="list-group list-group-transparent">
            <a href="{{ route('account.settings') }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2', 'active' => request()->routeIs('account.settings')])>
                <i class="bx bx-user"></i>{{ __('My Account') }}
            </a>
            <a href="{{ route('account.courses') }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2', 'active' => request()->routeIs('account.courses')])>
                <i class="bx bx-book-reader"></i>{{ __('My courses') }}
            </a>
            <a href="{{ route('account.activity') }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2', 'active' => request()->routeIs('account.activity')])>
                <i class="bx bx-pulse"></i>{{ __('My activity') }}
            </a>
            <a href="{{ route('account.projects') }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2', 'active' => request()->routeIs('account.projects')])>
                <i class="bx bx-rocket"></i>{{ __('My projects and reviews') }}
            </a>
            <a href="{{ route('account.certificates') }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2', 'active' => request()->routeIs('account.certificates')])>
                <i class="bx bx-certification"></i>{{ __('My certificates') }}
            </a>
            <a href="{{ route('account.invoices') }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2', 'active' => request()->routeIs('account.invoices*')])>
                <i class="bx bx-receipt"></i>{{ __('Purchases and invoices') }}
            </a>
            <a href="{{ route('account.sessions') }}" @class(['list-group-item list-group-item-action d-flex align-items-center gap-2', 'active' => request()->routeIs('account.sessions')])>
                <i class="bx bx-devices"></i>{{ __('Signed-in devices') }}
            </a>
            <a href="{{ route('report') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                <i class="bx bx-support"></i>{{ __('Help and support') }}
            </a>
        </div>
    </div>
</div>
