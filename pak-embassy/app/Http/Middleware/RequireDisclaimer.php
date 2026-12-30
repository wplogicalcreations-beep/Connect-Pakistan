<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CR-006 / CR-015: an individual or company whose account was added by staff never saw the
 * disclaimer of the registration form, so they accept it before using their account.
 */
class RequireDisclaimer
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()?->mustAcceptDisclaimer()) {
            return $next($request);
        }

        if ($request->isMethodSafe() && !$request->expectsJson()) {
            return redirect()->guest(route('disclaimer.show'));
        }

        $message = 'Please accept the disclaimer before using your account.';

        return response()->json(['message' => $message, 'error' => $message], 403);
    }
}
