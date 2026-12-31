<?php

namespace Tests\Feature;

use App\Http\Controllers\OrganizationAuthController;
use App\Models\Lov;
use App\Models\LovType;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** CR-014: the number of projects can be left empty and filled in later. */
class OptionalProjectCountTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Organization $company;

    protected function setUp(): void
    {
        parent::setUp();
        // Company sign-up is closed (CR-001), so its step is exercised on a test-only route.
        Route::post('_test/company-info', [OrganizationAuthController::class, 'storeCompanyInfo'])->middleware('web');

        $this->owner = User::create(['name' => 'CR14', 'email' => 'cr14@example.test', 'phone' => '966500000014', 'step' => 6, 'is_active' => 1]);
        $this->owner->assignRole('organization_admin');
        $this->company = Organization::create(['user_id' => $this->owner->id, 'name' => 'CR14 Company', 'ceo_email' => 'cr14@example.test',
            'company_type' => 'product', 'no_of_projects' => 7, 'step' => 6, 'is_verified' => 1]);
    }

    public static function counts(): array
    {
        return ['missing' => [[], null], 'empty' => [['no_of_projects' => ''], null], 'zero' => [['no_of_projects' => '0'], 0], 'number' => [['no_of_projects' => '12'], 12]];
    }

    #[DataProvider('counts')]
    public function test_sign_up_accepts(array $input, ?int $saved): void
    {
        $this->postJson('_test/company-info', $input + ['organization_id' => $this->company->id] + $this->companyInfo())->assertOk();
        $this->assertSame($saved, $this->savedCount());
    }

    #[DataProvider('counts')]
    public function test_staff_can_add_and_edit_with(array $input, ?int $saved): void
    {
        $this->actingAsStaff();
        $this->putJson(route('organizations.update', $this->company->id), $input + $this->staffForm('cr14@example.test'))->assertOk();
        $this->assertSame($saved, $this->savedCount());

        $this->postJson(route('organizations.store'), $input + $this->staffForm('cr14-new@example.test'))->assertOk();
        $this->assertEquals($saved, Organization::where('ceo_email', 'cr14-new@example.test')->sole()->no_of_projects);
    }

    public function test_wrong_values_are_still_refused(): void
    {
        foreach (['-1', 'abc', '1.5', '99999999999'] as $bad) {
            $this->postJson('_test/company-info', ['no_of_projects' => $bad, 'organization_id' => $this->company->id] + $this->companyInfo())
                ->assertUnprocessable()->assertJsonValidationErrors('no_of_projects');
            $this->actingAs($this->owner)->postJson(route('company.information.update'), ['no_of_projects' => $bad, 'reference_project' => ''])
                ->assertUnprocessable()->assertJsonValidationErrors('no_of_projects');
        }
        $this->assertSame(7, $this->savedCount());
    }

    public function test_company_can_update_its_project_information_later(): void
    {
        $this->actingAs($this->owner)->get(route('company.profile'))->assertOk()->assertSee('editInformationModal');

        $this->postJson(route('company.information.update'), ['no_of_projects' => '15', 'reference_project' => 'NEOM', 'name' => 'Hacked', 'is_verified' => 0])->assertOk();
        $company = $this->company->fresh();
        $this->assertEquals([15, 'NEOM', 'CR14 Company', 1, 6], [$company->no_of_projects, $company->reference_project, $company->name, $company->is_verified, $company->step]);

        $this->postJson(route('company.information.update'), ['no_of_projects' => '', 'reference_project' => ''])->assertOk();
        $this->assertNull($this->savedCount());
        $this->get(route('company.profile'))->assertOk();
    }

    public function test_only_company_accounts_can_use_it(): void
    {
        $this->post(route('company.information.update'), ['no_of_projects' => 1, 'reference_project' => ''])->assertRedirect();
        $this->actingAsStaff();
        $this->post(route('company.information.update'), ['no_of_projects' => 1, 'reference_project' => ''])->assertRedirect();
        $this->assertSame(7, $this->savedCount());
    }

    public function test_pages_open_without_a_project_count(): void
    {
        $this->company->update(['no_of_projects' => null]);
        $this->actingAsStaff();
        foreach (['organizations.show', 'organizations.edit'] as $route) {
            $this->get(route($route, $this->company->id))->assertOk();
        }
    }

    private function savedCount(): ?int
    {
        $count = $this->company->fresh()->no_of_projects;

        return $count === null ? null : (int) $count;
    }

    private function actingAsStaff(): void
    {
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    private function companyInfo(): array
    {
        return ['company_type' => 'product', 'years_of_experience' => 1, 'no_of_staff' => 1, 'has_company_certificate' => 0,
            'industry_area' => Lov::where('lov_type_id', LovType::idFromSlug('industry-type-ksa'))->firstOrFail()->id];
    }

    private function staffForm(string $email): array
    {
        return $this->companyInfo() + [
            'organization_type' => 'PAK', 'name' => 'CR14 Company', 'secp_registration_number' => '1', 'pseb_registration_number' => '2',
            'pasha_registration_number' => '3', 'ceo_name' => 'CR14', 'ceo_contact' => '966500000014', 'ceo_email' => $email,
            'has_ksa_registered_company' => 1, 'saudi_entity_name' => 'KSA', 'representative_name' => 'Rep',
            'representative_contact' => '966500000014', 'representative_email' => 'rep@example.test',
        ];
    }
}
