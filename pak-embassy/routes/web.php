<?php

use App\Http\Controllers\LovController;
use App\Http\Controllers\SkillController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingRequestController;
use App\Http\Controllers\ContactUsController;
use App\Http\Controllers\DiasporaDashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\JobPostController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\KnowledgeBaseSectionController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\ViewController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\OrganizationAuthController;
use App\Http\Controllers\SuperAdmin\UserManagement\SkilledIndividualController;
use App\Http\Controllers\SuperAdmin\UserManagement\OrganizationController;
use App\Http\Controllers\OrganizationDashboardController;
use App\Http\Controllers\SuperAdmin\ACL\AclController;
use App\Http\Controllers\SuperAdmin\ACL\DepartmentController;
use App\Http\Controllers\SuperAdmin\ACL\UserController;
use App\Http\Controllers\SuperAdmin\MatchMaking\IndividualController;
use App\Http\Controllers\SuperAdmin\MatchMaking\OrganizationController as MatchMakingOrganizationController;
use App\Http\Controllers\SuperAdmin\EventManagementController;
use App\Http\Controllers\SuperAdmin\JobBoardController;
use App\Http\Controllers\SuperAdmin\CRM\DashboardController as CrmDashboardController;
use App\Http\Controllers\SuperAdmin\CRM\LeadsController;
use App\Http\Controllers\SuperAdmin\TemplateController;
use App\Http\Controllers\SuperAdmin\Reports\ReportsManagementController;
use App\Http\Controllers\SuperAdmin\Settings\GeneralSettingController;
use App\Http\Controllers\SuperAdmin\CoworkingSpaceController;
use App\Http\Controllers\WebPagesController;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Artisan;

// Admin-only utility and legacy pages: these previously had no auth check.
Route::middleware(['embassy_auth'])->group(function () {
    Route::get('/clear-all-cache', function () {
        // Clear application cache
        Artisan::call('cache:clear');

        // Clear route cache (fixes "Route not defined" errors)
        Artisan::call('route:clear');

        // Clear config cache
        Artisan::call('config:clear');

        // Clear compiled view files
        Artisan::call('view:clear');

        return response()->json([
            'status' => 'success',
            'message' => 'All caches (application, route, config, and view) have been successfully cleared!'
        ]);
    });

    Route::get('super-admin/dashboard', [DashboardController::class, 'data'])->middleware('can:view_pak_embassy_dashboard');
    Route::get('events', [ViewController::class, 'events']);
    Route::get('departments', [ViewController::class, 'departments']);
    Route::get('add-role', [ViewController::class, 'saveRole'])->middleware(['can:manage_roles', 'can:create_role']);
    Route::get('co-working-space', [ViewController::class, 'coWorkingSpace']);
    Route::get('create-co-working-space', [ViewController::class, 'createCoWorkingSpace'])->middleware(['can:manage_co_workspace', 'can:create_co_workspace']);
});
Route::get('login', [ViewController::class, 'login'])->name('login');
Route::get('invitation/{token}', [InvitationController::class, 'open'])->name('invitation.open');
Route::get('organization-signup', [ViewController::class, 'organizationSignUp'])->name('register.company.signup')->middleware('block.public.registration:organization_admin');
Route::get('diaspora-signup', action: [ViewController::class, 'diasporaSignup'])->middleware('block.public.registration:customer');


Route::get('/user/knowledge-area', action: [ViewController::class, 'knknowledgeArea']);











// profile
Route::get('/user/profile', action: [ViewController::class, 'profile']);


// Company dashboard route











// --------------- Organization Auth ---------------
Route::prefix('organization')->group(function () {
    // Sign-up steps (CR-001: closed to the public, CR-002: open through an invitation)
    Route::middleware('block.public.registration:organization_admin')->group(function () {
        Route::post('company-identity', [OrganizationAuthController::class, 'storeCompanyIdentity'])
            ->name('organization.company-identity');
        Route::post('company-info', [OrganizationAuthController::class, 'storeCompanyInfo'])
            ->name('organization.company-info');
        Route::post('products-info', [OrganizationAuthController::class, 'storeProductsInfo'])
            ->name('organization.products-info');
        Route::post('service-info', [OrganizationAuthController::class, 'storeServiceInfo'])
            ->name('organization.service-info');
        Route::post('store-passcode', [OrganizationAuthController::class, 'storePasscode'])
            ->name('organization.store-passcode');
        Route::post('account-verification', [OrganizationAuthController::class, 'accountVerification'])
            ->name('organization.account-verification');
        Route::post('get-organization-data', [OrganizationAuthController::class, 'getOrganizationData'])
            ->name('organization.get-data');
    });

    // Sign-in for existing accounts
    Route::post('organization-check-email', [OrganizationAuthController::class, 'checkEmail'])
        ->name('organization.checkEmail');
    Route::post('organization-signin', [OrganizationAuthController::class, 'signIn'])
        ->name('organization.signIn');
});
// --------------- Organization Auth ---------------

// Individual Signup
Route::controller(RegistrationController::class)->prefix('')->group(function () {
    Route::controller(RegistrationController::class)->prefix('individual-signup')->middleware('block.public.registration:customer')->group(function () {
        Route::get('', 'diasporaRegistration')
            ->name('register.individual.signup');

        Route::post('/step1', 'storePersonalInfo')
            ->name('register.individual.step1');

        Route::post('/step2', 'storeEmploymentInfo')
            // ->middleware('ensure.registration.step:2')
            ->name('register.individual.step2');

        Route::post('/step3', 'storeEmploymentArea')
            // ->middleware('ensure.registration.step:3')
            ->name('register.individual.step3');
        Route::post('/step5', 'finalizeRegistration')
            // ->middleware('ensure.registration.step:4')
            ->name('register.individual.finalize');
    });
});

Route::middleware(['org_customer_role:customer', 'disclaimer.accepted'])->group(function () {

    Route::get('user/dashboard', [DiasporaDashboardController::class, 'index'])->name('user.dashboard');
    Route::get('/user/knowledge-area', action: [ViewController::class, 'knknowledgeArea']);

    //co-working space
    Route::get('/user/co-work-space', [DiasporaDashboardController::class, 'workSpace'])->name('co-work-space.list');
    Route::get('/user/co-work-space-detail/{space}', [DiasporaDashboardController::class, 'workSpaceDetail']);

    //profile
    Route::get('/user/profile', action: [ViewController::class, 'profile'])->name('user.profile');
    Route::post('/user/logout', [OrganizationAuthController::class, 'logout'])->withoutMiddleware('disclaimer.accepted');
    Route::post('/user/change-passcode', [OrganizationAuthController::class, 'changePasscode'])->name('user.change-passcode');

    // Profile management routes
    Route::prefix('user/profile')->group(function () {
        // Education routes
        Route::post('/education', [App\Http\Controllers\UserProfileController::class, 'storeEducation'])->name('user.education.store');
        Route::get('/education/{id}', [App\Http\Controllers\UserProfileController::class, 'getEducation'])->name('user.education.get');
        Route::put('/education/{id}', [App\Http\Controllers\UserProfileController::class, 'updateEducation'])->name('user.education.update');
        Route::delete('/education/{id}', [App\Http\Controllers\UserProfileController::class, 'deleteEducation'])->name('user.education.delete');

        // Experience routes
        Route::post('/experience', [App\Http\Controllers\UserProfileController::class, 'storeExperience'])->name('user.experience.store');
        Route::get('/experience/{id}', [App\Http\Controllers\UserProfileController::class, 'getExperience'])->name('user.experience.get');
        Route::put('/experience/{id}', [App\Http\Controllers\UserProfileController::class, 'updateExperience'])->name('user.experience.update');
        Route::delete('/experience/{id}', [App\Http\Controllers\UserProfileController::class, 'deleteExperience'])->name('user.experience.delete');

        // Certificate routes
        Route::post('/certificate', [App\Http\Controllers\UserProfileController::class, 'storeCertificate'])->name('user.certificate.store');
        Route::get('/certificate/{id}', [App\Http\Controllers\UserProfileController::class, 'getCertificate'])->name('user.certificate.get');
        Route::put('/certificate/{id}', [App\Http\Controllers\UserProfileController::class, 'updateCertificate'])->name('user.certificate.update');
        Route::delete('/certificate/{id}', [App\Http\Controllers\UserProfileController::class, 'deleteCertificate'])->name('user.certificate.delete');

        // Get profile data
        Route::get('/data', [App\Http\Controllers\UserProfileController::class, 'getProfileData'])->name('user.profile.data');

        // Get countries
        Route::get('/countries', [App\Http\Controllers\UserProfileController::class, 'getCountries'])->name('user.profile.countries');
    });

    // job
    Route::get('/user/discover-job', [DiasporaDashboardController::class, 'discoverJob'])->name('jobs.list');
    Route::get('/user/detail-job/{job}',[DiasporaDashboardController::class, 'detailJob'])->name('job.details');

    //job Applications
    Route::get('/user/applications', [DiasporaDashboardController::class, 'userJobApplications'])->name('applications.list');
    Route::get('/user/job-apply/{job}', [JobApplicationController::class, 'create'])->name("application.create");
    Route::post('/user/job-apply', [JobApplicationController::class, 'store'])->name('application.store');
    Route::get('/user/applied-job', [DiasporaDashboardController::class, 'userJobApplications']);

    // event

    Route::get('/user/your-event', action: [DiasporaDashboardController::class, 'userEvents'])->name('user.events');
    Route::get('/user/event-detail/{event}', [DiasporaDashboardController::class, 'eventDetail'])->name('event.details');
    Route::get('/user/public-event', action: [DiasporaDashboardController::class, 'eventsListing'])->name('events.list');
});

Route::middleware(['org_customer_role:organization_admin', 'disclaimer.accepted'])->group(function () {
    Route::get('company/dashboard', [OrganizationDashboardController::class, 'index'])->name('company.dashboard');
    Route::get('/company/knowledge-area', action: [ViewController::class, 'companyknknowledgeArea']);
    Route::get('/company/discover-job', [OrganizationDashboardController::class, 'companydiscoverJob'])->name('company.jobs.list');
    Route::get('/company/detail-job/{job}', action: [OrganizationDashboardController::class, 'companydetailJob'])->name('company.detail.job');
    Route::get('/company/applied-job',[OrganizationDashboardController::class, 'recieved_applications'])->name('company.recieved.applications');
    Route::get('/company/public-event', [OrganizationDashboardController::class, 'companypublicEvent']);
    Route::get('/company/event-detail/{event}', action: [OrganizationDashboardController::class, 'companyeventDetail'])->name('company.event.details');
    Route::get('/company/your-event',[OrganizationDashboardController::class, 'companyEvents'])->name('company.your.events');
    Route::get('/company/co-work-space',[OrganizationDashboardController::class, 'companyworkSpace'])->name('company.co-work-space.list');
    Route::get('/company/co-work-space-detail/{space}',[OrganizationDashboardController::class, 'companyworkSpaceDetail']);
    Route::get('/company/profile', action: [ViewController::class, 'companyprofile'])->name('company.profile');
    Route::post('/company/logout', [OrganizationAuthController::class, 'logout'])->withoutMiddleware('disclaimer.accepted');
    Route::post('/company/products', [OrganizationAuthController::class, 'updateProducts'])->name('company.products.update');
    Route::post('/company/identity', [OrganizationAuthController::class, 'updateIdentity'])->name('company.identity.update');
    Route::post('/company/information', [OrganizationAuthController::class, 'updateInformation'])->name('company.information.update');
    Route::post('/company/services', [OrganizationAuthController::class, 'updateServices'])->name('company.services.update');
    Route::post('/company/change-passcode', [OrganizationAuthController::class, 'changePasscode'])->name('company.change-passcode');




    Route::get('/company/knowledge-area', action: [ViewController::class, 'companyknknowledgeArea']);

// job
    Route::get('/company/create/job', [JobPostController::class, 'create'])->name('company.create.job');
    Route::post('/company/post-job', [JobPostController::class, 'store'])->name('company.post.job');

});

// Shared by individual and organization users; previously reachable without login.
Route::middleware(['auth', 'disclaimer.accepted'])->group(function () {
    Route::post('/user/event/enroll', [EventController::class, 'enrollEvent'])->name('user.enroll');
    Route::post('/user/co-work-space/booking', [BookingRequestController::class, 'bookingRequest'])->name('user.co-work-space.booking');
});

// Accounts added by staff accept the disclaimer here, once
Route::middleware('auth')->controller(\App\Http\Controllers\DisclaimerController::class)->group(function () {
    Route::get('disclaimer', 'show')->name('disclaimer.show');
    Route::post('disclaimer', 'accept')->name('disclaimer.accept');
});

Route::get('embassy/login', [SuperAdminDashboardController::class, 'loginForm'])->name('dashboard.loginForm');
Route::post('dashboard/signin', [SuperAdminDashboardController::class, 'signin'])->name('dashboard.signin');

// CR-008: every section checks the same permissions as its menu item and buttons.
// "manage_*" opens the section; view, create, edit and delete allow the matching action.
Route::middleware(['embassy_auth'])->group(function () {
    Route::get('dashboard', [SuperAdminDashboardController::class, 'index'])->name('superadmin.dashboard');
    Route::post('embassy/logout', [SuperAdminDashboardController::class, 'logout']);

    // --------------- Logs ---------------
    Route::prefix('logs')->controller(\App\Http\Controllers\LogController::class)->group(function () {
        Route::get('/', 'index')->name('logs.index');
        Route::get('/unread-count', 'getUnreadCount')->name('logs.unread-count');
    });
    // --------------- Logs ---------------

    // --------------- User Management ---------------
    Route::middleware('can:manage_individual_users')->controller(SkilledIndividualController::class)->group(function () {
        Route::get('skilled-individuals', 'index')->name('skilled_individuals.index')->middleware('can:view_individual_users');
        Route::get('skilled-individuals/create', 'create')->name('skilled_individuals.create');
        Route::post('skilled-individuals', 'store')->name('skilled_individuals.store');
        Route::get('skilled-individuals/{id}/edit', 'edit')->name('skilled_individuals.edit')->middleware('can:edit_individual_users');
        Route::put('skilled-individuals/{id}', 'update')->name('skilled_individuals.update')->middleware('can:edit_individual_users');
        Route::patch('skilled-individuals/{id}', 'update')->middleware('can:edit_individual_users');
        Route::post('skilled_individuals/invite', 'invite')->name('skilled_individuals.invite');
        Route::post('skilled-individuals/{id}/resend-invitation', 'resendInvitation')->name('skilled_individuals.resend-invitation');
        Route::get('skilled-individual/details/{id}', 'show')->name('skilled_individuals.show')->middleware('can:view_individual_users');
        Route::post('skilled-individual/update-status', 'updateStatus')->middleware('can:edit_individual_users');
        Route::match(['post', 'delete'], 'skilled-individual/{id}', 'destroy')->name('skilled-individuals.destroy')->middleware('can:delete_individual_users');
    });

    Route::middleware('can:manage_organization_users')->controller(OrganizationController::class)->group(function () {
        Route::get('organizations', 'index')->name('organizations.index')->middleware('can:view_organization_users');
        Route::get('organizations/create', 'create')->name('organizations.create');
        Route::post('organizations', 'store')->name('organizations.store');
        Route::get('organizations/details/{id}', 'show')->name('organizations.show')->middleware('can:view_organization_users');
        Route::get('organizations/{id}/edit', 'edit')->name('organizations.edit')->middleware('can:edit_organization_users');
        Route::put('organizations/{id}', 'update')->name('organizations.update')->middleware('can:edit_organization_users');
        Route::patch('organizations/{id}', 'update')->middleware('can:edit_organization_users');
        Route::post('organizations/invite', 'invite')->name('organizations.invite');
        Route::post('organizations/{id}/resend-invitation', 'resendInvitation')->name('organizations.resend-invitation');
        Route::post('organizations/update-status', 'updateStatus')->middleware('can:edit_organization_users');
        Route::post('organizations/{id}/approve', 'approve')->name('organizations.approve')->middleware('can:edit_organization_users');
        Route::post('organizations/{id}/decline', 'decline')->name('organizations.decline')->middleware('can:edit_organization_users');
        Route::match(['post', 'delete'], 'organizations/{id}', 'destroy')->name('organizations.destroy')->middleware('can:delete_organization_users');
    });
    // --------------- User Management ---------------

    // --------------- Users ---------------
    Route::middleware('can:manage_users')->prefix('users')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->name('users.index')->middleware('can:view_user');
        Route::post('/', 'store')->name('users.store')->middleware('can:create_user');
        Route::put('/{id}', 'update')->name('users.update')->middleware('can:edit_user');
        Route::post('/{id}', 'destroy')->name('users.destroy')->middleware('can:delete_user');
    });
    // --------------- Users ---------------

    // --------------- ACL ---------------
    Route::prefix('acl')->controller(AclController::class)->group(function () {
        Route::get('/', 'index')->name('acl.index')->middleware(['can:manage_roles', 'can:view_role']);
        Route::post('/role', 'storeRole')->name('acl.storeRole')->middleware(['can:manage_roles', 'can:create_role']);
        Route::put('/role/{id}', 'updateRole')->name('acl.updateRole')->middleware(['can:manage_roles', 'can:edit_role']);
        Route::post('/role/{id}', 'deleteRole')->name('acl.deleteRole')->middleware(['can:manage_roles', 'can:delete_role']);
        Route::get('/assign-permissions', 'assignPermissionsForm')->name('acl.assignPermissionsForm')->middleware(['can:manage_permissions', 'can:view_permissions']);
        Route::get('/roles/permissions', 'getPermissions')->name('roles.getPermissions')->middleware(['can:manage_permissions', 'can:view_permissions']);
        Route::post('/assign', 'assignPermissions')->name('acl.assignPermissions')->middleware(['can:manage_permissions', 'can:edit_permissions']);
    });
    // --------------- ACL ---------------

    // --------------- Departments ---------------
    Route::middleware('can:access_departments')->prefix('departments')->controller(DepartmentController::class)->group(function () {
        Route::get('/', 'index')->name('departments.index');
        Route::post('/', 'store')->name('departments.store');
        Route::put('/{id}', 'update')->name('departments.update');
        Route::post('/{id}', 'destroy')->name('departments.destroy');
    });
    // --------------- Departments ---------------

    //LOVs management - Category-based routes
    Route::controller(LovController::class)->prefix('lov')->group(function () {
        // Category-based routes (must come before type routes to avoid conflicts)
        Route::get('category/{category}', 'categoryIndex')->name('lov.category.index');
        
        // Legacy type-based routes (for backward compatibility)
        Route::get('{type}', 'index')->name('lov.index')->middleware('lov.permission:view');
        Route::post('store/{type}', 'store')->name('lov.save')->middleware('lov.permission:create');
        Route::put('update/{lov}', 'update')->name('lov.update')->middleware('lov.permission:edit');
        Route::get('show/{lov}', 'show')->name('lov.show')->middleware('lov.permission:view');
        Route::delete('delete/{lov}', 'destroy')->name('lov.delete')->middleware('lov.permission:delete');
    });

    //Skills management
    Route::middleware('can:manage_skills')->controller(SkillController::class)->prefix('skill')->group(function () {
        Route::get('', 'index')->name('skill.index')->middleware('can:view_skills');
        Route::post('store', 'store')->name('skill.store')->middleware('can:create_skills');
        Route::put('update/{skill}', 'update')->name('skill.update')->middleware('can:edit_skills');
        Route::get('show/{skill}', 'show')->name('skill.show')->middleware('can:view_skills');
        Route::delete('delete/{skill}', 'destroy')->name('skill.delete')->middleware('can:delete_skills');
    });

    // --------------- MatchMaking ---------------
    Route::prefix('match-making')->group(function () {
        Route::post('store-private-event/{type}', [IndividualController::class, 'getPrivateEventForm'])->name('match-making.store-private-event')->middleware('can:create_events');

        Route::middleware(['can:manage_individual_matchmaking', 'can:view_individual_matchmaking'])->prefix('individual')->controller(IndividualController::class)->group(function () {
            Route::get('/', 'index')->name('individual.index');
            Route::get('view-match-making-individual/{user}', 'viewMatchMaking')->name('individual.view-match-making-individual');
        });

        Route::middleware(['can:manage_organization_matchmaking', 'can:view_organization_matchmaking'])->prefix('organization')->controller(MatchMakingOrganizationController::class)->group(function () {
            Route::get('/', 'index')->name('organization.index');
            Route::get('view-match-making-organization/{organization}', 'viewMatchMaking')->name('organization.view-match-making-organization');
        });
    });
    // --------------- MatchMaking ---------------

    // --------------- Events Management ---------------
    Route::middleware('can:manage_events')->prefix('events')->controller(EventManagementController::class)->group(function () {
        Route::get('/', 'index')->name('events.index')->middleware('can:view_events');
        Route::post('/{id}/minutes', 'saveMinutes')->name('events.save-minutes')->middleware('can:edit_events');
        Route::get('/{event}/minutes', 'viewMinutes')->name('events.view-minutes')->middleware('can:view_events');
        Route::get('/{event}', 'viewEvent')->name('events.view')->middleware('can:view_events');
        Route::get('store-event/{type}', 'getEventForm')->name('events.store-event')->middleware('can:create_events');
        Route::post('store-event', 'store')->name('events.store')->middleware('can:create_events')
            ->withoutMiddleware('can:manage_events'); // also used by Matchmaking, which has its own menu
        Route::get('edit-event/{id}/{type}', 'getEditEventForm')->name('events.edit-event')->middleware('can:edit_events');
        Route::post('edit-event/{id}', 'update')->name('events.edit')->middleware('can:edit_events');
        Route::post('/{id}', 'destroy')->name('events.destroy')->middleware('can:delete_events');
        
        // Action Items routes
        Route::get('/action-items/export', 'exportActionItems')->name('events.action-items.export')->middleware('can:view_events');
        Route::get('/{event}/action-items', 'getActionItems')->name('events.action-items')->middleware('can:view_events');
        Route::post('/{event}/action-items', 'storeActionItem')->name('events.action-items.store')->middleware('can:edit_events');
        Route::put('/action-items/{actionItem}', 'updateActionItem')->name('events.action-items.update')->middleware('can:edit_events');
        Route::delete('/action-items/{actionItem}', 'deleteActionItem')->name('events.action-items.delete')->middleware('can:edit_events');
    });
    // --------------- Events Management ---------------

    // --------------- Jobs Board ---------------
    Route::middleware('can:manage_jobs_boards')->prefix('jobs-board')->controller(JobBoardController::class)->group(function () {
        Route::get('/', 'index')->name('jobs-board.index')->middleware('can:view_jobs_boards');
        Route::get('/get-statuses', 'getStatuses')->name('jobs-board.statuses')->middleware('can:edit_jobs_boards');
        Route::post('/update-status', 'updateStatus')->middleware('can:edit_jobs_boards');
    });
    // --------------- Jobs Board ---------------

    // --------------- CRM Dashboard ---------------
    Route::middleware(['can:manage_crm_dashboard', 'can:view_crm_dashboard'])->prefix('crm')->controller(JobBoardController::class)->group(function () {
        Route::prefix('dashboard')->controller(CrmDashboardController::class)->group(function () {
            Route::get('/', 'index')->name('dashboard.index');
            Route::get('/leads/{id}/view', [CrmDashboardController::class, 'view'])->name('dashboard.leads.view');
        });

        Route::prefix('leads')->controller(LeadsController::class)->group(function () {
            Route::get('/', 'index')->name('leads.index');
        });
    });
    // --------------- CRM Dashboard ---------------

    // --------------- Template Management ---------------
    Route::middleware('can:manage_home_page_template')->controller(TemplateController::class)->group(function () {
        Route::get('home-page-template', 'getHomePageTemplates')->name('template-management')->middleware('can:view_home_page_template');
        Route::get('preview-template', 'previewLandingPage')->name('preview-template')->middleware('can:view_home_page_template');
        Route::get('template/setting/{id}/{page}', 'editTemplateSetting')->name('template-setting')->middleware('can:edit_home_page_template');
        Route::post('template/setting/save', 'saveTemplateSetting')->name('save-template-setting')->middleware('can:edit_home_page_template');
    });
    // --------------- Template Management ---------------

    // --------------- Reports Management ---------------
    Route::middleware('can:manage_reports')->controller(ReportsManagementController::class)->group(function () {
        Route::get('users-reports', 'usersReport')->name('users-reports.index')->middleware('can:view_user_registration_report');
        Route::get('jobs-reports', 'jobsReport')->name('jobs-reports.index')->middleware('can:view_job_posting_report');
        Route::get('event-reports', 'eventsReport')->name('event-reports.index')->middleware('can:view_events_report');
        Route::get('match-making-reports', 'matchMakingReport')->name('match-making-reports.index')->middleware('can:view_MATCHMAKING_report');
        Route::get('co-working-space-reports', 'coWorkingSpaceReport')->name('co-working-space-reports.index')->middleware('can:view_co_workspace_report');
    });
    // --------------- Reports Management ---------------

    // --------------- Settings  ---------------
    Route::middleware('can:manage_general_settings')->prefix('settings')->controller(GeneralSettingController::class)->group(function () {
        Route::get('general', 'index')->name('settings.general.index')->middleware('can:view_general_settings');
        Route::post('general', 'store')->name('settings.general.store')->middleware('can:edit_general_settings');
    });
    // --------------- Settings ---------------

    // --------------- Co-working-space  ---------------
    Route::middleware('can:manage_co_workspace')->prefix('co-working-space')->controller(CoworkingSpaceController::class)->group(function () {
        Route::get('/', 'index')->name('co-working-space.index')->middleware('can:view_co_workspace');
        Route::get('/{space}/show', 'show')->name('co-working-space.show')->middleware('can:view_co_workspace');
        Route::get('/{space}/requests', 'spaceRequests')->name('co-working-space.requests')->middleware('can:view_co_workspace_request');
        Route::post('/', 'store')->name('co-working-space.store')->middleware('can:create_co_workspace');
        Route::get('/{space}/edit', 'edit')->name('co-working-space.edit')->middleware('can:edit_co_workspace');
        Route::put('/{space}', 'update')->name('co-working-space.update')->middleware('can:edit_co_workspace');
        Route::delete('/{space}', 'destroy')->name('co-working-space.destroy')->middleware('can:delete_co_workspace');
        Route::patch('/{space}/availability', 'updateAvailability')->name('co-working-space.availability')->middleware('can:edit_co_workspace');
        Route::get('requests', 'spacesRequestIndex')->middleware('can:view_co_workspace_request');
        Route::get('/workspace-enquiry/{id}', 'showEnquiry')->name('co-working-space.enquiry')->middleware('can:view_co_workspace_request');

        // accept or reject enquiry
        Route::post('/workspace-enquiry/{id}/accept', 'acceptEnquiry')->name('co-working-space.accept-enquiry')->middleware('can:approve_co_workspace_request');
        Route::post('/workspace-enquiry/{id}/reject', 'rejectEnquiry')->name('co-working-space.reject-enquiry')->middleware('can:approve_co_workspace_request');
        Route::post('/workspace-enquiry/{id}/in-review', 'inReviewEnquiry')->name('co-working-space.in-review-enquiry')->middleware('can:approve_co_workspace_request');
    });
    // --------------- Co-working-space ---------------

    // --------------- knowledge  ---------------
    
    Route::get('knowledge',[KnowledgeBaseController::class, 'index'])->name('knowledge.index')->middleware(['can:manage_knowledge_base', 'can:view_knowledge_base']);
    Route::get('knowledge/create',[KnowledgeBaseController::class, 'create'])->name('knowledge.create')->middleware(['can:manage_knowledge_base', 'can:create_knowledge_base']);
    Route::post('knowledge/store',[KnowledgeBaseController::class, 'store'])->name('knowledge.store')->middleware(['can:manage_knowledge_base', 'can:create_knowledge_base']);
    Route::get('knowledge/{id}/edit',[KnowledgeBaseController::class, 'edit'])->name('knowledge.edit')->middleware(['can:manage_knowledge_base', 'can:edit_knowledge_base']);
    Route::post('knowledge/{id}/update',[KnowledgeBaseController::class, 'update'])->name('knowledge.update')->middleware(['can:manage_knowledge_base', 'can:edit_knowledge_base']);
    Route::post('knowledge/{id}/update-status',[KnowledgeBaseController::class, 'updateStatus'])->name('knowledge.update-status')->middleware(['can:manage_knowledge_base', 'can:edit_knowledge_base']);
    Route::post('knowledge/{id}/delete',[KnowledgeBaseController::class, 'destroy'])->name('knowledge.destroy')->middleware(['can:manage_knowledge_base', 'can:delete_knowledge_base']);
    Route::get('knowledge/{id}/show',[KnowledgeBaseController::class, 'show'])->name('knowledge.show')->middleware(['can:manage_knowledge_base', 'can:view_knowledge_base']);

    // --------------- knowledge ---------------

    // --------------- knowledge section  ---------------
    
    Route::get('knowledge-section/create',[KnowledgeBaseSectionController::class, 'create'])->name('knowledge.section.create')->middleware(['can:manage_knowledge_base', 'can:create_knowledge_base']);
    Route::post('knowledge-section/store',[KnowledgeBaseSectionController::class, 'store'])->name('knowledge.section.store')->middleware(['can:manage_knowledge_base', 'can:create_knowledge_base']);
    Route::post('knowledge-section/{id}/update',[KnowledgeBaseSectionController::class, 'update'])->name('knowledge.section.update')->middleware(['can:manage_knowledge_base', 'can:edit_knowledge_base']);

    // --------------- knowledge section ---------------
});

Route::post('/contact-us', [ContactUsController::class, 'store'])->name('contact.store');

Route::get('/', [WebPagesController::class, 'home'])->name('home');
Route::get('contact-us', [WebPagesController::class, 'contactUs'])->name('contact');
Route::get('event', [WebPagesController::class, 'event'])->name('event');
Route::get('job-notice-board', [WebPagesController::class, 'jobNoticeBoard'])->name('job');
Route::get('knowledge-base', [WebPagesController::class, 'knowledgeBase'])->name('knowledge');
Route::get('knowledge-base/{id}', [WebPagesController::class, 'knowledgeBaseDetail'])->name('knowledge.detail');

// Route::get('/', [TemplateController::class, 'userHomePage'])->name('home');
// Route::get('contact-us', [TemplateController::class, 'contactUs'])->name('contact');

Route::get('/check-version', function () {
    return response()->json([
        'php_version' => phpversion(),
        'laravel_version' => app()->version(),
    ]);
});
