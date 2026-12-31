<?php

namespace App\Http\Controllers;

use App\Services\SuperAdmin\CoworkingSpaceService;
use App\Models\Lov;
use App\Models\LovType;
use App\Models\Organization;
use App\Models\User;
use App\Services\OrganizationAuthService;
use Illuminate\Http\Request;
use App\Models\Skill;
use Illuminate\Support\Facades\Auth;

class ViewController extends Controller
{
    public function events(Request $request)
    {
        return view('super-admin.events.index');
    }

    public function departments(Request $request)
    {
        return view('super-admin.Acl.skills.index');
    }

    public function saveRole(Request $request)
    {
        // Legacy URL; roles and permissions are managed on the ACL page.
        return redirect()->route('acl.assignPermissionsForm');
    }

    public function coWorkingSpace(Request $request)
    {
        return view('super-admin.co-working-space.index');
    }

    public function createCoWorkingSpace(Request $request)
    {
        return view('super-admin.co-working-space.create', ['facilities' => app(CoworkingSpaceService::class)->facilities()]);
    }

    public function login(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();
            $userRole = Auth::user()->roles->first()->name ?? null;
            switch ($userRole) {
                case 'organization_admin':
                    return redirect()->route('company.dashboard');
                case 'customer':
                    return redirect()->route('user.dashboard');
            }
        }

        return view('login');
    }

    public function organizationSignUp(Request $request)
    {
        $industryAreas = Lov::lovsByType(LovType::INDUSTRY_TYPE_KSA);
        $serviceDomains = Lov::lovsByType(LovType::SERVICE_DOMAIN);
        $skills = Skill::where('is_active', true)->where('type', 'business')->get();

        // What the Embassy entered, plus anything saved on an earlier visit
        $saved = app(OrganizationAuthService::class)->getOrganizationData($request->attributes->get('invitee')->organization->id);

        return view('organization-signup.index', compact('industryAreas', 'serviceDomains', 'skills', 'saved'));
    }

    public function diasporaSignup(Request $request)
    {
        // Legacy URL: the form needs lookup data that only the registration controller provides.
        return redirect()->route('register.individual.signup');
    }

// User dashboard
    public function userDashboard(Request $request)
    {
        return view('user-dashboard.dashboard.index');
    }

    public function knknowledgeArea(Request $request)
    {
        return view('user-dashboard.dashboard.knowledge-area');
    }

    public function discoverJob(Request $request)
    {
        return view('user-dashboard.job-board.discover-job');
    }

    public function detailJob(Request $request)
    {
        return view('user-dashboard.job-board.job-detail');
    }

    public function jobApply(Request $request)
    {
        return view('user-dashboard.job-board.job-apply');
    }

    public function appliedJob(Request $request)
    {
        return view('user-dashboard.job-board.applied-job');
    }

    public function publicEvent(Request $request)
    {
        return view('user-dashboard.event.public-event');
    }

    public function eventDetail(Request $request)
    {
        return view('user-dashboard.event.event-detail');
    }

    public function yourEvent(Request $request)
    {
        return view('user-dashboard.event.your-event');
    }

    public function workSpace(Request $request)
    {
        return view('user-dashboard.work-space.co-work-space');
    }

    public function workSpaceDetail(Request $request)
    {
        return view('user-dashboard.work-space.work-space-detail');
    }

    public function profile(Request $request)
    {
        return view('user-dashboard.profile');
    }

    // Company dashboard
    public function companyDashboard(Request $request)
    {
        return view('company-dashboard.dashboard.index');
    }

    public function companyknknowledgeArea(Request $request)
    {
        return view('company-dashboard.dashboard.knowledge-area');
    }

    public function companydiscoverJob(Request $request)
    {
        return view('company-dashboard.job-board.discover-job');
    }

    public function companydetailJob(Request $request)
    {
        return view('company-dashboard.job-board.job-detail');
    }

    public function companyjobApply(Request $request)
    {
        return view('company-dashboard.job-board.job-apply');
    }

    public function companyappliedJob(Request $request)
    {
        return view('company-dashboard.job-board.applied-job');
    }

    public function companypostJob(Request $request)
    {
        return view('company-dashboard.job-board.post-job');
    }

    public function companypublicEvent(Request $request)
    {
        return view('company-dashboard.event.public-event');
    }

    public function companyeventDetail(Request $request)
    {
        return view('company-dashboard.event.event-detail');
    }

    public function companyyourEvent(Request $request)
    {
        return view('company-dashboard.event.your-event');
    }

    public function companyworkSpace(Request $request)
    {
        return view('company-dashboard.work-space.co-work-space');
    }

    public function companyworkSpaceDetail(Request $request)
    {
        return view('company-dashboard.work-space.work-space-detail');
    }

    public function companyprofile(Request $request)
    {
        $user = User::find(Auth::id());
        $organization = $user->organization ?? Organization::where('ceo_email',$user->email)->first();
        $industryAreas = Lov::lovsByType(LovType::INDUSTRY_TYPE_KSA);
        $serviceDomains = Lov::lovsByType(LovType::SERVICE_DOMAIN);
        $skills = Skill::where('is_active', true)->where('type', 'business')->get();

        return view('company-dashboard.profile', compact('user', 'organization', 'industryAreas', 'serviceDomains', 'skills'));
    }
}
