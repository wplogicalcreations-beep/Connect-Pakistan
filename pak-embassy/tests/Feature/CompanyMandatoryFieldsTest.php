<?php

namespace Tests\Feature;

use App\Http\Controllers\OrganizationAuthController;
use App\Models\Lov;
use App\Models\LovType;
use App\Models\Organization;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** CR-012: SECP (Pakistani companies only) is the only mandatory profile field; the rest can be added later. */
class CompanyMandatoryFieldsTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'cr12@example.test';

    private const OPTIONAL = ['website_url', 'pseb_registration_number', 'pasha_registration_number', 'ceo_name', 'ceo_contact',
        'has_ksa_registered_company', 'saudi_entity_name', 'representative_name', 'representative_contact', 'representative_email',
        'company_type', 'years_of_experience', 'no_of_staff', 'has_company_certificate', 'reference', 'no_of_projects', 'reference_project'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // Company sign-up is closed (CR-001), so its steps are exercised on test-only routes.
        foreach (['Identity' => 'storeCompanyIdentity', 'Info' => 'storeCompanyInfo', 'Passcode' => 'storePasscode'] as $step => $action) {
            Route::post("_test/$step", [OrganizationAuthController::class, $action])->middleware('web');
        }
    }

    // ---- What is mandatory ----

    public function test_only_name_email_and_secp_are_required_for_a_pakistani_company(): void
    {
        $expected = ['name', 'ceo_email', 'secp_registration_number'];
        $signUp = $this->postJson('_test/Identity', ['organization_type' => 'PAK', 'secp_registration_number' => '  '])->assertUnprocessable();
        $this->assertEqualsCanonicalizing($expected, array_keys($signUp->json('errors')));

        $this->actingAsStaff();
        $staff = $this->postJson(route('organizations.store'), ['organization_type' => 'PAK'])->assertUnprocessable();
        $this->assertEqualsCanonicalizing($expected, array_keys($staff->json('errors')));
    }

    public function test_secp_is_not_required_for_a_saudi_company(): void
    {
        $this->postJson('_test/Identity', ['organization_type' => 'KSA', 'name' => 'Saudi Co', 'ceo_email' => self::EMAIL])->assertOk();

        $this->actingAsStaff();
        $this->postJson(route('organizations.store'), ['organization_type' => 'KSA', 'name' => 'Saudi 2', 'ceo_email' => 'cr12b@example.test'])->assertOk();
        $this->assertSame('KSA', $this->company('cr12b@example.test')->organization_type);
    }

    public function test_sign_up_completes_with_only_the_mandatory_fields_and_keeps_the_rest_unknown(): void
    {
        $id = $this->postJson('_test/Identity', $this->minimum())->assertOk()->json('organization.id');
        $this->postJson('_test/Info', ['organization_id' => $id])->assertOk()->assertJsonPath('industryArea', []);
        $this->postJson('_test/Passcode', ['organization_id' => $id, 'passcode' => '482913', 'passcode_confirmation' => '482913', 'disclaimer' => '1'])
            ->assertOk()->assertJsonPath('industryArea', []);

        $company = $this->company();
        foreach (self::OPTIONAL as $field) {
            $this->assertNull($company->$field, $field);
        }
        $this->assertSame('CR12 Company', $company->user->name);
    }

    public function test_filled_in_fields_are_still_checked(): void
    {
        $bad = ['website_url' => 'nope', 'ceo_contact' => '123', 'representative_contact' => '123', 'representative_email' => 'nope',
            'years_of_experience' => '99999999999', 'no_of_staff' => '99999999999', 'company_type' => 'x', 'industry_area' => 99999999];
        $this->actingAsStaff();
        $response = $this->postJson(route('organizations.store'), $bad + $this->minimum())->assertUnprocessable();
        $this->assertEqualsCanonicalizing(array_keys($bad), array_keys($response->json('errors')));
    }

    // ---- Embassy staff edit ----

    public function test_staff_edit_form_shows_saved_answers_and_leaves_unknown_ones_open(): void
    {
        $company = $this->registerByStaff();
        $html = $this->get(route('organizations.edit', $company->id))->assertOk()->getContent();
        foreach (['has_ksa_registered_company', 'has_company_certificate', 'industry_area', 'company_type'] as $field) {
            $this->assertStringNotContainsString(' selected', $this->select($html, $field), $field);
        }

        $industry = $this->lov(LovType::INDUSTRY_TYPE_KSA);
        $domain = $this->lov(LovType::SERVICE_DOMAIN);
        $this->putJson(route('organizations.update', $company->id), ['company_type' => 'both', 'has_company_certificate' => '0', 'has_ksa_registered_company' => '1',
            'industry_area' => $industry->id, 'service_domains' => [$domain->id]] + $this->minimum())->assertOk();

        $html = $this->get(route('organizations.edit', $company->id))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="both"\s+selected/', $this->select($html, 'company_type'));
        $this->assertMatchesRegularExpression('/value="0"\s+selected/', $this->select($html, 'has_company_certificate'));
        $this->assertMatchesRegularExpression('/value="1"\s+selected/', $this->select($html, 'has_ksa_registered_company'));
        $this->assertMatchesRegularExpression('/value="' . $industry->id . '"\s+selected/', $this->select($html, 'industry_area'));
        $this->assertMatchesRegularExpression('/id="serviceDomain' . $domain->id . '"\s+checked/', $html);
        $this->get(route('organizations.show', $company->id))->assertOk()->assertSee($industry->name);

        // Choosing another industry replaces the first; choosing none clears it, without touching the domains
        $other = Lov::where('lov_type_id', $industry->lov_type_id)->whereKeyNot($industry->id)->firstOrFail();
        foreach ([[$other->id, [$other->id]], ['', []]] as [$choice, $saved]) {
            $this->putJson(route('organizations.update', $company->id), ['industry_area' => $choice, 'service_domains' => [$domain->id]] + $this->minimum())->assertOk();
            $this->assertSame($saved, $company->user->company_industry()->pluck('lovs.id')->all());
            $this->assertSame([$domain->id], $company->user->service_domains()->pluck('lovs.id')->all());
        }
    }

    public function test_changing_the_email_moves_the_same_login_and_company(): void
    {
        $company = $this->registerByStaff();
        $login = $company->user;
        $companies = Organization::count();
        $users = User::count();

        $this->putJson(route('organizations.update', $company->id), ['ceo_email' => 'cr12-new@example.test', 'name' => 'Renamed', 'organization_type' => 'KSA'] + $this->minimum())->assertOk();

        $this->assertSame([$companies, $users], [Organization::count(), User::count()]);
        $company->refresh();
        $this->assertSame(['Renamed', 'cr12-new@example.test', 'KSA', $login->id], [$company->name, $company->ceo_email, $company->organization_type, $company->user_id]);
        $this->assertSame('cr12-new@example.test', $login->fresh()->email);
        $this->assertEquals([6, 1], [$company->step, $login->fresh()->is_active]);
    }

    public function test_email_of_another_account_is_refused(): void
    {
        $company = $this->registerByStaff();
        $person = User::create(['name' => 'Person', 'email' => 'cr12-p@example.test', 'phone' => '1', 'is_active' => 0]);
        $removed = User::create(['name' => 'Gone', 'email' => 'cr12-g@example.test', 'phone' => '1']);
        $removed->delete();

        foreach ([$person, $removed] as $other) {
            $this->putJson(route('organizations.update', $company->id), ['ceo_email' => $other->email] + $this->minimum())
                ->assertUnprocessable()->assertJsonPath('errors.ceo_email.0', 'This email is already used by another account.');
        }
        $this->assertSame(self::EMAIL, $company->fresh()->ceo_email);
        $this->assertSame('Person', $person->fresh()->name);
    }

    public function test_correcting_the_email_during_sign_up_keeps_one_company(): void
    {
        $id = $this->postJson('_test/Identity', $this->minimum())->assertOk()->json('organization.id');
        $companies = Organization::count();
        $users = User::count();

        $this->postJson('_test/Identity', ['organization_id' => $id, 'ceo_email' => 'cr12-fixed@example.test'] + $this->minimum())
            ->assertOk()->assertJsonPath('organization.id', $id);

        $this->assertSame([$companies, $users], [Organization::count(), User::count()]);
        $this->assertSame($id, $this->company('cr12-fixed@example.test')->id);
    }

    public function test_sign_up_cannot_take_over_a_registered_company(): void
    {
        $company = $this->registerByStaff();
        $this->postJson('_test/Identity', ['organization_id' => $company->id, 'ceo_email' => 'cr12-thief@example.test', 'name' => 'Stolen'] + $this->minimum())
            ->assertUnprocessable()->assertJsonValidationErrors('ceo_email');

        $this->assertSame([self::EMAIL, 'CR12 Company'], [$company->fresh()->ceo_email, $company->fresh()->name]);
        $this->assertSame(self::EMAIL, $company->user->fresh()->email);
    }

    public function test_adding_a_company_cannot_take_over_an_individual(): void
    {
        $person = User::create(['name' => 'Person', 'email' => self::EMAIL, 'phone' => '1', 'is_active' => 1]);
        $person->assignRole('customer');
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());

        $this->postJson(route('organizations.store'), $this->minimum())
            ->assertUnprocessable()->assertJsonPath('errors.ceo_email.0', 'This email is already used by an individual. Please use another email.');
        $this->assertEquals(['Person', 1], [$person->fresh()->name, $person->fresh()->is_active]);
        $this->assertDatabaseMissing('organizations', ['ceo_email' => self::EMAIL]);
    }

    public function test_email_of_a_deleted_company_can_be_used_again(): void
    {
        $company = $this->registerByStaff();
        $this->deleteJson(route('organizations.destroy', $company->id))->assertOk();
        $this->postJson(route('organizations.store'), $this->minimum())->assertOk();

        $again = $this->company(self::EMAIL);
        $this->assertNotSame([$company->id, $company->user_id], [$again->id, $again->user_id]);
        $this->assertSoftDeleted($company);
    }

    // ---- The company itself, later ----

    public function test_company_can_complete_its_profile_later(): void
    {
        $company = $this->registerByStaff();
        $this->actingAs($company->user);
        $industry = $this->lov(LovType::INDUSTRY_TYPE_KSA);
        $domain = $this->lov(LovType::SERVICE_DOMAIN);
        $skill = Skill::where('type', 'business')->where('is_active', true)->firstOrFail();
        $this->get(route('company.profile'))->assertOk();

        $this->postJson(route('company.identity.update'), ['website_url' => 'https://example.com', 'ceo_name' => 'Boss', 'ceo_contact' => '966500000012',
            'has_ksa_registered_company' => '0', 'pasha_registration_number' => 'PASHA-9', 'company_logo' => UploadedFile::fake()->image('logo.png')])->assertOk();
        $this->postJson(route('company.information.update'), ['company_type' => 'both', 'industry_area' => $industry->id, 'no_of_staff' => 5])->assertOk();
        $this->postJson(route('company.services.update'), ['service_domains' => [$domain->id], 'skills' => [$skill->id], 'ip' => 'Agile'])->assertOk();

        $company->refresh();
        $this->assertSame(['Boss', '966500000012'], [$company->user->name, $company->user->phone]);
        $this->assertSame(1, $company->user->images()->where('type', 'company_logo')->count());
        $this->assertEquals([6, 1, 1], [$company->step, $company->is_verified, $company->user->is_active]);
        $this->actingAs(User::find($company->user_id))->get(route('company.profile'))->assertOk()
            ->assertSee(['PASHA-9', $industry->name, $domain->name, $skill->name, 'Agile', 'both'])->assertDontSee('192.011.21.1');
    }

    public function test_company_cannot_change_what_the_embassy_controls(): void
    {
        $company = $this->registerByStaff();
        $this->actingAs($company->user);
        $extra = ['name' => 'Hacked', 'ceo_email' => 'x@example.test', 'secp_registration_number' => '', 'organization_type' => 'KSA', 'is_verified' => 0, 'step' => 1, 'user_id' => 1, 'organization_id' => 1];
        foreach (['identity', 'information', 'services'] as $section) {
            $this->postJson(route("company.$section.update"), $extra)->assertOk();
        }

        $company->refresh();
        $this->assertEquals(['CR12 Company', self::EMAIL, 'SECP-1', 'PAK', 1, 6], [$company->name, $company->ceo_email, $company->secp_registration_number, $company->organization_type, $company->is_verified, $company->step]);
    }

    public function test_only_companies_can_use_the_profile_editor(): void
    {
        $this->registerByStaff();
        foreach (['identity', 'information', 'services'] as $section) {
            $this->post(route("company.$section.update"))->assertRedirect(route('login'));
        }
    }

    // ---- Helpers ----

    private function minimum(): array
    {
        return ['organization_type' => 'PAK', 'name' => 'CR12 Company', 'ceo_email' => self::EMAIL, 'secp_registration_number' => 'SECP-1'];
    }

    private function registerByStaff(): Organization
    {
        $this->actingAsStaff();
        $this->postJson(route('organizations.store'), $this->minimum())->assertOk();

        return $this->company();
    }

    private function company(string $email = self::EMAIL): Organization
    {
        return Organization::where('ceo_email', $email)->sole();
    }

    private function actingAsStaff(): void
    {
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    private function lov(string $type): Lov
    {
        return Lov::where('lov_type_id', LovType::idFromSlug($type))->firstOrFail();
    }

    private function select(string $html, string $name): string
    {
        $this->assertSame(1, preg_match('/<select[^>]*name="' . $name . '".*?<\/select>/s', $html, $match));

        return $match[0];
    }
}
