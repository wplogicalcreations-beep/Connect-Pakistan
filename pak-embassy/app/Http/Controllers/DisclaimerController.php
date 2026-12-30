<?php

namespace App\Http\Controllers;

use App\Contracts\IRole;
use Illuminate\Http\Request;

/** Asks people whose account was added by staff to accept the disclaimer themselves. */
class DisclaimerController extends Controller
{
    public function show(Request $request)
    {
        if (!$request->user()->mustAcceptDisclaimer()) {
            return redirect($this->home($request));
        }

        $isCompany = $request->user()->hasRole(IRole::ORGANIZATION_ADMIN);

        return view('disclaimer', compact('isCompany'));
    }

    public function accept(Request $request)
    {
        if ($request->user()->mustAcceptDisclaimer()) {
            $request->validate(['disclaimer' => 'accepted'], ['disclaimer.accepted' => 'Please accept the disclaimer to continue.']);
            $request->user()->acceptDisclaimer();
        }

        return redirect()->intended($this->home($request));
    }

    private function home(Request $request): string
    {
        return match (true) {
            $request->user()->hasRole(IRole::ORGANIZATION_ADMIN) => route('company.dashboard'),
            $request->user()->hasRole(IRole::CUSTOMER) => route('user.dashboard'),
            default => route('login'),
        };
    }
}
