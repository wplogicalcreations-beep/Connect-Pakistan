<?php

namespace Tests\Feature;

use App\Http\Controllers\OrganizationAuthController;
use App\Models\Lov;
use App\Models\LovType;
use App\Models\Organization;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** CR-013: companies can finish their profile without products or services and add them later. */
class OptionalProductInformationTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Organization $company;

    protected function setUp(): void
    {
        parent::setUp();
        // Company sign-up is closed (CR-001), so its steps are exercised on test-only routes.
        Route::post('_test/products', [OrganizationAuthController::class, 'storeProductsInfo'])->middleware('web');
        Route::post('_test/services', [OrganizationAuthController::class, 'storeServiceInfo'])->middleware('web');

        [$this->owner, $this->company] = $this->makeCompany('cr13@example.test');
    }

    // ---- Sign-up ----

    public function test_sign_up_product_step_can_be_skipped(): void
    {
        $this->company->update(['step' => 2]);
        foreach ([[], ['name' => [''], 'capabilities' => ['']], ['name' => ['  ', ''], 'capabilities' => ['', ' ']]] as $input) {
            $this->postJson('_test/products', $input + ['organization_id' => $this->company->id])->assertOk();
            $this->assertSame([], $this->products());
            $this->assertEquals(3, $this->company->fresh()->step);
        }
    }

    public function test_sign_up_saves_products_and_ignores_blank_rows(): void
    {
        $this->postJson('_test/products', [
            'organization_id' => $this->company->id,
            'name' => ['CRM', '', 'ERP'],
            'capabilities' => ['Sales', '', ''],
        ])->assertOk();

        $this->assertSame(['CRM' => 'Sales', 'ERP' => ''], $this->products());
    }

    public function test_capabilities_without_a_name_are_refused(): void
    {
        $this->postJson('_test/products', [
            'organization_id' => $this->company->id, 'name' => ['CRM', ''], 'capabilities' => ['Sales', 'Orphan'],
        ])->assertUnprocessable()->assertJsonPath('errors', ['name.1' => ['Please enter the product name.']]);

        $this->assertSame([], $this->products());
    }

    public function test_sign_up_service_step_can_be_skipped_and_cleared(): void
    {
        $this->company->update(['step' => 2]);
        $domain = $this->lov('service-domain');
        $skill = Skill::where('type', 'business')->where('is_active', true)->firstOrFail();

        $this->postJson('_test/services', [
            'organization_id' => $this->company->id, 'service_domains' => [$domain->id], 'skills' => [$skill->id],
            'ip' => 'Agile', 'staff_certification' => 'PMP',
        ])->assertOk();
        $this->assertSame([$skill->id], $this->owner->skills()->pluck('skills.id')->all());

        $this->postJson('_test/services', ['organization_id' => $this->company->id, 'ip' => '', 'staff_certification' => ''])
            ->assertOk()->assertJsonPath('serviceDomains', [])->assertJsonPath('skills', []);

        $this->assertEquals(4, $this->company->fresh()->step);
        $this->assertSame(0, $this->owner->skills()->count());
    }

    // ---- Embassy staff ----

    public function test_staff_can_add_a_company_without_products_or_services(): void
    {
        $this->actingAsStaff();
        $this->postJson(route('organizations.store'), $this->staffForm('cr13-new@example.test') + ['product_name' => [''], 'product_capabilities' => ['']])
            ->assertOk();

        $company = Organization::where('ceo_email', 'cr13-new@example.test')->sole();
        $this->assertEquals(6, $company->step);
        $this->assertSame(0, $company->products()->count());
        $this->assertEquals(1, User::where('email', 'cr13-new@example.test')->sole()->is_active);
    }

    public function test_staff_can_add_products_later_and_the_company_stays_listed_and_active(): void
    {
        $this->actingAsStaff();
        $this->putJson(route('organizations.update', $this->company->id), $this->staffForm($this->owner->email) + [
            'product_name' => ['', 'ERP', 'CRM'], 'product_capabilities' => ['', 'Finance', 'Sales'],
        ])->assertOk();

        $this->assertSame(['ERP' => 'Finance', 'CRM' => 'Sales'], $this->products());
        $this->assertEquals(6, $this->company->fresh()->step);
        $this->assertEquals(1, $this->owner->fresh()->is_active);
        $this->get(route('organizations.index'))->assertOk()->assertSee('CR13 Company');

        // and can be emptied again
        $this->putJson(route('organizations.update', $this->company->id), $this->staffForm($this->owner->email))->assertOk();
        $this->assertSame([], $this->products());
    }

    public function test_staff_edit_never_activates_another_account(): void
    {
        $person = User::create(['name' => 'P', 'email' => 'cr13-off@example.test', 'phone' => '966500000015', 'step' => 5, 'is_active' => 0]);
        $this->actingAsStaff();
        $this->putJson(route('organizations.update', $this->company->id), $this->staffForm($person->email));

        $this->assertEquals(0, $person->fresh()->is_active);
        $this->assertEquals(1, $this->owner->fresh()->is_active);
    }

    public function test_company_without_products_or_services_opens_everywhere(): void
    {
        $this->actingAsStaff();
        foreach (['organizations.show', 'organizations.edit'] as $route) {
            $this->get(route($route, $this->company->id))->assertOk()->assertSee('CR13 Company');
        }
        $this->actingAs($this->owner)->get(route('company.create.job'))->assertOk();
    }

    public function test_staff_edit_does_not_activate_a_declined_company(): void
    {
        $this->owner->update(['is_active' => 0]);
        $this->actingAsStaff();
        $this->putJson(route('organizations.update', $this->company->id), $this->staffForm($this->owner->email))->assertOk();
        $this->assertEquals(0, $this->owner->fresh()->is_active);
    }

    public function test_other_company_fields_are_still_required(): void
    {
        $this->actingAsStaff();
        $this->postJson(route('organizations.store'), ['organization_type' => 'PAK'])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'ceo_email', 'secp_registration_number'])
            ->assertJsonMissingValidationErrors(['product_name', 'product_capabilities', 'service_domains', 'skills', 'ip', 'staff_certification']);
    }

    // ---- The company itself, later ----

    public function test_company_can_add_update_and_remove_its_products_later(): void
    {
        $this->actingAs($this->owner);
        $this->get(route('company.profile'))->assertOk()->assertSee('No products added yet')->assertSee('editProductsModal');

        $this->postJson(route('company.products.update'), ['name' => ['CRM', 'ERP'], 'capabilities' => ['Sales', '']])->assertOk();
        $this->assertSame(['CRM' => 'Sales', 'ERP' => ''], $this->products());

        $crm = $this->company->products()->where('name', 'CRM')->sole();
        $this->postJson(route('company.products.update'), ['product_id' => [$crm->id], 'name' => ['CRM 2'], 'capabilities' => ['Sales']])->assertOk();
        $this->assertSame('CRM 2', $crm->fresh()->name);
        $this->assertSame(['CRM 2' => 'Sales'], $this->products());
        $this->get(route('company.profile'))->assertOk()->assertSee('CRM 2')->assertDontSee('No products added yet');

        $this->postJson(route('company.products.update'), [])->assertOk();
        $this->assertSame([], $this->products());
        $this->assertEquals(6, $this->company->fresh()->step);
        $this->assertEquals(1, $this->owner->fresh()->is_active);
    }

    public function test_company_cannot_change_another_companys_products(): void
    {
        [, $other] = $this->makeCompany('cr13-other@example.test');
        $theirs = $other->products()->create(['name' => 'Theirs', 'capabilities' => 'x']);

        $this->actingAs($this->owner)->postJson(route('company.products.update'), [
            'organization_id' => $other->id, 'product_id' => [$theirs->id], 'name' => ['Mine'], 'capabilities' => [''],
        ])->assertOk();

        $this->assertSame('Theirs', $theirs->fresh()->name);
        $this->assertSame(['Mine' => ''], $this->products());
    }

    public function test_only_company_accounts_can_use_the_company_product_editor(): void
    {
        $this->post(route('company.products.update'), ['name' => ['X']])->assertRedirect();
        $person = User::create(['name' => 'P', 'email' => 'cr13-p@example.test', 'phone' => '966500000014', 'step' => 5, 'is_active' => 1]);
        $person->assignRole('customer');
        $this->assertNotSame(200, $this->actingAs($person)->post(route('company.products.update'), ['name' => ['X']])->getStatusCode());
        $this->assertSame([], $this->products());
    }

    // ---- Helpers ----

    private function makeCompany(string $email): array
    {
        $owner = User::create(['name' => 'CR13', 'email' => $email, 'phone' => '966500000013', 'step' => 6, 'is_active' => 1]);
        $owner->assignRole('organization_admin');
        $company = Organization::create(['user_id' => $owner->id, 'name' => 'CR13 Company', 'ceo_email' => $email, 'ceo_name' => 'CR13',
            'company_type' => 'product', 'step' => 6, 'is_verified' => 1]);

        return [$owner, $company];
    }

    private function actingAsStaff(): void
    {
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    private function lov(string $slug): Lov
    {
        return Lov::where('lov_type_id', LovType::idFromSlug($slug))->firstOrFail();
    }

    /** name => capabilities, in the order saved */
    private function products(): array
    {
        return $this->company->products()->orderBy('id')->get()->mapWithKeys(fn ($p) => [$p->name => (string) $p->capabilities])->all();
    }

    private function staffForm(string $email): array
    {
        return [
            'organization_type' => 'PAK', 'name' => 'CR13 Company', 'secp_registration_number' => '1', 'pseb_registration_number' => '2',
            'pasha_registration_number' => '3', 'ceo_name' => 'CR13', 'ceo_contact' => '966500000013', 'ceo_email' => $email,
            'has_ksa_registered_company' => 1, 'saudi_entity_name' => 'KSA', 'representative_name' => 'Rep',
            'representative_contact' => '966500000013', 'representative_email' => 'rep@example.test', 'company_type' => 'product',
            'years_of_experience' => 1, 'no_of_staff' => 1, 'has_company_certificate' => 0,
            'industry_area' => $this->lov('industry-type-ksa')->id, 'no_of_projects' => 1,
        ];
    }
}
