<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class Localization
{
    public const array LOCALES = ['ar', 'en'];

    /**
     * Uses the visitor's chosen language. A shared link can choose it too, with ?lang=ar or ?lang=en.
     *
     * @param  Closure(Request): (Response|RedirectResponse)  $next
     * @return Response|RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (in_array($request->query('lang'), self::LOCALES, true)) {
            Session::put('locale', $request->query('lang'));
        }

        if (Session::has('locale')) {
            App::setLocale(Session::get('locale'));
        }

        return $next($request);
    }
}
