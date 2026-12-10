<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($locale) {
            $request->session()->put('locale', $locale);
        }

        return redirect()->to($user->dashboardUrl());
    }
}
