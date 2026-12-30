<?php

namespace App\Http\Middleware;

use App\Services\InvitationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CR-001: individuals and companies cannot register themselves.
 * Onboarding is started by authorized Embassy staff from the admin portal.
 * CR-002: someone who opened their invitation link may register, and only themselves:
 * the account always comes from the invitation, never from what the browser sends.
 */
class BlockPublicRegistration
{
    public const MESSAGE = 'Registration is by invitation only. Please contact the Embassy to request access.';

    public function __construct(private InvitationService $invitations)
    {
    }

    /** @param string $role the kind of account this page or step registers */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $invitee = $this->invitations->currentInvitee($role);
        $company = $role === 'organization_admin' ? $invitee?->organization : null;

        if ($invitee && ($company || $role === 'customer')) {
            $request->merge($company
                ? ['organization_id' => $company->id]
                : ['user_id' => $invitee->id, 'email' => $invitee->email]);
            $request->attributes->set('invitee', $invitee);

            $response = $next($request);

            // Counted from the first saved step: mail scanners open links without anyone being there
            if (!$request->isMethodSafe() && $response->isSuccessful()) {
                $invitee->invitation()->whereNull('started_at')->update(['started_at' => now()]);
            }

            return $response;
        }

        if (in_array($request->method(), ['GET', 'HEAD'], true) && !$request->expectsJson()) {
            return redirect()->route('login')->with('registration_closed', self::MESSAGE);
        }

        return response()->json(['message' => self::MESSAGE, 'error' => self::MESSAGE], 403);
    }
}
