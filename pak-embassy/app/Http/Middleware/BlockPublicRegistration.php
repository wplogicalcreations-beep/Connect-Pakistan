<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CR-001: individuals and companies cannot register themselves.
 * Onboarding is started by authorized Embassy staff from the admin portal.
 */
class BlockPublicRegistration
{
    public const MESSAGE = 'Registration is by invitation only. Please contact the Embassy to request access.';

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD'], true) && !$request->expectsJson()) {
            return redirect()->route('login')->with('registration_closed', self::MESSAGE);
        }

        return response()->json(['message' => self::MESSAGE, 'error' => self::MESSAGE], 403);
    }
}
