<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** CR-006 / CR-015: accounts added by staff accept the disclaimer before using the portal. */
class StaffAddedDisclaimerTest extends TestCase
{
    use DatabaseTransactions;

    public static function members(): array
    {
        return [
            'individual' => ['customer', 'user', 'individual', 'user/profile'],
            'company' => ['organization_admin', 'company', 'company', 'company/profile'],
        ];
    }

    #[DataProvider('members')]
    public function test_nothing_opens_until_accepted_and_it_is_asked_once(string $role, string $area, string $text, string $page): void
    {
        $member = $this->member($role);
        $this->actingAs($member);

        foreach (["$area/dashboard", $page] as $url) {
            $this->get($url)->assertRedirect(route('disclaimer.show'));
        }
        $this->postJson("$area/change-passcode")->assertForbidden();
        $this->postJson('user/event/enroll')->assertForbidden();
        $this->postJson('user/co-work-space/booking')->assertForbidden();
        $html = $this->get('disclaimer')->assertOk()->assertSee(config("disclaimers.$text"))->assertSee(url("$area/logout"))->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*name="disclaimer"(?![^>]*checked)[^>]*>/', $html);

        foreach ([[], ['disclaimer' => '0']] as $refused) {
            $this->from('disclaimer')->post('disclaimer', $refused)->assertRedirect('disclaimer')->assertSessionHasErrors('disclaimer');
        }
        $this->assertNull($member->fresh()->disclaimer_accepted_at);

        // Accepting continues to the page that was asked for
        $this->post('disclaimer', ['disclaimer' => '1'])->assertRedirect(url($page));
        $this->assertNotNull($accepted = $member->fresh()->disclaimer_accepted_at);
        $this->get("$area/dashboard")->assertOk();
        $this->get('disclaimer')->assertRedirect(route("$area.dashboard"));
        $this->travel(1)->days();
        $this->post('disclaimer', ['disclaimer' => '1'])->assertRedirect(route("$area.dashboard"));
        $this->assertEquals($accepted, $member->fresh()->disclaimer_accepted_at);
    }

    #[DataProvider('members')]
    public function test_logging_out_is_possible_without_accepting(string $role, string $area): void
    {
        $this->actingAs($this->member($role))->post("$area/logout")->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_staff_and_guests_are_not_asked(): void
    {
        $this->get('disclaimer')->assertRedirect(route('login'));

        $staff = User::create(['name' => 'Staff', 'email' => 'cr6-staff@example.test', 'is_active' => 1]);
        $staff->assignRole('super_admin');
        $staff->forceFill(['disclaimer_accepted_at' => null])->save();
        $this->actingAs($staff)->get('dashboard')->assertOk();
    }

    private function member(string $role): User
    {
        $user = User::create(['name' => 'Added By Staff', 'email' => "cr6-$role@example.test", 'phone' => '0300', 'is_active' => 1]);
        $user->assignRole($role);
        $user->forceFill(['disclaimer_accepted_at' => null])->save();
        $role === 'customer'
            ? $user->individualProfile()->create([])
            : Organization::create(['user_id' => $user->id, 'name' => 'Added Company', 'ceo_email' => $user->email, 'step' => 6, 'is_verified' => 1]);

        return $user->fresh();
    }
}
