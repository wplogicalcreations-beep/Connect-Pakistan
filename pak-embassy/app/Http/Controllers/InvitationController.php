<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Services\InvitationService;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    /** The link from the email: it unlocks sign-up for this one person or company in this browser. */
    public function open(Request $request, string $token)
    {
        $invitation = Invitation::findByToken($token);
        $user = $invitation?->user;

        $problem = match (true) {
            !$user => 'This invitation link is not valid. Please use the latest link you received or contact the Embassy.',
            $invitation->completed_at !== null => 'You have already completed your registration. Please log in.',
            $invitation->isExpired() => 'This invitation link has expired. Please contact the Embassy for a new one.',
            default => null,
        };
        if ($problem) {
            return redirect()->route('login')->with('registration_closed', $problem);
        }

        $request->session()->regenerate();
        $request->session()->put(InvitationService::SESSION_KEY, $invitation->id);

        return redirect()->route($user->hasRole('organization_admin') ? 'register.company.signup' : 'register.individual.signup');
    }
}
