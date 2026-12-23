<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The devices signed in to the member's account, with a way to sign the others out.
 * Works when sessions are stored in the database (SESSION_DRIVER=database).
 * Visitors share the demo accounts, so there each one sees only their own device and cannot sign the others out.
 */
class SessionController extends Controller
{
    public function index(Request $request): View
    {
        $supported = config('session.driver') === 'database';

        $sessions = $supported
            ? DB::table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->id)
                ->when(DemoLoginController::isDemoAccount($request->user()), fn (Builder $query) => $query->where('id', $request->session()->getId()))
                ->orderByDesc('last_activity')
                ->get()
                ->map(fn (object $session) => (object) [
                    'device' => $this->describeAgent((string) $session->user_agent),
                    'ip' => $session->ip_address,
                    'lastActive' => Carbon::createFromTimestamp($session->last_activity),
                    'isCurrent' => $session->id === $request->session()->getId(),
                ])
            : collect();

        return view('account.sessions', compact('sessions', 'supported'));
    }

    public function destroyOthers(Request $request): RedirectResponse
    {
        if (DemoLoginController::isDemoAccount($request->user())) {
            toast(__('The shared demo accounts cannot be changed.'), 'error');

            return redirect()->route('account.sessions');
        }

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        toast(__('Signed out of your other devices'), 'success');

        return redirect()->route('account.sessions');
    }

    /**
     * @return array{browser: string, platform: string, mobile: bool}
     */
    private function describeAgent(string $agent): array
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => __('Unknown browser'),
        };

        $platform = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => __('Unknown system'),
        };

        return ['browser' => $browser, 'platform' => $platform, 'mobile' => (bool) preg_match('/Mobile|Android|iPhone/', $agent)];
    }
}
