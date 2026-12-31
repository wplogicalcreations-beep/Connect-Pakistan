<?php

namespace Tests\Feature;

use App\Http\Controllers\OrganizationAuthController;
use App\Models\Organization;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** CR-003: the Embassy enters a name and an email; the company completes that same record. */
class CompanyInvitationTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'cr3@example.test';

    protected function setUp(): void
    {
        parent::setUp();
        // Company sign-up is closed (CR-001), so its steps are exercised on test-only routes.
        foreach (['identity' => 'storeCompanyIdentity', 'passcode' => 'storePasscode', 'verify' => 'accountVerification'] as $uri => $method) {
            Route::post("_test/{$uri}", [OrganizationAuthController::class, $method])->middleware('web');
        }
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    public function test_name_and_email_are_enough_to_invite(): void
    {
        $company = $this->invite();

        $this->assertSame(['CR3 Company', 'PAK', self::EMAIL], [$company->name, $company->organization_type, $company->user->email]);
        $this->assertEquals([0, 0, 0], [$company->step, $company->is_verified, $company->user->is_active]);
        $this->assertNull($company->user->passcode);
        $this->assertNull($company->has_ksa_registered_company);
        $this->assertTrue($company->user->hasRole('organization_admin'));
        $this->assertCount(1, Mail::getSymfonyTransport()->messages());
    }

    public function test_missing_or_wrong_details_are_refused_with_clear_messages(): void
    {
        $companies = Organization::count();
        $this->postJson('organizations/invite', [])->assertUnprocessable()->assertJsonPath('errors', [
            'name' => ['Please enter the company name.'], 'ceo_email' => ['Please enter the company email.'],
        ]);
        $this->postJson('organizations/invite', ['name' => 'X', 'ceo_email' => 'wrong', 'organization_type' => 'ABC'])
            ->assertUnprocessable()->assertJsonValidationErrors(['ceo_email', 'organization_type']);
        $this->assertSame($companies, Organization::count());
    }

    public function test_an_email_in_use_is_refused_and_its_account_untouched(): void
    {
        $person = User::create(['name' => 'Person', 'email' => 'cr3-p@example.test', 'phone' => '1', 'is_active' => 1]);
        $person->assignRole('customer');
        $this->invite();

        foreach ([$person->email, auth()->user()->email, self::EMAIL] as $email) {
            $this->postJson('organizations/invite', ['name' => 'Other', 'ceo_email' => $email])
                ->assertUnprocessable()->assertJsonPath('errors.ceo_email.0', 'This email is already registered or invited.');
        }
        $this->assertEquals(['Person', 1], [$person->fresh()->name, $person->fresh()->is_active]);

        $staff = User::create(['name' => 'Gone', 'email' => 'cr3-gone@example.test'])->assignRole('super_admin');
        $staff->delete();
        $this->postJson('organizations/invite', ['name' => 'Other', 'ceo_email' => $staff->email])
            ->assertUnprocessable()->assertJsonValidationErrors('ceo_email');
    }

    public function test_nothing_is_saved_when_the_email_cannot_be_sent(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('mail server down'));
        $this->postJson('organizations/invite', ['name' => 'CR3 Company', 'ceo_email' => self::EMAIL])
            ->assertStatus(500)->assertJsonPath('message', 'Failed to send invitation. Please try again.');

        $this->assertDatabaseMissing('organizations', ['ceo_email' => self::EMAIL]);
        $this->assertDatabaseMissing('users', ['email' => self::EMAIL]);
    }

    public function test_staff_see_it_as_invited_but_cannot_approve_or_edit_it(): void
    {
        $company = $this->invite();

        $page = $this->get('organizations')->assertOk()->assertSee('CR3 Company')->assertSee('Invited</span>', false);
        $page->assertDontSee("approveOrDeclineOrganization({$company->id}", false);
        $rows = $this->getJson('organizations', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('html');
        $this->assertStringContainsString('Invited</span>', $rows);
        $this->assertStringNotContainsString("approveOrDeclineOrganization({$company->id}", $rows);
        $this->get(route('organizations.show', $company->id))->assertOk()->assertSee('Invited');

        foreach (['approve', 'decline'] as $action) {
            $this->postJson('organizations/update-status', ['org_id' => $company->id, 'action' => $action])->assertUnprocessable();
        }
        $this->get(route('organizations.edit', $company->id))->assertRedirect(route('organizations.index'));
        $this->putJson(route('organizations.update', $company->id), $this->identity() + ['name' => 'Y'])->assertUnprocessable();
        $this->assertEquals([0, 0], [$company->fresh()->is_verified, $company->user->fresh()->is_active]);
    }

    public function test_an_invited_company_is_not_counted_as_a_lead(): void
    {
        $before = $this->leadFigures();
        $company = $this->invite();
        $this->assertSame($before, $this->leadFigures());

        $company->update(['step' => 6, 'is_verified' => 1]);
        $company->user->update(['step' => 6, 'is_active' => 1]);
        $this->assertNotSame($before, $this->leadFigures());
    }

    public function test_the_company_completes_the_same_record(): void
    {
        $company = $this->invite();
        [$companies, $users] = [Organization::count(), User::count()];

        $this->postJson('_test/identity', ['organization_id' => $company->id] + $this->identity())
            ->assertOk()->assertJsonPath('organization.id', $company->id);
        $this->get('organizations')->assertSee('Invited</span>', false);
        $this->postJson('_test/passcode', $this->passcode($company))->assertOk();
        $this->postJson('_test/verify', ['organization_id' => $company->id, 'verification_code' => '123456'])->assertOk();

        $this->assertSame([$companies, $users], [Organization::count(), User::count()]);
        $done = $company->fresh();
        $this->assertAuthenticatedAs($done->user);
        $this->assertEquals([6, 1, 1, 'S-1', $company->user_id], [$done->step, $done->is_verified, $done->user->is_active, $done->secp_registration_number, $done->user_id]);
        $this->assertFalse($done->isPendingInvitation());
    }

    public function test_secp_cannot_be_skipped_and_embassy_details_cannot_be_changed(): void
    {
        $company = $this->invite();
        $sneaky = ['organization_id' => $company->id, 'organization_type' => 'KSA', 'name' => 'Changed', 'ceo_email' => 'cr3-other@example.test'];

        $this->postJson('_test/identity', $sneaky)->assertUnprocessable()->assertJsonValidationErrors('secp_registration_number');
        $this->postJson('_test/passcode', $this->passcode($company))->assertUnprocessable()->assertJsonValidationErrors('secp_registration_number');
        $this->assertNull($company->user->fresh()->passcode);

        $this->postJson('_test/identity', $sneaky + ['secp_registration_number' => 'S-1'])->assertOk();
        $company->refresh();
        $this->assertSame(['PAK', 'CR3 Company', self::EMAIL], [$company->organization_type, $company->name, $company->ceo_email]);
    }

    public function test_a_saudi_company_needs_no_secp(): void
    {
        $company = $this->invite(['organization_type' => 'KSA']);
        $this->postJson('_test/identity', ['organization_id' => $company->id])->assertOk();
        $this->postJson('_test/passcode', $this->passcode($company))->assertOk();
    }

    public function test_a_deleted_company_can_be_invited_again_with_a_fresh_start(): void
    {
        $old = $this->invite();
        $old->user->update(['passcode' => Hash::make('111111')]);
        $old->user->skills()->attach(Skill::value('id'));
        $this->deleteJson(route('organizations.destroy', $old->id))->assertOk();

        $new = $this->invite(['name' => 'CR3 Again']);
        $this->assertNotSame($old->user_id, $new->user_id);
        $this->assertNull($new->user->passcode);
        $this->assertSame(0, $new->user->skills()->count());
        $this->assertSoftDeleted($old);
        $this->assertTrue(User::withTrashed()->find($old->user_id)->trashed());
    }

    private function invite(array $data = []): Organization
    {
        $this->postJson('organizations/invite', $data + ['name' => 'CR3 Company', 'ceo_email' => self::EMAIL])
            ->assertOk()->assertJsonPath('message', 'Invitation sent successfully');

        return Organization::where('ceo_email', self::EMAIL)->firstOrFail();
    }

    private function identity(): array
    {
        return ['organization_type' => 'PAK', 'name' => 'CR3 Company', 'ceo_email' => self::EMAIL, 'secp_registration_number' => 'S-1'];
    }

    private function passcode(Organization $company): array
    {
        return ['organization_id' => $company->id, 'passcode' => '482913', 'passcode_confirmation' => '482913', 'disclaimer' => '1'];
    }

    private function leadFigures(): array
    {
        $view = $this->get(route('dashboard.index'))->assertOk();

        return [$view->viewData('totalLeads'), $view->viewData('inActiveUsers'), $view->viewData('monthlyCounts'),
            User::whereHas('roles', fn ($q) => $q->where('name', 'organization_admin'))->withoutPendingInvitation()->count()];
    }
}
