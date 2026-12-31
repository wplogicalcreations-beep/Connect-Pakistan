<?php

namespace Tests\Feature;

use App\Http\Requests\PersonalInfoRequest;
use App\Models\Lov;
use App\Models\LovType;
use App\Models\Skill;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** CR-004: Passport and Iqama are no longer requested from individuals; saved values are kept. */
class IndividualIdentityFieldsRemovedTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    public function test_admin_forms_do_not_ask_for_identity_numbers(): void
    {
        $user = $this->individual(['passport_no' => 'AB1234567', 'iqama_id' => '2123456789']);

        foreach (['skilled-individuals/create', "skilled-individuals/{$user->id}/edit"] as $uri) {
            $this->get($uri)->assertOk()->assertSee('name="phone"', false)->assertSee('name="email"', false)
                ->assertDontSee('passport', false)->assertDontSee('iqama', false)
                ->assertDontSee('AB1234567')->assertDontSee('2123456789');
        }
    }

    public function test_individual_can_be_added_without_identity_numbers(): void
    {
        $this->postJson('skilled-individuals', $this->payload())->assertSuccessful();

        $profile = User::where('email', 'cr4@example.test')->firstOrFail()->individualProfile;
        $this->assertNull($profile->passport_no);
        $this->assertNull($profile->iqama_id);
        $this->assertSame('https://linkedin.com/in/cr4', $profile->linkedin_url);
    }

    public function test_other_required_fields_are_still_validated(): void
    {
        $this->postJson('skilled-individuals', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'email', 'linkedin_url', 'current_employer'])
            ->assertJsonMissingValidationErrors(['passport_no', 'iqama_id']);
    }

    public function test_editing_keeps_saved_identity_numbers(): void
    {
        $user = $this->individual(['passport_no' => 'AB1234567', 'iqama_id' => '2123456789']);

        $this->putJson("skilled-individuals/{$user->id}", ['name' => 'Renamed', 'passport_no' => 'CHANGED'] + $this->payload())
            ->assertSuccessful();

        $user = $user->fresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame('AB1234567', $user->individualProfile->passport_no);
        $this->assertSame('2123456789', $user->individualProfile->iqama_id);
    }

    public function test_detail_page_shows_identity_numbers_only_for_records_that_have_them(): void
    {
        $old = $this->individual(['passport_no' => 'AB1234567', 'iqama_id' => '2123456789']);
        $this->get("skilled-individual/details/{$old->id}")->assertOk()->assertSee('AB1234567')->assertSee('2123456789');

        $new = $this->individual([], 'cr4-new@example.test');
        $this->get("skilled-individual/details/{$new->id}")->assertOk()->assertDontSee('Passport Number')->assertDontSee('Iqama ID');
    }

    /** The sign-up form itself, tested below the route so it holds whether or not sign-up is public. */
    public function test_signup_form_and_first_step_work_without_identity_numbers(): void
    {
        foreach (['personal-info', 'personalInfoModal', 'preview'] as $view) {
            $html = view("diaspora-signup.signup-form.{$view}")->render();
            $this->assertStringNotContainsStringIgnoringCase('passport', $html);
            $this->assertStringNotContainsStringIgnoringCase('iqama', $html);
        }

        $data = ['name' => 'CR4', 'phone' => '966512345678', 'email' => 'cr4@example.test', 'linkedin_url' => 'https://linkedin.com/in/cr4'];
        $this->assertTrue(Validator::make($data, (new PersonalInfoRequest())->rules())->passes());

        $user = app(RegistrationService::class)->storePersonalInfo(Request::create('/', 'POST', $data));
        $this->assertSame($data['linkedin_url'], $user->individualProfile->linkedin_url);
        $this->assertTrue($user->hasRole('customer'));
    }

    private function individual(array $profile, string $email = 'cr4-old@example.test'): User
    {
        $user = User::create(['name' => 'CR4 Person', 'email' => $email, 'phone' => '966500000004', 'is_active' => 1, 'step' => 5]);
        $user->assignRole('customer');
        $user->individualProfile()->create($profile);

        return $user;
    }

    private function payload(): array
    {
        $lov = fn (string $slug) => Lov::where('lov_type_id', LovType::idFromSlug($slug))->value('id');

        return [
            'name' => 'CR4 Added', 'email' => 'cr4@example.test', 'phone' => '966512345678', 'linkedin_url' => 'https://linkedin.com/in/cr4', 'current_employer' => 'CR4 Co',
            'level_id' => $lov('level'), 'influence_ability_id' => $lov('influence-ability'),
            'industry_area_id' => $lov('industry-area'), 'work_domain_id' => $lov('work-domain'),
            'skills' => [Skill::where('type', 'individual')->value('id')],
        ];
    }
}
