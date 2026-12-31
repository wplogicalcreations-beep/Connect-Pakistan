<?php

namespace Tests\Feature;

use App\Http\Controllers\RegistrationController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** CR-006: an individual must accept the disclaimer before registration completes. */
class IndividualDisclaimerTest extends TestCase
{
    use DatabaseTransactions;

    private User $person;

    protected function setUp(): void
    {
        parent::setUp();
        // Public sign-up is closed (CR-001), so the final step is exercised on a test-only route.
        Route::post('_test/finalize', [RegistrationController::class, 'finalizeRegistration'])->middleware('web');
        $this->person = User::create(['name' => 'CR6', 'email' => 'cr6@example.test', 'phone' => '966500000006', 'step' => 3, 'is_active' => 0]);
        $this->person->assignRole('customer');
        $this->person->forceFill(['disclaimer_accepted_at' => null])->save();
    }

    public static function notAccepted(): array
    {
        return [[[]], [['disclaimer' => '0']], [['disclaimer' => '']], [['disclaimer' => 'false']]];
    }

    #[DataProvider('notAccepted')]
    public function test_registration_is_refused_until_the_disclaimer_is_accepted(array $input): void
    {
        $this->post('_test/finalize', $input + $this->payload())->assertUnprocessable()
            ->assertJsonPath('errors.disclaimer.0', 'Please accept the disclaimer to complete your registration.')
            ->assertJsonMissingPath('errors.termsCheck');

        $this->assertGuest();
        $this->assertNull($this->person->fresh()->passcode);
        $this->assertEquals(3, $this->person->fresh()->step);
        $this->assertNull($this->person->fresh()->disclaimer_accepted_at);
    }

    public function test_registration_completes_once_accepted(): void
    {
        $this->post('_test/finalize', ['disclaimer' => '1'] + $this->payload())->assertOk()->assertJsonPath('completed', 1);

        $person = $this->person->fresh();
        $this->assertAuthenticatedAs($person);
        $this->assertTrue(Hash::check('482913', $person->passcode));
        $this->assertEquals(5, $person->step);
        $this->assertFalse($person->mustAcceptDisclaimer());
    }

    public function test_existing_terms_checkbox_is_still_required(): void
    {
        $this->post('_test/finalize', ['disclaimer' => '1', 'termsCheck' => ''] + $this->payload())
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['termsCheck']])->assertJsonMissingPath('errors.disclaimer');
    }

    public function test_form_shows_the_disclaimer_unticked(): void
    {
        $html = view('diaspora-signup.signup-form.setup-passcode')->render();
        $this->assertStringContainsString(config('disclaimers.individual'), $html);
        $this->assertStringContainsString('name="termsCheck"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="disclaimer"(?![^>]*checked)[^>]*>/', $html);
    }

    private function payload(): array
    {
        return ['user_id' => $this->person->id, 'current_employer' => 'None', 'passcode' => '482913', 'passcode_confirmation' => '482913', 'termsCheck' => 'on'];
    }
}
