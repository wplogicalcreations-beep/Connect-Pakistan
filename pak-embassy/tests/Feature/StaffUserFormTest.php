<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** CR-007: staff are created with full name, email, password and Staff ID; no identity numbers. */
class StaffUserFormTest extends TestCase
{
    use DatabaseTransactions;

    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();
        $this->role = Role::unguarded(fn () => Role::query()->create(['name' => 'cr7-role', 'guard_name' => 'web']));
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    public function test_forms_and_list_use_staff_id_instead_of_identity_numbers(): void
    {
        $this->existing(['staff_id' => 'EMB-77']);

        $html = $this->get('users')->assertOk()->assertSee('EMB-77')->assertDontSee('1234567890')->getContent();
        foreach (['addUserForm', 'editUserForm'] as $form) {
            $form = strstr(strstr($html, "id=\"$form\""), '</form>', true);
            foreach (['Full Name', 'Email Address', 'Staff ID'] as $label) {
                $this->assertStringContainsString(">$label</label>", $form);
            }
            $this->assertStringContainsString('name="staff_id"', $form);
            $this->assertDoesNotMatchRegularExpression('/\bnid\b|iqama|passport|national/i', $form);
        }
    }

    public function test_user_is_created_with_only_the_listed_fields_and_can_sign_in(): void
    {
        $this->postJson('users', $this->input() + ['nid' => '1234567890'])->assertOk()->assertJsonPath('success', true);

        $user = User::where('email', 'cr7@example.test')->firstOrFail();
        $this->assertSame('EMB-001', $user->staff_id);
        $this->assertNull($user->nid);
        $this->assertNull($user->phone);
        $this->assertNull($user->department_id);
        $this->assertTrue($user->hasRole($this->role->name));

        // A second person without a phone number must not count as a duplicate
        $this->postJson('users', ['email' => 'cr7b@example.test', 'staff_id' => 'EMB-002'] + $this->input())->assertOk();
        $this->get('users')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->post('dashboard/signin', ['email' => 'cr7@example.test', 'password' => 'secret12'])->assertRedirect(route('superadmin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public static function invalid(): array
    {
        return [
            ['name', ''], ['email', ''], ['email', 'nope'], ['password', ''], ['staff_id', ''],
            ['staff_id', ' '], ['staff_id', 'EMB-77'], ['staff_id', 'emb-77'], ['role', ''], ['phone', '123'],
        ];
    }

    #[DataProvider('invalid')]
    public function test_invalid_input_is_refused(string $field, string $value): void
    {
        $this->existing(['staff_id' => 'EMB-77']);
        $this->postJson('users', [$field => $value] + $this->input())->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseMissing('users', ['email' => 'cr7@example.test']);
    }

    public function test_editing_keeps_the_saved_identity_number(): void
    {
        $user = $this->existing(['phone' => '966512345678']);
        $edit = fn (array $data) => $this->putJson("users/{$user->id}", $data + ['name' => 'Renamed', 'role' => $this->role->name]);

        // Older staff have no Staff ID yet and can still be edited; fields left out stay as they are
        $edit([])->assertOk();
        $this->assertSame(['Renamed', '966512345678', null, '1234567890'], $this->values($user));

        $edit(['staff_id' => 'EMB-9', 'phone' => ''])->assertOk()->assertJsonPath('data.staff_id', 'EMB-9')->assertJsonMissingPath('data.nid');
        $this->assertSame(['Renamed', null, 'EMB-9', '1234567890'], $this->values($user));

        $edit(['staff_id' => 'EMB-9'])->assertOk(); // their own ID is not a duplicate
        $edit(['staff_id' => ''])->assertUnprocessable()->assertJsonValidationErrors('staff_id');
    }

    private function values(User $user): array
    {
        return array_values($user->fresh()->only(['name', 'phone', 'staff_id', 'nid']));
    }

    private function existing(array $data = []): User
    {
        return User::create($data + [
            'name' => 'Existing', 'email' => 'cr7-old@example.test', 'nid' => '1234567890', 'password' => Hash::make('x'), 'is_active' => 1,
        ])->assignRole($this->role);
    }

    private function input(): array
    {
        return [
            'name' => 'New Staff', 'email' => 'cr7@example.test', 'password' => 'secret12',
            'password_confirmation' => 'secret12', 'staff_id' => 'EMB-001', 'role' => $this->role->name,
        ];
    }
}
