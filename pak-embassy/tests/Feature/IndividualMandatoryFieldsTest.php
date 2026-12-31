<?php

namespace Tests\Feature;

use App\Http\Controllers\RegistrationController;
use App\Models\ActionItem;
use App\Models\Event;
use App\Models\Lov;
use App\Models\LovType;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** CR-005: only email, mobile, LinkedIn and company name are mandatory for an individual. */
class IndividualMandatoryFieldsTest extends TestCase
{
    use DatabaseTransactions;

    private const EMAIL = 'cr5@example.test';
    private const MINIMUM = [
        'email' => self::EMAIL, 'phone' => '966512345678',
        'linkedin_url' => 'https://linkedin.com/in/cr5', 'current_employer' => 'None',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    public static function mandatory(): array
    {
        return [['email'], ['phone'], ['linkedin_url'], ['current_employer']];
    }

    #[DataProvider('mandatory')]
    public function test_staff_cannot_save_without_a_mandatory_field(string $field): void
    {
        $user = $this->minimumPerson();
        $input = [$field => ' '] + ['email' => 'cr5-second@example.test'] + self::MINIMUM;

        $this->postJson('skilled-individuals', $input)->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
        $this->putJson("skilled-individuals/{$user->id}", $input)->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
    }

    public function test_staff_can_add_someone_with_only_the_mandatory_fields(): void
    {
        $user = $this->minimumPerson();

        $this->assertNull($user->name);
        $this->assertSame('None', $user->individualProfile->current_employer);
        $this->assertSame(0, $user->lovs()->count() + $user->skills()->count());
    }

    public function test_optional_details_can_be_filled_and_cleared_again(): void
    {
        $user = $this->minimumPerson();
        $optional = [
            'name' => 'CR5 Person', 'level_id' => $this->lov('level'), 'influence_ability_id' => $this->lov('influence-ability'),
            'industry_area_id' => $this->lov('industry-area'), 'work_domain_id' => $this->lov('work-domain'),
            'skills' => [Skill::where('type', 'individual')->value('id')],
        ];

        $this->putJson("skilled-individuals/{$user->id}", ['current_employer' => 'CR5 Co'] + $optional + self::MINIMUM)->assertOk();
        $this->assertSame([4, 1], [$user->lovs()->count(), $user->skills()->count()]);
        $this->get("skilled-individuals/{$user->id}/edit")->assertOk()->assertSee('value="CR5 Co"', false)->assertSee('value="CR5 Person"', false);
        $this->get("skilled-individual/details/{$user->id}")->assertOk()->assertSee('CR5 Co');

        // The form sends empty choices, and nothing at all for unticked skills
        $this->putJson("skilled-individuals/{$user->id}", array_fill_keys(array_keys(array_diff_key($optional, ['skills' => 1])), '') + self::MINIMUM)->assertOk();
        $this->assertSame([0, 0, null], [$user->lovs()->count(), $user->skills()->count(), $user->fresh()->name]);
    }

    public function test_wrong_optional_values_are_still_refused(): void
    {
        $this->postJson('skilled-individuals', ['level_id' => 99999999, 'skills' => [99999999]] + self::MINIMUM)
            ->assertUnprocessable()->assertOnlyJsonValidationErrors(['level_id', 'skills.0']);
    }

    public function test_linkedin_link_may_be_typed_without_https_but_must_be_a_link(): void
    {
        foreach (['not a link', 'javascript:alert(1)', 'https://linkedin.com/in/' . str_repeat('a', 255)] as $wrong) {
            $this->postJson('skilled-individuals', ['linkedin_url' => $wrong] + self::MINIMUM)
                ->assertUnprocessable()->assertOnlyJsonValidationErrors('linkedin_url');
        }

        $this->postJson('skilled-individuals', ['linkedin_url' => 'www.linkedin.com/in/cr5'] + self::MINIMUM)->assertOk();
        $this->assertSame('https://www.linkedin.com/in/cr5', User::where('email', self::EMAIL)->first()->individualProfile->linkedin_url);
    }

    public function test_someone_without_a_name_is_found_by_the_email_shown_in_the_list(): void
    {
        $user = $this->minimumPerson();
        $this->get('skilled-individuals?name=cr5@example')->assertOk()->assertSee(self::EMAIL);

        $user->update(['name' => 'Named']);
        $this->get('skilled-individuals?name=cr5@example')->assertOk()->assertDontSee(self::EMAIL);
        $this->get('skilled-individuals?name=named')->assertOk()->assertSee('Named');
        $this->assertStringContainsString('<td class="td-department">-</td>', view('super-admin.crm.dashboard.lead_row', ['user' => $user])->render());
    }

    public function test_forms_mark_only_the_mandatory_fields(): void
    {
        $user = $this->minimumPerson();

        foreach (['skilled-individuals/create', "skilled-individuals/{$user->id}/edit"] as $uri) {
            $html = $this->get($uri)->assertOk()->getContent();
            preg_match_all('/<(?:input|select)[^>]*name="([^"]+)"[^>]*\srequired>/', $html, $required);
            $this->assertEqualsCanonicalizing(array_keys(self::MINIMUM), $required[1], $uri);
            $this->assertStringNotContainsString('<option value="" disabled', $html);
        }
    }

    public function test_company_name_is_asked_and_needed_on_the_last_sign_up_step(): void
    {
        Route::post('_test/finalize', [RegistrationController::class, 'finalizeRegistration'])->middleware('web');
        $person = User::create(['email' => 'cr5-signup@example.test', 'phone' => '966512345678', 'step' => 3, 'is_active' => 0]);
        $person->assignRole('customer');
        $person->individualProfile()->create(['linkedin_url' => 'https://linkedin.com/in/x']);
        $input = ['user_id' => $person->id, 'passcode' => '482913', 'passcode_confirmation' => '482913', 'termsCheck' => 'on', 'disclaimer' => '1'];

        $this->postJson('_test/finalize', $input)->assertUnprocessable()->assertOnlyJsonValidationErrors('current_employer');
        $this->assertEquals(3, $person->fresh()->step);

        $this->postJson('_test/finalize', ['current_employer' => 'CR5 Co'] + $input)->assertOk();
        $this->assertSame(['CR5 Co', 'https://linkedin.com/in/x'], [$person->fresh()->individualProfile->current_employer, $person->fresh()->individualProfile->linkedin_url]);
        $this->assertStringContainsString('name="current_employer"', view('diaspora-signup.signup-form.setup-passcode')->render());
    }

    public function test_staff_pages_show_the_email_where_there_is_no_name(): void
    {
        $user = $this->minimumPerson();
        $event = Event::firstOrFail();
        $event->attendees()->create(['user_id' => $user->id]);
        ActionItem::create(['event_id' => $event->id, 'action' => 'CR5', 'assigned_to' => $user->id, 'due_date' => now(), 'status' => 'pending']);

        foreach (['skilled-individuals', 'crm/dashboard', 'match-making/individual', "match-making/individual/view-match-making-individual/{$user->id}",
            "events/{$event->id}/action-items", "events/edit-event/{$event->id}/public", 'users-reports', "skilled-individual/details/{$user->id}", "crm/dashboard/leads/{$user->id}/view"] as $uri) {
            $this->get($uri)->assertOk()->assertSee(self::EMAIL);
        }
        $this->assertStringContainsString(self::EMAIL, view('super-admin.events.action-item-cells', ['item' => ActionItem::where('action', 'CR5')->first()])->render());
        $this->get('match-making-reports')->assertOk();
        $this->get('super-admin/dashboard')->assertOk();
    }

    public function test_someone_with_the_minimum_can_use_their_own_pages_and_others_do_not_see_the_email(): void
    {
        $user = $this->minimumPerson();
        $event = Event::firstOrFail();
        $event->attendees()->create(['user_id' => $user->id]);

        $this->actingAs($user);
        foreach (['user/dashboard', 'user/profile'] as $uri) {
            $this->get($uri)->assertOk()->assertSee(self::EMAIL);
        }

        $other = User::create(['name' => 'Other', 'email' => 'cr5-other@example.test', 'phone' => '1', 'step' => 5, 'is_active' => 1]);
        $other->assignRole('customer');
        $this->actingAs($other)->get("user/event-detail/{$event->id}")->assertOk()->assertSee('Attendee')->assertDontSee(self::EMAIL);
    }

    private function minimumPerson(): User
    {
        $this->postJson('skilled-individuals', self::MINIMUM)->assertSuccessful();

        return User::where('email', self::EMAIL)->firstOrFail();
    }

    private function lov(string $slug): int
    {
        return Lov::where('lov_type_id', LovType::idFromSlug($slug))->value('id');
    }
}
