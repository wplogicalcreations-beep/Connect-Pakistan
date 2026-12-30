<?php

namespace Tests\Feature;

use App\Http\Controllers\OrganizationAuthController;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** CR-015: the company representative must accept the disclaimer before registration completes. */
class CompanyDisclaimerTest extends TestCase
{
    use DatabaseTransactions;

    private Organization $company;

    protected function setUp(): void
    {
        parent::setUp();
        // Company sign-up is closed (CR-001), so its last steps are exercised on test-only routes.
        Route::post('_test/passcode', [OrganizationAuthController::class, 'storePasscode'])->middleware('web');
        Route::post('_test/products', [OrganizationAuthController::class, 'storeProductsInfo'])->middleware('web');
        Route::post('_test/identity', [OrganizationAuthController::class, 'storeCompanyIdentity'])->middleware('web');
        Route::post('_test/verify', [OrganizationAuthController::class, 'accountVerification'])->middleware('web');

        $owner = User::create(['name' => 'CR15', 'email' => 'cr15@example.test', 'step' => 1, 'is_active' => 0]);
        $owner->assignRole('organization_admin');
        $owner->forceFill(['disclaimer_accepted_at' => null])->save();
        $this->company = Organization::create(['user_id' => $owner->id, 'name' => 'CR15 Company', 'ceo_email' => $owner->email, 'step' => 4, 'is_verified' => 0]);
    }

    public static function notAccepted(): array
    {
        return [[[]], [['disclaimer' => '0']], [['disclaimer' => '']], [['disclaimer' => 'false']]];
    }

    #[DataProvider('notAccepted')]
    public function test_registration_is_refused_until_the_disclaimer_is_accepted(array $input): void
    {
        $this->postJson('_test/passcode', $input + $this->payload())->assertUnprocessable()
            ->assertJsonPath('errors', ['disclaimer' => ['Please accept the disclaimer to complete the registration.']]);
        // Going straight to the final step does not get around it
        $this->postJson('_test/verify', ['organization_id' => $this->company->id, 'verification_code' => '123456'])
            ->assertUnprocessable()->assertJsonValidationErrors('disclaimer');

        $this->assertGuest();
        $company = $this->company->fresh();
        $this->assertNull($company->user->passcode);
        $this->assertEquals([4, 0, 0], [$company->step, $company->is_verified, $company->user->is_active]);
        $this->assertNull($company->user->disclaimer_accepted_at);
    }

    public function test_registration_completes_once_accepted(): void
    {
        $this->postJson('_test/passcode', ['disclaimer' => '1'] + $this->payload())->assertOk();
        $this->postJson('_test/verify', ['organization_id' => $this->company->id, 'verification_code' => '123456'])->assertOk();

        $company = $this->company->fresh();
        $this->assertAuthenticatedAs($company->user);
        $this->assertTrue(Hash::check('482913', $company->user->passcode));
        $this->assertEquals([6, 1, 1], [$company->step, $company->is_verified, $company->user->is_active]);
        $this->assertFalse($company->user->mustAcceptDisclaimer());
    }

    public function test_an_older_passcode_does_not_skip_the_disclaimer(): void
    {
        $this->company->user->update(['passcode' => Hash::make('111111')]);
        $this->postJson('_test/verify', ['organization_id' => $this->company->id, 'verification_code' => '123456'])
            ->assertUnprocessable()->assertJsonValidationErrors('disclaimer');
        $this->assertGuest();
        $this->assertEquals(0, $this->company->fresh()->is_verified);
    }

    public function test_details_can_be_corrected_after_accepting(): void
    {
        $this->postJson('_test/passcode', ['disclaimer' => '1'] + $this->payload())->assertOk();
        $this->postJson('_test/products', ['organization_id' => $this->company->id, 'name' => ['CRM'], 'capabilities' => ['']])->assertOk();
        $this->postJson('_test/identity', ['organization_id' => $this->company->id, 'organization_type' => 'KSA', 'name' => 'Corrected', 'ceo_email' => $this->company->ceo_email])->assertOk();
        $this->postJson('_test/verify', ['organization_id' => $this->company->id, 'verification_code' => '123456'])->assertOk();
        $this->assertEquals(['Corrected', 6], [$this->company->fresh()->name, $this->company->fresh()->step]);
    }

    public function test_a_registered_company_cannot_be_reset_or_entered_through_sign_up(): void
    {
        $this->company->update(['step' => 6]);
        $this->company->user->update(['passcode' => Hash::make('111111')]);

        $this->postJson('_test/passcode', ['disclaimer' => '1'] + $this->payload())->assertUnprocessable();
        $this->postJson('_test/verify', ['organization_id' => $this->company->id, 'verification_code' => '123456'])->assertUnprocessable();

        $this->assertGuest();
        $this->assertTrue(Hash::check('111111', $this->company->user->fresh()->passcode));
    }

    public function test_form_shows_the_company_wording_unticked(): void
    {
        $html = view('organization-signup.signup-form.setup-passcode')->render();
        $this->assertStringStartsWith('We hereby confirm', config('disclaimers.company'));
        $this->assertStringContainsString(config('disclaimers.company'), $html);
        $this->assertStringContainsString('id="termsCheck"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="disclaimer"(?![^>]*checked)[^>]*>/', $html);
    }

    private function payload(): array
    {
        return ['organization_id' => $this->company->id, 'passcode' => '482913', 'passcode_confirmation' => '482913'];
    }
}
