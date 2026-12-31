<?php

namespace Tests\Feature;

use App\Models\Lov;
use App\Models\LovType;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** CR-001: public sign-up is closed; only authorized Embassy staff can onboard. */
class RestrictPublicRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSCODE = '482913';

    public static function signupPages(): array
    {
        return [['organization-signup'], ['diaspora-signup'], ['individual-signup']];
    }

    public static function signupEndpoints(): array
    {
        return array_map(fn ($uri) => [$uri], [
            'organization/company-identity', 'organization/company-info', 'organization/products-info',
            'organization/service-info', 'organization/store-passcode', 'organization/account-verification',
            'organization/get-organization-data',
            'individual-signup/step1', 'individual-signup/step2', 'individual-signup/step3', 'individual-signup/step5',
        ]);
    }

    public static function onboarding(): array
    {
        return [
            ['get', 'skilled-individuals/create', 'manage_individual_users'],
            ['post', 'skilled-individuals', 'manage_individual_users'],
            ['post', 'skilled_individuals/invite', 'manage_individual_users'],
            ['get', 'organizations/create', 'manage_organization_users'],
            ['post', 'organizations', 'manage_organization_users'],
            ['post', 'organizations/invite', 'manage_organization_users'],
        ];
    }

    #[DataProvider('signupPages')]
    public function test_signup_pages_send_visitors_to_login_with_a_message(string $uri): void
    {
        $this->call('HEAD', $uri)->assertRedirect(route('login'));
        $this->followingRedirects()->get($uri)->assertOk()->assertSee('Registration is by invitation only');
    }

    #[DataProvider('signupEndpoints')]
    public function test_signup_endpoints_are_refused_and_change_nothing(string $uri): void
    {
        $company = $this->company();
        $users = User::count();

        $this->postJson($uri, [
            'organization_id' => $company->organization->id, 'user_id' => $company->id,
            'name' => 'Intruder', 'email' => 'intruder@example.test',
            'passcode' => '111111', 'passcode_confirmation' => '111111',
        ])->assertForbidden();
        $this->post($uri, ['organization_id' => $company->organization->id])->assertForbidden();

        $this->assertGuest();
        $this->assertSame($users, User::count());
        $this->assertTrue(Hash::check(self::PASSCODE, $company->fresh()->passcode));
    }

    public function test_public_pages_no_longer_link_to_signup(): void
    {
        foreach (['/', 'event', 'contact-us', 'job-notice-board', 'knowledge-base', 'login'] as $uri) {
            $this->get($uri)->assertOk()->assertSee('Registration by invitation')
                ->assertDontSee('organization-signup')->assertDontSee('individual-signup');
        }
    }

    public function test_existing_accounts_can_still_sign_in(): void
    {
        $company = $this->company();
        $person = $this->user('cr1-person@example.test', 'customer');
        $person->individualProfile()->create([]);

        foreach ([[$company, 'company/dashboard'], [$person, 'user/dashboard']] as [$user, $dashboard]) {
            $this->postJson('organization/organization-check-email', ['email' => $user->email])->assertOk();
            $this->postJson('organization/organization-signin', ['email' => $user->email, 'passcode' => '000000'])->assertUnauthorized();
            $this->postJson('organization/organization-signin', ['email' => $user->email, 'passcode' => self::PASSCODE])->assertOk();
            $this->assertAuthenticatedAs($user);
            $this->get($dashboard)->assertOk();
            $this->app['auth']->forgetGuards();
            $this->flushSession();
        }
    }

    #[DataProvider('onboarding')]
    public function test_onboarding_needs_the_matching_permission(string $method, string $uri, string $permission): void
    {
        Mail::fake();
        $this->{$method}($uri)->assertRedirect(route('dashboard.loginForm'));

        $this->actingAs($this->company());
        $this->{$method}($uri)->assertRedirect(route('dashboard.loginForm'));

        // unguarded() skips a column lookup that crashes some local MariaDB builds.
        $role = Role::unguarded(fn () => Role::create(['name' => 'CR1 Staff', 'guard_name' => 'web']));
        $staff = $this->user('cr1-staff@example.test', $role->name);
        $this->actingAs($staff);
        $this->{$method}($uri)->assertForbidden();
        $listing = str_starts_with($uri, 'org') ? 'organizations' : 'skilled-individuals';
        $button = 'data-bs-target="#exampleModalToggle3"';
        $this->get($listing)->assertForbidden(); // the list itself needs permissions too (CR-008)

        $role->givePermissionTo([$permission, str_replace('manage_', 'view_', $permission)]);
        $this->actingAs($staff->fresh());
        $status = $this->{$method}($uri, $method === 'post' ? ['email' => 'cr1-invite@example.test'] : [])->getStatusCode();
        // Reaches the controller: page renders, invite is sent, or incomplete data fails validation.
        $this->assertContains($status, [200, 302, 422]);
        $this->get($listing)->assertOk()->assertSee("{$listing}/create")->assertSee($button, false);
    }

    public function test_super_admin_can_still_add_and_invite(): void
    {
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
        $lov = fn (string $slug) => Lov::where('lov_type_id', LovType::idFromSlug($slug))->value('id');

        $this->postJson('skilled-individuals', [
            'name' => 'CR1 Added', 'email' => 'cr1-added@example.test', 'phone' => '966512345678',
            'passport_no' => 'AB1234567', 'iqama_id' => '2123456789',
            'linkedin_url' => 'https://linkedin.com/in/cr1', 'current_employer' => 'None',
            'level_id' => $lov('level'), 'influence_ability_id' => $lov('influence-ability'),
            'industry_area_id' => $lov('industry-area'), 'work_domain_id' => $lov('work-domain'),
            'skills' => [Skill::where('type', 'individual')->value('id')],
        ])->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'cr1-added@example.test']);

        $this->postJson('organizations', [
            'organization_type' => 'PAK', 'name' => 'CR1 Company', 'website_url' => 'https://example.test',
            'secp_registration_number' => 'S1', 'pseb_registration_number' => 'P1', 'pasha_registration_number' => 'A1',
            'ceo_name' => 'CEO', 'ceo_contact' => '966512345678', 'ceo_email' => 'cr1-ceo@example.test',
            'has_ksa_registered_company' => 1, 'saudi_entity_name' => 'KSA Co', 'representative_name' => 'Rep',
            'representative_contact' => '966512345678', 'representative_email' => 'cr1-rep@example.test',
            'company_type' => 'product', 'years_of_experience' => 3, 'no_of_staff' => 10, 'has_company_certificate' => 1,
            'industry_area' => $lov('industry-type-ksa'), 'no_of_projects' => 2,
            'product_name' => ['Thing'], 'product_capabilities' => ['Does things'],
            'service_domains' => [$lov('service-domain')], 'skills' => [Skill::where('type', 'business')->value('id')],
            'ip' => 'None', 'staff_certification' => 'None',
        ])->assertSuccessful();
        $this->assertDatabaseHas('organizations', ['name' => 'CR1 Company']);

        // phpunit.xml uses the in-memory "array" mailer, so nothing is really sent.
        $this->postJson('skilled_individuals/invite', ['email' => 'cr1-invite@example.test'])->assertOk();
        $this->postJson('organizations/invite', ['name' => 'CR1 Invited', 'ceo_email' => 'cr1-invite-co@example.test'])->assertOk();
    }

    private function user(string $email, string $role): User
    {
        $user = User::create([
            'name' => 'CR1 ' . $role, 'email' => $email, 'phone' => '966500000000',
            'passcode' => Hash::make(self::PASSCODE), 'is_active' => 1, 'step' => 6,
        ]);

        return $user->assignRole($role);
    }

    private function company(): User
    {
        $user = $this->user('cr1-company@example.test', 'organization_admin');
        $user->organization()->create(['name' => 'CR1 Ltd', 'ceo_name' => 'CEO', 'ceo_email' => $user->email, 'step' => '6']);

        return $user;
    }
}
