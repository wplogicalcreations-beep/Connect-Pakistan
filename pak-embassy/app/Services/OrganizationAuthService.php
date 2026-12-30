<?php

namespace App\Services;

use App\Models\User;
use App\Models\Image;
use App\Models\Skill;
use App\Models\Organization;
use App\Models\Lov;
use App\Models\LovType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizationAuthService
{
    /** CR-003: the Embassy's company record, which the invited representative completes later. */
    public function createInvitedCompany(array $data): Organization
    {
        return DB::transaction(function () use ($data) {
            $login = $this->createOrUpdateOrganizationAdmin($data);

            return $login->organization()->create([
                'organization_type' => $data['organization_type'],
                'name' => $data['name'],
                'ceo_email' => $data['ceo_email'],
                'has_ksa_registered_company' => null,
                'has_company_certificate' => null,
                'step' => 0,
                'is_verified' => 0,
                'invited_at' => now(),
            ]);
        });
    }

    public function handleCompanyIdentityStep(array $data, $organization_id)
    {
        return DB::transaction(function () use ($data, $organization_id) {

            // Unanswered must be saved as unknown; the column would otherwise default to "Yes"
            $data += ['has_ksa_registered_company' => null];

            // A corrected email must stay with the same company. Once registered, only staff can change it.
            $organization = $organization_id ? Organization::find($organization_id) : null;
            if ($organization && strcasecmp((string) $organization->ceo_email, $data['ceo_email']) !== 0) {
                if ($organization->step >= 6) {
                    throw ValidationException::withMessages(['ceo_email' => 'The email of a registered company cannot be changed here.']);
                }
                $this->changeLoginEmail($organization, $data['ceo_email']);
            }

            $user = $this->createOrUpdateOrganizationAdmin($data);
            $organization = $user->organization()->updateOrCreate(
                ['id' => $organization_id],
                collect($data)->only([
                    'organization_type',
                    'name',
                    'website_url',
                    'secp_registration_number',
                    'pseb_registration_number',
                    'pasha_registration_number',
                    'ceo_name',
                    'ceo_contact',
                    'ceo_email',
                    'has_ksa_registered_company',
                    'saudi_entity_name',
                    'representative_name',
                    'representative_contact',
                    'representative_email'
                ])->toArray() + ['step' => $this->furthestStep($organization, 1)]
            );

            if (isset($data['company_logo'])) {
                $this->storeCompanyLogo($user, $data['company_logo']);
            }

            return $organization;
        });
    }

    /** Going back to correct an earlier step must not undo the progress already made. */
    private function furthestStep(?Organization $organization, int $step): int
    {
        return max((int) $organization?->step, $step);
    }

    protected function storeCompanyLogo(User $user, $logo)
    {
        if ($logo instanceof \Illuminate\Http\UploadedFile) {
            $existingLogo = $user->images()->where('type', 'company_logo')->first();

            upload_image(
                $user,
                $logo,
                'company_logos',
                'company_logo',
                true,
                true,
                optional($existingLogo)->path
            );
        }
    }

    /**
     * Move a company's login to a new email, so the edit keeps the same account and
     * company instead of starting new ones.
     */
    public function changeLoginEmail(Organization $organization, string $email): void
    {
        $login = $organization->user ?? User::where('email', $organization->ceo_email)->first();
        if (!$login) {
            return;
        }

        $this->releaseDeletedCompanyEmail($email);
        if (User::withTrashed()->where('email', $email)->whereKeyNot($login->id)->exists()) {
            throw ValidationException::withMessages(['ceo_email' => 'This email is already used by another account.']);
        }

        $login->update(['email' => $email]);
        $organization->update(['user_id' => $login->id, 'ceo_email' => $email]);
    }

    /** Optional identity details the company changes itself after registration. */
    public function updateOwnIdentity(Organization $organization, User $login, array $data): void
    {
        $organization->update(collect($data)->except('company_logo')->all());

        $login->update(['name' => $organization->ceo_name ?? $organization->name, 'phone' => $organization->ceo_contact]);

        if (isset($data['company_logo'])) {
            $this->storeCompanyLogo($login, $data['company_logo']);
        }
    }

    /**
     * Let the email of a deleted company be used again. The deleted login is only renamed,
     * so the new company starts fresh with none of the old passcode or data.
     */
    private function releaseDeletedCompanyEmail(string $email): void
    {
        $old = User::onlyTrashed()->staff(false)->where('email', $email)
            ->whereHas('roles', fn ($roles) => $roles->where('name', 'organization_admin'))
            ->first();

        $old?->update(['email' => Str::limit("deleted-{$old->id}-{$email}", 255, '')]);
    }

    protected function createOrUpdateOrganizationAdmin(array $data)
    {
        $this->releaseDeletedCompanyEmail($data['ceo_email']);

        // Other deleted accounts keep their email, so it cannot be used for a new one
        if (User::onlyTrashed()->where('email', $data['ceo_email'])->exists()) {
            throw ValidationException::withMessages(['ceo_email' => 'This email belongs to a deleted account. Please use another email.']);
        }

        // The account with this email is overwritten below, so it must never be a staff login
        if (User::staff()->where('email', $data['ceo_email'])->exists()) {
            throw ValidationException::withMessages([
                'ceo_email' => 'This email belongs to an Embassy staff account. Please use another email.',
            ]);
        }

        // Nor may it take over the account of an individual
        $hasRole = fn (string $role) => fn ($roles) => $roles->where('name', $role);
        if (User::where('email', $data['ceo_email'])->whereHas('roles', $hasRole('customer'))->whereDoesntHave('roles', $hasRole('organization_admin'))->exists()) {
            throw ValidationException::withMessages(['ceo_email' => 'This email is already used by an individual. Please use another email.']);
        }

        $user = User::updateOrCreate(
            ['email' => $data['ceo_email']],
            [
                'name' => $data['ceo_name'] ?? $data['name'],
                'phone' => $data['ceo_contact'] ?? null,
                'is_active' => 0,
            ]
        );

        if (!$user->hasRole('organization_admin')) {
            $user->assignRole('organization_admin');
        }

        return $user;
    }

    public function handleCompanyInfoStep(array $data, int $organizationId)
    {
        $organization = Organization::findOrFail($organizationId);
        $this->saveCompanyInfo($organization, $data);
        $organization->update(['step' => $this->furthestStep($organization, 2)]);
        $organization->industry_area = User::where('email', $organization->ceo_email)->firstOrFail()->company_industry()->get();

        return $organization;
    }

    /** Every field is optional; whatever is left empty is saved as empty. */
    public function saveCompanyInfo(Organization $organization, array $data): void
    {
        $organization->update([
            'company_type' => $data['company_type'] ?? null,
            'years_of_experience' => $data['years_of_experience'] ?? null,
            'no_of_staff' => $data['no_of_staff'] ?? null,
            'has_company_certificate' => $data['has_company_certificate'] ?? null,
            'reference' => $data['reference'] ?? null,
            'no_of_projects' => $data['no_of_projects'] ?? null,
            'reference_project' => $data['reference_project'] ?? null,
        ]);

        $user = User::where('email', $organization->ceo_email)->firstOrFail();
        $industryTypeId = LovType::idFromSlug(LovType::INDUSTRY_TYPE_KSA);

        DB::table('user_attributes')
            ->where('user_id', $user->id)
            ->where('attribute_type', Lov::class)
            ->whereIn('attribute_id', Lov::where('lov_type_id', $industryTypeId)->select('id'))
            ->delete();

        if (!empty($data['industry_area'])) {
            $user->lovs()->attach((int) $data['industry_area'], ['lov_type_id' => $industryTypeId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function handleProductsInfoStep(array $data, int $organizationId)
    {
        $organization = $this->saveProducts(Organization::findOrFail($organizationId), $data);

        $organization->update(['step' => $this->furthestStep($organization, 3)]);

        return $organization;
    }

    /**
     * Make the company's products match the submitted rows. Rows without a name are
     * ignored, and saved products that are no longer in the rows are removed.
     */
    public function saveProducts(Organization $organization, array $data)
    {
        $existing = $organization->products()->get()->keyBy('id');
        $keptIds = [];

        foreach ($data['name'] ?? [] as $index => $name) {
            if (blank($name)) {
                continue;
            }

            $values = ['name' => $name, 'capabilities' => $data['capabilities'][$index] ?? ''];
            $product = $existing->get($data['product_id'][$index] ?? null);

            if ($product) {
                $product->update($values);
            } else {
                $product = $organization->products()->create($values);
            }
            $keptIds[] = $product->id;
        }

        $organization->products()->whereNotIn('id', $keptIds)->delete();

        return $organization->load('products');
    }

    public function handleServiceInfoStep(array $data, int $organizationId)
    {
        $organization = Organization::findOrFail($organizationId);
        $organization->update(['step' => $this->furthestStep($organization, 4)]);

        return $this->saveServiceInfo($organization, $data);
    }

    public function saveServiceInfo(Organization $organization, array $data)
    {
        $organization->update([
            'ip'                  => $data['ip'] ?? '',
            'staff_certification' => $data['staff_certification'] ?? '',
        ]);
        $user = User::where('email', $organization->ceo_email)->firstOrFail();
        
        // Ensure service_domains is an array
        $serviceDomains = $data['service_domains'] ?? [];
        if (!is_array($serviceDomains)) {
            $serviceDomains = $serviceDomains ? [(int) $serviceDomains] : [];
        } else {
            $serviceDomains = array_map('intval', array_filter($serviceDomains));
        }
        
        // Get work domain type ID
        $workDomainTypeId = LovType::idFromSlug('service-domain');
        
        // First, remove existing service domains for this user
        DB::table('user_attributes')
            ->where('user_id', $user->id)
            ->where('attribute_type', \App\Models\Lov::class)
            ->where('lov_type_id', $workDomainTypeId)
            ->delete();
        
        // Then insert new service domains
        foreach ($serviceDomains as $domainId) {
            if (!empty($domainId) && $domainId > 0) {
                DB::table('user_attributes')->insert([
                    'user_id' => $user->id,
                    'attribute_type' => \App\Models\Lov::class,
                    'attribute_id' => (int) $domainId,
                    'lov_type_id' => $workDomainTypeId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        
        // Ensure skills is an array
        $skills = $data['skills'] ?? [];
        if (!is_array($skills)) {
            $skills = $skills ? [(int) $skills] : [];
        } else {
            $skills = array_map('intval', array_filter($skills));
        }
        
        // Remove skills that were unticked (only those the form offers)
        DB::table('user_attributes')
            ->where('user_id', $user->id)
            ->where('attribute_type', \App\Models\Skill::class)
            ->whereIn('attribute_id', Skill::where('is_active', true)->where('type', 'business')->select('id'))
            ->whereNotIn('attribute_id', $skills)
            ->delete();

        foreach ($skills as $skillId) {
            if (!empty($skillId) && $skillId > 0) {
                DB::table('user_attributes')->updateOrInsert(
                    [
                        'user_id' => $user->id,
                        'attribute_type' => \App\Models\Skill::class,
                        'attribute_id' => (int) $skillId,
                    ],
                    []
                );
            }
        }

        $serviceDomains = $user->lovs()
            ->where('lovs.lov_type_id', LovType::idFromSlug('service-domain'))
            ->get();
        $skills = $user->skills;
        $organization->serviceDomains = $serviceDomains;
        $organization->skills = $skills;

        return $organization;
    }

    public function getOrganizationData(int $organizationId)
    {
        $organization = Organization::with(['products', 'user.images'])->findOrFail($organizationId);
        $user = $organization->user;
        
        // Get industry area (lov_type_id = 3)
        $industryArea = $user->lovs()
            ->where('lovs.lov_type_id', LovType::idFromSlug('industry-type-ksa'))
            ->get();
        
        // Get service domains (lov_type_id = 4)
        $serviceDomains = $user->lovs()
            ->where('lovs.lov_type_id', LovType::idFromSlug('service-domain'))
            ->get();
        
        // Get skills
        $skills = $user->skills;
        
        return [
            'organization' => $organization,
            'industryArea' => $industryArea,
            'serviceDomains' => $serviceDomains,
            'skills' => $skills,
        ];
    }

    public function handlePasscodeStep(int $organizationId, string $passcode)
    {
        $organization = Organization::with(['products', 'user.images'])->findOrFail($organizationId);
        if ($organization->step >= 6) {
            throw ValidationException::withMessages(['passcode' => 'This company is already registered. Please log in.']);
        }

        // An invited company may not reach the end without the one mandatory field (CR-003)
        if ($organization->isPendingInvitation() && $organization->organization_type !== 'KSA' && blank($organization->secp_registration_number)) {
            throw ValidationException::withMessages(['secp_registration_number' => 'Please enter your SECP registration number first.']);
        }

        $user = $organization->user;
        $user->update([
            'passcode' => Hash::make($passcode),
        ]);
        $organization->update(['step' => 5]);
        $industryArea = $user->lovs()
            ->where('lovs.lov_type_id', LovType::idFromSlug('industry-type-ksa'))
            ->get();

        $serviceDomains = $user->lovs()
            ->where('lovs.lov_type_id', LovType::idFromSlug('service-domain'))
            ->get();
        $skills = $user->skills()
            ->where('is_active', true)
            ->where('type', 'business')
            ->get();

        return [
            'organization' => $organization,
            'industryArea' => $industryArea,
            'serviceDomains' => $serviceDomains,
            'skills' => $skills,
        ];
    }

    public function handleAccountVerification($request)
    {
        $organization = Organization::findOrFail($request->organization_id);
        $user = User::where('email', $organization->ceo_email)->firstOrFail();

        // Step 5 is only reached by accepting the disclaimer (CR-015); 6 is already registered
        if ((int) $organization->step !== 5) {
            throw ValidationException::withMessages(['disclaimer' => 'Please set your passcode and accept the disclaimer first.']);
        }

        $organization->update(['step' => 6, 'is_verified' => 1]);
        $user->update(['is_active' => 1,'step' => 6,]);
        Auth::login($user, true);
    }

    public function handleCheckEmail(string $email)
    {
        $user = User::where('email', $email)->first();

        return $user;
    }

    public function handleSignIn(string $email, string $passcode)
    {
        $user = User::where('email', $email)->first();
        if (!$user || !Hash::check($passcode, $user->passcode)) {
            return null;
        }

        if ($user->hasRole('organization_admin')) {
            return [
                'user' => $user,
                'role' => 'organization_admin',
                'redirect' => route('company.dashboard')
            ];
        }

        if ($user->hasRole('customer')) {
            return [
                'user' => $user,
                'role' => 'customer',
                'redirect' => route('user.dashboard')
            ];
        }

        return null;
    }

    public function changePasscode(User $user, string $oldPasscode, string $newPasscode)
    {
        // Verify old passcode
        if (!Hash::check($oldPasscode, $user->passcode)) {
            throw new \Exception('The old passcode is incorrect.');
        }

        // Check if new passcode is different from old passcode
        if (Hash::check($newPasscode, $user->passcode)) {
            throw new \Exception('New passcode must be different from the old passcode.');
        }

        // Update passcode
        $user->update([
            'passcode' => Hash::make($newPasscode),
        ]);

        return true;
    }
}