<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * One click signs a visitor in to a demo account. Only available while demo mode is on.
 */
class DemoLoginController extends Controller
{
    /**
     * The demo accounts, by the role shown on the demo page.
     *
     * @var array<string, string>
     */
    public const ACCOUNTS = [
        'student' => 'student@student.com',
        'teacher' => 'test@test.com',
        'assistant' => 'assistant@raqeeb.test',
        'admin' => 'admin@admin.com',
    ];

    public function __invoke(Request $request, string $account): RedirectResponse
    {
        abort_unless(config('app.demo_accounts') && isset(self::ACCOUNTS[$account]), 404);

        $user = User::where('email', self::ACCOUNTS[$account])->firstOrFail();
        abort_if($user->isSuspended(), 403);

        $locale = $request->session()->get('locale');
        $coursePage = self::intendedCoursePage($request);

        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($locale) {
            $request->session()->put('locale', $locale);
        }

        $request->session()->forget('url.intended');

        return redirect()->to($coursePage ?? $user->dashboardUrl());
    }

    /**
     * The course or checkout page a guest was on when asked to sign in. Other pages may belong to another role, so they are ignored.
     */
    public static function intendedCoursePage(Request $request): ?string
    {
        $url = (string) $request->session()->get('url.intended');

        return Str::is(url('course/*'), $url) && ! Str::contains($url, '/content') ? $url : null;
    }

    public static function isDemoAccount(User $user): bool
    {
        return config('app.demo_accounts') && in_array($user->email, self::ACCOUNTS, true);
    }
}
