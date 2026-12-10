<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * The login form has one field that takes an email address or a username.
     */
    public function username(): string
    {
        return 'email_username';
    }

    /**
     * @return array{email?: string, username?: string, password: string}
     */
    protected function credentials(Request $request): array
    {
        $login = (string) $request->input('email_username');
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        return [$field => $login, 'password' => (string) $request->input('password')];
    }

    /**
     * Each role lands on its own dashboard.
     */
    public function redirectPath(): string
    {
        return Auth::user()?->dashboardUrl() ?? '/home';
    }

    /**
     * Refuse to sign in a suspended account.
     */
    protected function authenticated(Request $request, User $user): ?RedirectResponse
    {
        if ($user->isSuspended()) {
            $this->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                $this->username() => [__('This account is suspended. Contact support for help.')],
            ]);
        }

        return null;
    }
}
