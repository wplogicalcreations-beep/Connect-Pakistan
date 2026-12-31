<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Lov;
use App\Models\LovType;
use App\Models\User;
use App\Services\OrganizationAuthService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** CR-008: Select All on Manage Permissions, and permissions enforced by the server. */
class RolePermissionsTest extends TestCase
{
    use DatabaseTransactions;

    /** Admin pages every signed-in staff member may use, whatever their role. */
    private const OPEN_TO_ALL_STAFF = [
        'dashboard', 'embassy/logout', 'logs', 'logs/unread-count', 'clear-all-cache', // shared
        'lov/category/{category}', // checked in the controller, see the lookup tests
    ];

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_every_admin_route_refuses_staff_without_permissions(): void
    {
        $this->actingAs($this->staff([]));
        $lov = Lov::firstOrFail();
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            if (! in_array('embassy_auth', $route->gatherMiddleware(), true)
                || in_array($route->uri(), self::OPEN_TO_ALL_STAFF, true)) {
                continue;
            }

            $uri = preg_replace('/\{[^}]+\}/', '1', str_replace(['{type}', '{lov}'], ['level', $lov->id], $route->uri()));
            $method = $route->methods()[0];
            $status = $this->call($method, $uri)->getStatusCode();

            // 404: the record in the address does not exist, so nothing was reached either
            $this->assertContains($status, [403, 404], "$method $uri answered $status");
            $guards = array_filter($route->gatherMiddleware(), fn ($m) => is_string($m) && preg_match('/^(can|lov\.permission):/', $m));
            $this->assertNotEmpty($guards, "$method $uri has no permission check");
            foreach ($guards as $guard) {
                if (str_starts_with($guard, 'can:') && $guard !== 'can:access_departments') {
                    $this->assertTrue(Permission::where('name', substr($guard, 4))->exists(), "Unknown permission in $guard");
                }
            }
            $checked++;
        }

        $this->assertGreaterThan(75, $checked);
    }

    public static function sections(): array
    {
        return [
            ['skilled-individuals', ['manage_individual_users', 'view_individual_users']],
            ['organizations', ['manage_organization_users', 'view_organization_users']],
            ['events', ['manage_events', 'view_events']],
            ['events/store-event/public', ['manage_events', 'create_events']],
            ['jobs-board', ['manage_jobs_boards', 'view_jobs_boards']],
            ['match-making/individual', ['manage_individual_matchmaking', 'view_individual_matchmaking']],
            ['match-making/organization', ['manage_organization_matchmaking', 'view_organization_matchmaking']],
            ['co-working-space', ['manage_co_workspace', 'view_co_workspace']],
            ['co-working-space/requests', ['manage_co_workspace', 'view_co_workspace_request']],
            ['create-co-working-space', ['manage_co_workspace', 'create_co_workspace']],
            ['crm/dashboard', ['manage_crm_dashboard', 'view_crm_dashboard']],
            ['users', ['manage_users', 'view_user']],
            ['acl', ['manage_roles', 'view_role']],
            ['acl/assign-permissions', ['manage_permissions', 'view_permissions']],
            ['lov/category/individual', ['manage_levels', 'view_levels']],
            ['lov/category/embassy', ['manage_levels', 'view_levels']],
            ['skill', ['manage_skills', 'view_skills']],
            ['knowledge', ['manage_knowledge_base', 'view_knowledge_base']],
            ['knowledge/create', ['manage_knowledge_base', 'create_knowledge_base']],
            ['home-page-template', ['manage_home_page_template', 'view_home_page_template']],
            ['users-reports', ['manage_reports', 'view_user_registration_report']],
            ['jobs-reports', ['manage_reports', 'view_job_posting_report']],
            ['event-reports', ['manage_reports', 'view_events_report']],
            ['match-making-reports', ['manage_reports', 'view_MATCHMAKING_report']],
            ['co-working-space-reports', ['manage_reports', 'view_co_workspace_report']],
            ['settings/general', ['manage_general_settings', 'view_general_settings']],
        ];
    }

    #[DataProvider('sections')]
    public function test_a_section_opens_only_with_its_own_permissions(string $uri, array $needed): void
    {
        $this->actingAs($this->staff($needed))->get($uri)->assertOk();

        foreach ($needed as $missing) {
            $others = Permission::where('name', '!=', $missing)->pluck('name')->all();
            // Any lookup permission opens the embassy lists, so drop them all for that case
            if (str_starts_with($uri, 'lov/')) {
                $others = array_values(array_diff($others, array_filter($others, fn ($p) => str_starts_with($p, 'view_'))));
            }
            $this->actingAs($this->staff($others))->get($uri)->assertForbidden();
        }
    }

    /** Departments have no permissions of their own and follow the ACL menu. */
    public function test_departments_open_for_anyone_managing_users_roles_or_permissions(): void
    {
        foreach (['manage_users', 'manage_roles', 'manage_permissions'] as $permission) {
            $this->actingAs($this->staff([$permission]))->get('departments')->assertOk()->assertSee('+ Add New Department');
        }
        $this->actingAs($this->staff(['manage_events', 'view_events']))->get('departments')->assertForbidden();
    }

    public function test_every_menu_link_shown_can_be_opened(): void
    {
        foreach (self::sections() as [, $permissions]) {
            $html = $this->actingAs($this->staff($permissions))->get('dashboard')->assertOk()->getContent();
            $menu = strstr(strstr($html, 'iq-sidebar-toggle'), '</nav>', true);
            preg_match_all('/href="(http[^"#]+)"/', preg_replace('/<!--.*?-->/s', '', $menu), $links);
            foreach (array_unique($links[1]) as $link) {
                $this->get($link)->assertOk();
            }
        }
    }

    public function test_view_only_staff_see_no_action_buttons_and_cannot_act(): void
    {
        $role = $this->role(['view_user']);
        $member = User::unguarded(fn () => User::create([
            'name' => 'Listed Person', 'email' => uniqid().'@example.test', 'password' => Hash::make('x'), 'nid' => '1234567890', 'is_active' => 1,
        ]));
        $member->assignRole($role);

        $this->actingAs($this->staff(['manage_users', 'view_user']))->get('users')->assertOk()
            ->assertSee('Listed Person')->assertDontSee('+ Add New User')
            ->assertDontSee('data-bs-target="#exampleModalToggle4"', false);
        $this->postJson("users/{$member->id}")->assertForbidden();
        $this->assertNotNull($member->fresh());

        $this->actingAs($this->staff(['manage_users', 'view_user', 'delete_user']))->postJson("users/{$member->id}")->assertOk();
        $this->assertNull(User::find($member->id));
    }

    public function test_knowledge_base_buttons_and_actions_follow_the_permissions(): void
    {
        $article = \App\Models\KnowledgeBase::create(['page_name' => 'Visa guide', 'heading' => 'Visa', 'status_id' => 1]);
        $links = ['create' => '+ Add New Knowledge', 'edit' => "knowledge/{$article->id}/edit", 'delete' => "knowledge/{$article->id}/delete"];
        $calls = ['create' => ['knowledge/store'], 'edit' => ["knowledge/{$article->id}/update", "knowledge/{$article->id}/update-status"], 'delete' => ["knowledge/{$article->id}/delete"]];

        $this->actingAs($this->staff(['manage_events', 'view_events']))->get('events')->assertOk()->assertDontSee('alt="Knowledge Base"', false);
        foreach ([[], ['create'], ['edit'], ['delete']] as $granted) {
            $permissions = array_map(fn ($action) => "{$action}_knowledge_base", ['manage', 'view', ...$granted]);
            $page = $this->actingAs($this->staff($permissions))->get('knowledge')->assertOk()->assertSee('Visa guide')->assertSee('alt="Knowledge Base"', false);
            $this->get("knowledge/{$article->id}/show")->assertOk();
            foreach (array_diff(array_keys($links), $granted) as $refused) {
                $page->assertDontSee($links[$refused], false);
                foreach ($calls[$refused] as $url) {
                    $this->postJson($url, ['status_id' => 0])->assertForbidden();
                }
            }
            foreach ($granted as $action) {
                $page->assertSee($links[$action], false);
            }
            $this->assertSame(!in_array('edit', $granted, true), (bool) preg_match('/toggle-switch"[^>]*\sdisabled/s', $page->getContent()));
        }
        $this->assertNotNull($article->fresh());
        $this->postJson("knowledge/{$article->id}/delete")->assertOk(); // the last one may delete
    }

    public function test_lookup_lists_follow_their_own_permission(): void
    {
        $level = Lov::where('lov_type_id', LovType::where('slug', 'level')->value('id'))->firstOrFail();
        $this->actingAs($this->staff(['manage_work_domain', 'view_work_domain', 'edit_work_domain', 'create_work_domain']));

        $this->get('lov/category/individual')->assertOk()->assertSee('type=work-domain', false)->assertDontSee('type=level', false);
        $this->get('lov/category/individual?type=level')->assertForbidden();
        $this->putJson("lov/update/{$level->id}", ['is_active' => 0])->assertForbidden();
        $this->postJson('lov/store/LEVEL', ['name' => 'Sneaky'])->assertForbidden();
        $this->assertDatabaseMissing('lovs', ['name' => 'Sneaky']);
    }

    public function test_select_all_none_and_individual_permissions_are_saved_and_enforced(): void
    {
        $admin = $this->staff(['manage_permissions', 'view_permissions', 'edit_permissions']);
        $role = $this->role([]);
        $member = $this->member($role);
        $all = Permission::pluck('name')->all();

        $this->actingAs($admin)->get('acl/assign-permissions')->assertOk()
            ->assertSee('id="selectAllPermissions"', false)->assertSee('Select All')->assertSee('id="savePermissionsBtn"', false);

        $save = fn (array $permissions) => $this->actingAs($admin)
            ->postJson('acl/assign', ['role' => $role->name] + ($permissions ? compact('permissions') : []))->assertOk();

        $save($all);
        $this->assertCount(count($all), $role->fresh()->permissions);
        $this->actingAs($member->fresh())->get('events')->assertOk();

        $save(['manage_events']);
        $this->assertSame(['manage_events'], $role->fresh()->permissions->pluck('name')->all());
        $this->actingAs($member->fresh())->get('events')->assertForbidden();

        $save([]);
        $this->assertCount(0, $role->fresh()->permissions);
        $this->actingAs($member->fresh())->get('dashboard')->assertOk()->assertSee('Your role does not include the dashboard');
    }

    public function test_viewing_permissions_does_not_allow_changing_them(): void
    {
        $role = $this->role(['view_events']);
        $this->actingAs($this->staff(['manage_permissions', 'view_permissions']))
            ->get('acl/assign-permissions')->assertOk()->assertDontSee('id="savePermissionsBtn"', false);
        $this->postJson('acl/assign', ['role' => $role->name])->assertForbidden();
        $this->assertCount(1, $role->fresh()->permissions);
    }

    public function test_built_in_roles_cannot_be_changed_or_handed_out(): void
    {
        $this->actingAs($this->staff(Permission::pluck('name')->all()));
        $super = Role::findByName('super_admin');
        $before = $super->permissions()->count();

        foreach (['super_admin', 'SUPER_ADMIN'] as $name) {
            $this->postJson('acl/assign', ['role' => $name])->assertForbidden();
            $this->postJson('users', $this->newUser($name))->assertUnprocessable()->assertJsonValidationErrors('role');
        }
        $this->postJson('users', ['role' => ['Product Head', 'super_admin']] + $this->newUser(''))
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->putJson("acl/role/{$super->id}", ['name' => 'x', 'status' => 1])->assertForbidden();
        $this->postJson("acl/role/{$super->id}")->assertForbidden();
        $this->assertSame($before, $super->permissions()->count());

        $owner = User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail();
        $this->postJson("users/{$owner->id}")->assertNotFound();
        $this->postJson("skilled-individual/{$owner->id}")->assertStatus(500); // "not found", reported by the controller
        $this->postJson('skilled-individual/update-status', ['user_id' => $owner->id, 'action' => 'decline'])->assertStatus(500);
        $this->assertEquals(1, $owner->fresh()->is_active);
    }

    public function test_company_screens_never_change_a_staff_account(): void
    {
        $this->actingAs($this->staff(['manage_organization_users', 'edit_organization_users', 'delete_organization_users']));
        $staff = $this->member($this->role([]));
        $ceo = $this->member(Role::findByName('organization_admin'));
        $company = fn (User $user) => $user->organization()->create(['name' => 'CR8 Ltd', 'ceo_name' => 'CEO', 'ceo_email' => $user->email, 'step' => '6']);

        try {
            app(OrganizationAuthService::class)->handleCompanyIdentityStep(['name' => 'X', 'ceo_name' => 'Taken Over', 'ceo_contact' => '966512345678', 'ceo_email' => $staff->email], null);
            $this->fail('A staff email was accepted for a company');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ceo_email', $e->errors());
        }

        foreach ([[$staff, 1, false], [$ceo, 0, true]] as [$user, $active, $deleted]) {
            $organization = $company($user);
            $this->postJson('organizations/update-status', ['org_id' => $organization->id, 'action' => 'decline'])->assertOk();
            $this->assertEquals($active, $user->fresh()->is_active);
            $this->deleteJson("organizations/{$organization->id}")->assertOk();
            $this->assertSame($deleted, User::find($user->id) === null);
        }
        $this->assertSame('Staff', $staff->fresh()->name);
    }

    public function test_staff_cannot_assign_a_role_stronger_than_their_own(): void
    {
        $strong = $this->role(['manage_users', 'edit_general_settings']);
        $weak = $this->role(['manage_users']);
        $this->actingAs($this->staff(['manage_users', 'create_user', 'edit_user']));

        $this->postJson('users', $this->newUser($strong->name))->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->postJson('users', $data = $this->newUser($weak->name))->assertOk();
        $this->assertTrue(User::where('email', $data['email'])->firstOrFail()->hasRole($weak->name));

        // Editing someone who already holds the stronger role, without changing it, still works
        $member = $this->member($strong);
        $this->putJson("users/{$member->id}", ['name' => 'Renamed'] + $this->newUser($strong->name))->assertOk();
        $this->assertSame('Renamed', $member->fresh()->name);
    }

    public function test_super_admin_still_opens_everything(): void
    {
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
        foreach (self::sections() as [$uri]) {
            $this->get($uri)->assertOk();
        }
    }

    private function newUser(string $role): array
    {
        return [
            'name' => 'New Person', 'email' => uniqid().'@example.test', 'phone' => '9665'.random_int(10000000, 99999999),
            'password' => 'secret12', 'password_confirmation' => 'secret12', 'staff_id' => uniqid('CR8-'),
            'department_id' => Department::firstOrCreate(['name' => 'CR-008 Test'])->id, 'role' => $role,
        ];
    }

    private function role(array $permissions): Role
    {
        $role = Role::unguarded(fn () => Role::query()->create(['name' => 'cr8-'.uniqid(), 'guard_name' => 'web']));

        return $role->syncPermissions($permissions);
    }

    private function member(Role $role): User
    {
        $user = User::unguarded(fn () => User::create([
            'name' => 'Staff', 'email' => uniqid().'@example.test', 'password' => Hash::make('x'), 'is_active' => 1,
        ]));

        return $user->assignRole($role);
    }

    private function staff(array $permissions): User
    {
        return $this->member($this->role($permissions));
    }
}
