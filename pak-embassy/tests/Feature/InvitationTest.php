<?php

namespace Tests\Feature;

use App\Mail\InvitationMail;
use App\Models\GeneralSetting;
use App\Models\Invitation;
use App\Models\Lov;
use App\Models\LovType;
use App\Models\Organization;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** CR-002: Embassy staff invite; the emailed link lets that person or company, and nobody else, register. */
class InvitationTest extends TestCase
{
    use DatabaseTransactions;

    private const PERSON = 'cr2-person@example.test';
    private const COMPANY = 'cr2-company@example.test';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    // ---- Inviting ----

    public function test_an_individual_registers_through_the_link(): void
    {
        $link = $this->invitePerson();
        $this->get($link)->assertRedirect(route('register.individual.signup'));
        $this->get('individual-signup')->assertOk()->assertSee(self::PERSON);

        // Too early to finish
        $this->postJson('individual-signup/step5', $this->finish())->assertUnprocessable()->assertJsonValidationErrors('passcode');

        // Whatever the browser sends, it is the invited person who is registered, with the invited email
        $other = User::create(['name' => 'Other', 'email' => 'cr2-other@example.test', 'phone' => '1']);
        $this->postJson('individual-signup/step1', ['user_id' => $other->id, 'email' => 'changed@example.test', 'name' => 'CR2 Person', 'phone' => '966512345678', 'linkedin_url' => 'linkedin.com/in/x'])
            ->assertOk()->assertJsonPath('userDetails.individual_profile.linkedin_url', 'https://linkedin.com/in/x')->assertJsonPath('userDetails.email', self::PERSON);
        $this->postJson('individual-signup/step2', ['level_id' => $this->lov('level'), 'influence_ability_id' => $this->lov('influence-ability')])->assertOk();

        $this->postJson('individual-signup/step3', ['industry_area_id' => $this->lov('industry-area'), 'work_domain_id' => $this->lov('work-domain'), 'skills' => [Skill::where('type', 'individual')->value('id')], 'additional_skills' => ['Chess']])->assertOk();
        $this->get('individual-signup')->assertOk()->assertSee('Chess')->assertSee('966512345678');
        $this->postJson('individual-signup/step5', $this->finish())->assertOk()->assertJsonPath('completed', 1);

        $person = $this->user(self::PERSON);
        $this->assertAuthenticatedAs($person);
        $this->assertEquals(['CR2 Person', 1, 5], [$person->name, $person->is_active, $person->step]);
        $this->assertFalse($person->isPendingInvitation());
        $this->assertSame('Other', $other->fresh()->name);
        $this->get('user/dashboard')->assertOk();

        // The link and the opened browser are of no use any more
        $this->postJson('individual-signup/step1', ['name' => 'Again'])->assertForbidden();
        Auth::logout();
        $this->get($link)->assertRedirect(route('login'))->assertSessionHas('registration_closed', 'You have already completed your registration. Please log in.');
        $this->get('individual-signup')->assertRedirect(route('login'));
    }

    public function test_a_company_registers_through_the_link(): void
    {
        $link = $this->inviteCompany();
        $company = Organization::where('ceo_email', self::COMPANY)->firstOrFail();
        $victim = $this->registeredCompany();

        $this->get($link)->assertRedirect(route('register.company.signup'));
        $this->get('organization-signup')->assertOk()->assertSee('CR2 Company')->assertSee(self::COMPANY);

        $as = ['organization_id' => $victim->id];
        $this->postJson('organization/company-identity', $as + ['secp_registration_number' => 'S-1'])->assertOk()->assertJsonPath('organization.id', $company->id);
        $this->postJson('organization/company-info', $as + ['no_of_staff' => 12])->assertOk();
        $this->postJson('organization/products-info', $as + ['name' => ['ERP'], 'capabilities' => ['Books']])->assertOk();
        $this->postJson('organization/service-info', $as)->assertOk();
        $this->postJson('organization/get-organization-data', $as)->assertOk()->assertJsonPath('organization.id', $company->id);
        $this->get('organization-signup')->assertOk()->assertSee('ERP');
        $this->postJson('organization/account-verification', $as)->assertUnprocessable();
        $this->postJson('organization/store-passcode', $as + $this->finish())->assertOk();
        $this->postJson('organization/account-verification', $as)->assertOk();

        $company->refresh();
        $this->assertAuthenticatedAs($company->user);
        $this->assertEquals([6, 1, 1, 12], [$company->step, $company->is_verified, $company->user->is_active, $company->no_of_staff]);
        $this->assertFalse($company->user->isPendingInvitation());
        $this->assertSame(['CR2 Victim', null], [$victim->fresh()->name, $victim->fresh()->no_of_staff]);
        $this->get('company/dashboard')->assertOk();

        $this->postJson('organization/company-info', ['no_of_staff' => 99])->assertForbidden();
        $this->assertEquals(12, $company->fresh()->no_of_staff);
    }

    public function test_a_link_opens_only_its_own_kind_of_sign_up(): void
    {
        $this->get($this->invitePerson());
        $this->get('organization-signup')->assertRedirect(route('login'));
        $this->postJson('organization/get-organization-data', ['organization_id' => $this->registeredCompany()->id])->assertForbidden();

        $this->get($this->inviteCompany());
        $this->get('individual-signup')->assertRedirect(route('login'));
        $this->postJson('individual-signup/step5', $this->finish())->assertForbidden();
    }

    public function test_wrong_expired_and_deleted_links_are_refused(): void
    {
        $this->get('invitation/' . str_repeat('x', 64))->assertRedirect(route('login'))->assertSessionHas('registration_closed');

        $link = $this->invitePerson();
        $stored = $this->user(self::PERSON)->invitation->token;
        $this->get("invitation/{$stored}")->assertSessionHas('registration_closed'); // the database value is not a working link

        $this->travel(49)->hours();
        $this->get($link)->assertRedirect(route('login'))->assertSessionHas('registration_closed', 'This invitation link has expired. Please contact the Embassy for a new one.');
        $this->get('individual-signup')->assertRedirect(route('login'));

        $this->travelBack();
        $this->get($link)->assertRedirect(route('register.individual.signup'));
        $this->user(self::PERSON)->delete();
        $this->get('individual-signup')->assertRedirect(route('login'));
        $this->get($link)->assertRedirect(route('login'));
    }

    // ---- The email and how long the link works ----

    public function test_the_email_and_the_validity_setting(): void
    {
        $this->asSuperAdmin();
        foreach (['0', '721', 'abc', ''] as $bad) {
            $this->post('settings/general', ['invitation_valid_hours' => $bad])->assertSessionHasErrors('invitation_valid_hours');
        }
        $this->assertSame(48, GeneralSetting::invitationValidHours());
        $this->invitePerson();
        $this->assertEqualsWithDelta(48 * 60, now()->diffInMinutes($this->user(self::PERSON)->invitation->expires_at), 1);

        $this->asSuperAdmin();
        $this->post('settings/general', ['invitation_valid_hours' => 72])->assertSessionHasNoErrors();
        $this->post('settings/general', ['social_links' => 1, 'linkedin' => 'x']); // other forms leave it alone
        $this->get('settings/general')->assertOk()->assertSee('value="72"', false);

        $link = $this->inviteCompany();
        Mail::assertSent(InvitationMail::class, function (InvitationMail $mail) use ($link) {
            $mail->build();
            return $mail->hasTo(self::COMPANY) && str_contains($mail->render(), $link)
                && str_contains($mail->render(), '72 hours') && str_contains($mail->render(), 'CR2 Company');
        });
        $this->assertEqualsWithDelta(72 * 60, now()->diffInMinutes($this->user(self::COMPANY)->invitation->expires_at), 1);
    }

    // ---- Status and resending ----

    public function test_status_is_shown_and_resending_replaces_the_link(): void
    {
        foreach ([[$this->invitePerson(...), 'skilled-individuals', self::PERSON], [$this->inviteCompany(...), 'organizations', self::COMPANY]] as [$invite, $list, $email]) {
            $old = $invite();
            $user = $this->user($email);
            $id = $list === 'organizations' ? $user->organization->id : $user->id;
            $status = fn () => $this->getJson($list, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('html');

            $this->assertStringContainsString('Invited</span>', $status());
            $this->assertStringContainsString($email, $status());
            $this->assertStringContainsString('Not registered yet', $status());
            $this->get($list)->assertOk()->assertSee("{$list}/{$id}/resend-invitation", false);

            // Opening the link is not enough (mail scanners do that); a saved step is
            $this->get($old);
            $this->assertStringContainsString('Invited</span>', $status());
            $step = $list === 'organizations' ? 'organization/company-identity' : 'individual-signup/step1';
            $this->postJson($step, [])->assertUnprocessable();
            $this->assertStringContainsString('Invited</span>', $status());
            $this->postJson($step, ['name' => 'CR2', 'secp_registration_number' => 'S', 'phone' => '966512345678', 'linkedin_url' => 'https://x.test'])->assertOk();
            $this->assertStringContainsString('Registration Started</span>', $status());

            $user->invitation->update(['expires_at' => now()->subMinute()]);
            $this->assertStringContainsString('Invitation Expired</span>', $status());

            $this->postJson("{$list}/{$id}/resend-invitation")->assertOk();
            $this->get($old)->assertRedirect(route('login'));
            $this->get($this->lastLink($email))->assertRedirect(route($list === 'organizations' ? 'register.company.signup' : 'register.individual.signup'));

            $user->invitation()->update(['completed_at' => now()]);
            $this->postJson("{$list}/{$id}/resend-invitation")->assertUnprocessable();
        }
    }

    public function test_a_failed_resend_keeps_the_earlier_link(): void
    {
        $link = $this->invitePerson();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('mail server down'));
        $this->postJson('skilled-individuals/' . $this->user(self::PERSON)->id . '/resend-invitation')
            ->assertStatus(500)->assertJsonPath('message', 'Failed to send invitation. Please try again.');
        $this->postJson('skilled_individuals/invite', ['email' => 'cr2-new@example.test'])->assertStatus(500);

        $this->assertDatabaseMissing('users', ['email' => 'cr2-new@example.test']);
        $this->get($link)->assertRedirect(route('register.individual.signup'));
    }

    public function test_only_authorized_staff_can_resend(): void
    {
        $this->invitePerson();
        $this->inviteCompany();
        $urls = ['manage_individual_users' => 'skilled-individuals/' . $this->user(self::PERSON)->id, 'manage_organization_users' => 'organizations/' . $this->user(self::COMPANY)->organization->id];

        $role = Role::create(['name' => 'cr2-role', 'guard_name' => 'web']);
        $staff = User::create(['name' => 'Staff', 'email' => 'cr2-staff@example.test', 'is_active' => 1])->assignRole($role);
        foreach ($urls as $permission => $url) {
            $this->actingAs($staff->fresh())->postJson("{$url}/resend-invitation")->assertForbidden();
            $role->givePermissionTo($permission);
            $this->actingAs($staff->fresh())->postJson("{$url}/resend-invitation")->assertOk();
        }
        // Not a way to reach other kinds of accounts
        $this->postJson('skilled-individuals/' . $this->user(self::COMPANY)->id . '/resend-invitation')->assertNotFound();
        Auth::logout();
        $this->postJson(end($urls) . '/resend-invitation');
        Mail::assertSentCount(4);
    }

    // ---- An invited individual is not a member yet ----

    public function test_an_invited_individual_cannot_be_approved_edited_or_counted(): void
    {
        $this->asSuperAdmin();
        $figures = fn () => [$this->get(route('dashboard.index'))->viewData('totalLeads'), $this->get(route('dashboard.index'))->viewData('monthlyCounts')];
        $before = $figures();
        $this->invitePerson(['name' => null]);
        $id = $this->user(self::PERSON)->id;
        $this->assertSame($before, $figures());
        $this->get('crm/leads')->assertOk()->assertDontSee(self::PERSON);

        $this->postJson('skilled-individual/update-status', ['user_id' => $id, 'action' => 'approve'])->assertUnprocessable();
        $this->get("skilled-individuals/{$id}/edit")->assertRedirect(route('skilled_individuals.index'));
        $this->get("skilled-individual/details/{$id}")->assertOk()->assertSee('Invited');
        $this->assertEquals(0, $this->user(self::PERSON)->is_active);
        $this->postJson('organization/organization-signin', ['email' => self::PERSON, 'passcode' => '123456'])->assertUnauthorized();
    }

    public function test_invite_checks_and_a_fresh_start_after_deletion(): void
    {
        $this->invitePerson();
        $this->postJson('skilled_individuals/invite', ['email' => self::PERSON])->assertUnprocessable()->assertJsonPath('errors.email.0', 'This email is already registered or invited.');
        $this->postJson('skilled_individuals/invite', ['email' => 'nope'])->assertUnprocessable()->assertJsonPath('errors.email.0', 'Please enter a valid email address.');
        $this->postJson('skilled_individuals/invite', [])->assertUnprocessable();

        $old = $this->user(self::PERSON);
        $this->deleteJson("skilled-individual/{$old->id}")->assertOk();
        $this->invitePerson();
        $this->assertNotSame($old->id, $this->user(self::PERSON)->id);

        $staff = User::create(['name' => 'Gone', 'email' => 'cr2-gone@example.test'])->assignRole(Role::create(['name' => 'cr2-role', 'guard_name' => 'web']));
        $staff->delete();
        $this->postJson('skilled_individuals/invite', ['email' => $staff->email])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    private function asSuperAdmin(): void
    {
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    private function invitePerson(array $data = []): string
    {
        $this->asSuperAdmin();
        $this->postJson('skilled_individuals/invite', $data + ['name' => 'CR2 Invited', 'email' => self::PERSON])->assertOk();

        return $this->lastLink(self::PERSON);
    }

    private function inviteCompany(): string
    {
        $this->asSuperAdmin();
        $this->postJson('organizations/invite', ['name' => 'CR2 Company', 'ceo_email' => self::COMPANY])->assertOk();

        return $this->lastLink(self::COMPANY);
    }

    private function lastLink(string $email): string
    {
        return Mail::sent(InvitationMail::class, fn ($mail) => $mail->hasTo($email))->last()->link;
    }

    private function registeredCompany(): Organization
    {
        $user = User::create(['name' => 'V', 'email' => 'cr2-victim@example.test', 'is_active' => 1, 'step' => 6])->assignRole('organization_admin');

        return $user->organization()->create(['name' => 'CR2 Victim', 'ceo_email' => $user->email, 'step' => 6, 'is_verified' => 1]);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function lov(string $slug): int
    {
        return Lov::where('lov_type_id', LovType::idFromSlug($slug))->value('id');
    }

    private function finish(): array
    {
        return ['current_employer' => 'CR2 Co', 'passcode' => '482913', 'passcode_confirmation' => '482913', 'termsCheck' => '1', 'disclaimer' => '1'];
    }
}
