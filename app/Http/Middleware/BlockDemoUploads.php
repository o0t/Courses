<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the public demo from storing any file: every request that carries one is turned back.
 */
class BlockDemoUploads
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.demo_accounts') || $request->allFiles() === []) {
            return $next($request);
        }

        $message = __('Uploading files is turned off in the demo.');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], Response::HTTP_FORBIDDEN);
        }

        toast($message, 'error');

        return redirect()->back()->withInput($request->except(array_keys($request->allFiles())));
    }
}
