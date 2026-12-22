<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hides pages with real visitor data in the public demo, where anyone can sign in as the admin.
 */
class HideInDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if((bool) config('app.demo_accounts'), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
