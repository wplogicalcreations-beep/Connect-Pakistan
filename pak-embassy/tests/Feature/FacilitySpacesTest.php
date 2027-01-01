<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\CoworkingSpace;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** CR-018: several meeting rooms and coworking spaces in one facility, each with its own details. */
class FacilitySpacesTest extends TestCase
{
    use DatabaseTransactions;

    private const ALL = ['manage_co_workspace', 'view_co_workspace', 'create_co_workspace', 'edit_co_workspace', 'delete_co_workspace', 'view_co_workspace_request'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs($this->staff(self::ALL));
    }

    public function test_one_facility_can_have_several_rooms_with_their_own_details(): void
    {
        foreach (['Meeting Room No. 1', 'Meeting Room No. 2', 'Coworking Space No. 1', 'Coworking Space No. 2'] as $i => $name) {
            $this->post('co-working-space', ['name' => $name, 'people' => 5 + $i, 'space_type' => $i < 2 ? 'Meeting Room' : 'Coworking Space',
                'hourly_price' => 10 + $i, 'space_amenities' => "Amenity $i", 'images' => [$this->png('a.png'), $this->png('b.jpg')]] + $this->input())
                ->assertSessionHasNoErrors()->assertRedirect(route('co-working-space.index'));
        }

        $spaces = CoworkingSpace::where('facility_name', 'CR18 House')->orderBy('id')->get();
        $this->assertSame([5, 6, 7, 8], $spaces->pluck('people')->all());
        $this->assertSame(['SAR 10 / hour', 'SAR 11 / hour', 'SAR 12 / hour', 'SAR 13 / hour'], $spaces->pluck('price_label')->all());
        foreach ($spaces as $space) {
            $this->assertCount(2, $space->images);
            Storage::disk('public')->assertExists($space->images->pluck('path')->all());
        }
        $this->get('co-working-space?facility_name=CR18')->assertOk()->assertSee('Meeting Room No. 2')->assertSee('Coworking Space No. 1');
        $this->get('create-co-working-space')->assertOk()->assertSee('<option value="CR18 House">', false);
    }

    public static function wrong(): array
    {
        return [
            'no facility' => [['facility_name' => ''], 'facility_name'],
            'no price' => [['hourly_price' => '', 'daily_price' => ''], 'hourly_price'],
            'free' => [['hourly_price' => 0], 'hourly_price'],
            'text price' => [['daily_price' => 'cheap'], 'daily_price'],
            'no seats' => [['people' => 0], 'people'],
            'unknown type' => [['space_type' => 'Castle'], 'space_type'],
            'no description' => [['space_description' => ''], 'space_description'],
            'no amenities' => [['space_amenities' => ''], 'space_amenities'],
            'no pictures' => [['images' => []], 'images'],
            'large picture' => [['images' => ['kb' => 2049]], 'images.0'],
            'wrong format' => [['images' => ['name' => 'a.webp']], 'images.0'],
            'too many' => [['images' => ['count' => 11]], 'images'],
        ];
    }

    #[DataProvider('wrong')]
    public function test_wrong_details_are_refused(array $change, string $field): void
    {
        if (!empty($change['images'])) {
            $spec = $change['images'];
            $change['images'] = array_map(fn () => $this->png($spec['name'] ?? 'a.png', $spec['kb'] ?? 1), range(1, $spec['count'] ?? 1));
        }
        $this->post('co-working-space', $change + $this->input())->assertSessionHasErrors($field);
        $this->assertSame(0, CoworkingSpace::where('facility_name', 'CR18 House')->count());
    }

    public function test_a_picture_of_exactly_2048_kb_and_all_formats_are_accepted(): void
    {
        $this->post('co-working-space', ['images' => [$this->png('a.jpeg', 2048), $this->png('b.jpg'), $this->png('c.png'), $this->png('d.gif')]] + $this->input())
            ->assertSessionHasNoErrors();
        $this->assertCount(4, CoworkingSpace::where('facility_name', 'CR18 House')->first()->images);
    }

    public function test_names_are_unique_inside_a_facility_only(): void
    {
        $first = $this->space();
        $first->images()->create(['path' => 'x/a.png', 'type' => 'picture']);
        $this->post('co-working-space', $this->input())->assertSessionHasErrors('name');
        $this->post('co-working-space', ['facility_name' => 'CR18 Tower'] + $this->input())->assertSessionHasNoErrors();
        $this->put("co-working-space/{$first->id}", $this->input(false))->assertSessionHasNoErrors(); // its own name

        $first->delete();
        $this->post('co-working-space', $this->input())->assertSessionHasNoErrors();
    }

    public function test_a_space_can_be_edited_with_its_pictures(): void
    {
        $space = $this->space();
        $other = $this->space(['name' => 'Other']);
        [$old, $foreign] = [$space->images()->create(['path' => 'x/old.png', 'type' => 'thumbnail']), $other->images()->create(['path' => 'x/other.png'])];
        $this->get("co-working-space/{$space->id}/edit")->assertOk()->assertSee('value="Meeting Room No. 1"', false)->assertSee('x/old.png')->assertSee('Save Changes');

        // Nothing left would be an error, and so is removing the only picture
        $this->put("co-working-space/{$space->id}", ['remove_images' => [$old->id]] + $this->input(false))->assertSessionHasErrors('images');

        $this->put("co-working-space/{$space->id}", ['name' => 'Renamed', 'hourly_price' => '', 'daily_price' => '1250.5', 'is_active' => 0, 'is_available' => 0,
            'remove_images' => [$old->id, $foreign->id], 'images' => [$this->png('new.png')]] + $this->input(false))
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'Renamed has been updated.');

        $space = $space->fresh();
        $this->assertEquals(['Renamed', 'SAR 1,250.50 / day', 0, false], [$space->name, $space->price_label, $space->is_active, $space->is_available]);
        $this->assertCount(1, $space->images);
        $this->assertNotSame('x/old.png', $space->images->first()->path);
        $this->assertCount(1, $other->fresh()->images);
    }

    public function test_spaces_saved_before_keep_their_price_until_edited(): void
    {
        $old = $this->space(['hourly_price' => null, 'facility_name' => null, 'starting_price' => '25000', 'month_rentals' => 3]);
        $this->assertSame('SAR 25000 / 3 months', $old->price_label);
        $this->get('co-working-space')->assertOk()->assertSee('SAR 25000 / 3 months');
        $this->get("co-working-space/{$old->id}/edit")->assertOk();
        $this->assertSame('SAR 5 / hour or SAR 40 / day', $this->space(['name' => 'B', 'hourly_price' => 5, 'daily_price' => 40])->price_label);
    }

    public function test_deleting_hides_the_space_and_keeps_its_bookings(): void
    {
        $space = $this->space();
        $booking = BookingRequest::create(['coworking_space_id' => $space->id, 'people_count' => '2', 'duration' => '0-3', 'first_name' => 'A']);

        $this->delete("co-working-space/{$space->id}")->assertRedirect()->assertSessionHas('success');
        $this->assertSoftDeleted($space);
        $this->get('co-working-space')->assertOk()->assertDontSee("space-{$space->id}\"", false);
        $this->get('co-working-space/requests')->assertOk()->assertSee('Meeting Room No. 1 (CR18 House)');
        $this->get("co-working-space/workspace-enquiry/{$booking->id}")->assertOk()->assertSee('Meeting Room No. 1 (CR18 House)');
        $this->assertSame([$booking->id], BookingRequest::applyFilter(new \Illuminate\Http\Request(['coworking_name' => 'CR18']))->pluck('id')->all());
    }

    public function test_the_report_shows_facility_and_price(): void
    {
        $this->space();
        $this->actingAs($this->staff(['manage_reports', 'view_co_workspace_report']))->get('co-working-space-reports')->assertOk()
            ->assertSeeInOrder(['Meeting Room No. 1 (CR18 House)', 'SAR 10 / hour']);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $space = $this->space();
        $actions = [['get', "co-working-space/{$space->id}/edit", 'edit'], ['put', "co-working-space/{$space->id}", 'edit'], ['delete', "co-working-space/{$space->id}", 'delete']];

        foreach ($actions as [$method, $url, $needed]) {
            $this->actingAs($this->staff(array_diff(self::ALL, ["{$needed}_co_workspace"])))->{$method}($url)->assertForbidden();
        }
        $this->actingAs($this->staff(['manage_co_workspace', 'view_co_workspace']))->get('co-working-space')->assertOk()
            ->assertDontSee("co-working-space/{$space->id}/edit")->assertDontSee('Delete this space');
        $this->assertNotSoftDeleted($space);
    }

    public function test_people_see_active_spaces_only_with_facility_price_and_amenities(): void
    {
        $space = $this->space(['space_overview' => '<p>Quiet &amp; bright</p>', 'space_amenities' => '<ul><li>WiFi</li><li>Screen</li></ul>', 'people' => 8, 'space_type' => 'Meeting Room']);
        $near = $this->space(['name' => 'Same House']);
        $pending = $this->space(['name' => 'Hidden Room', 'is_active' => 0]);

        foreach (['customer' => ['user', 5], 'organization_admin' => ['company', 6]] as $role => [$prefix, $step]) {
            $person = User::create(['name' => 'P', 'email' => uniqid('cr18') . '@example.test', 'phone' => '966512345678', 'step' => $step, 'is_active' => 1]);
            $person->assignRole($role);
            $this->actingAs($person);

            $this->get("$prefix/co-work-space")->assertOk()->assertSeeInOrder(['Meeting Room No. 1', 'CR18 House - Riyadh', 'Meeting Room for 8 people', 'Quiet & bright', 'WiFi, Screen', 'SAR 10 / hour'])->assertDontSee('Hidden Room');
            $this->get("$prefix/co-work-space-detail/{$space->id}")->assertOk()->assertSee('<p>Quiet &amp; bright</p>', false)->assertSee('mailto:cr18@example.test', false)
                ->assertSee('Same House')->assertDontSee('Hidden Room');
            $this->get("$prefix/co-work-space-detail/{$pending->id}")->assertNotFound();
            $this->postJson('user/co-work-space/booking', ['coworking_space_id' => $pending->id])->assertUnprocessable()->assertJsonValidationErrors('coworking_space_id');
        }
        $this->assertSame($near->id, $space->otherSpaces()->first()->id);
    }

    private function input(bool $pictures = true): array
    {
        return ['facility_name' => 'CR18 House', 'name' => 'Meeting Room No. 1', 'phone' => '966512345678', 'email' => 'cr18@example.test', 'hourly_price' => 10, 'daily_price' => '',
            'people' => 8, 'space_type' => 'Meeting Room', 'location' => 'Riyadh', 'is_active' => 1, 'is_available' => 1, 'available_from' => '2026-01-01', 'available_until' => '2099-12-31', 'space_overview' => 'a',
            'space_description' => 'b', 'space_amenities' => 'c'] + ($pictures ? ['images' => [$this->png('a.png')]] : []);
    }

    private function png(string $name, int $kb = 1): UploadedFile
    {
        return UploadedFile::fake()->image($name)->size($kb);
    }

    private function space(array $data = []): CoworkingSpace
    {
        return CoworkingSpace::create($data + ['facility_name' => 'CR18 House', 'name' => 'Meeting Room No. 1', 'phone' => '966512345678', 'email' => 'cr18@example.test',
            'hourly_price' => 10, 'location' => 'Riyadh', 'is_active' => 1]);
    }

    private function staff(array $permissions): User
    {
        $role = Role::create(['name' => 'cr18_' . uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user = User::create(['name' => 'CR18 Staff', 'email' => uniqid('cr18s') . '@example.test', 'is_active' => 1]);
        $user->assignRole($role->name);

        return $user;
    }
}
