<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\CoworkingSpace;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** CR-016: Available / Not Available is separate from the Active / Pending publication status. */
class SpaceAvailabilityTest extends TestCase
{
    use DatabaseTransactions;

    private const STAFF = ['manage_co_workspace', 'view_co_workspace'];

    public function test_authorized_staff_change_the_availability_and_nothing_else(): void
    {
        $space = $this->space(['is_active' => 0]);
        $this->assertTrue($space->fresh()->is_available);
        $this->actingAs($this->staff([...self::STAFF, 'edit_co_workspace']));

        $this->get('co-working-space')->assertOk()->assertSee('Mark as Not Available');
        $this->patch("co-working-space/{$space->id}/availability", ['is_available' => 0, 'is_active' => 1, 'name' => 'Hacked'])
            ->assertRedirect()->assertSessionHas('success', 'CR16 Room is now Not Available.');

        $changed = $space->fresh();
        $this->assertFalse($changed->is_available);
        $this->assertEquals([0, 'CR16 Room'], [$changed->is_active, $changed->name]);
        $this->get('co-working-space')->assertSee('Mark as Available');
        $this->get("co-working-space/{$space->id}/show")->assertOk()->assertSeeInOrder(['Status', 'Pending', 'Availability', 'Not Available']);

        $this->patch("co-working-space/{$space->id}/availability", ['is_available' => 1])->assertSessionHas('success', 'CR16 Room is now Available.');
        $this->assertTrue($space->fresh()->is_available);
    }

    public function test_wrong_values_are_refused(): void
    {
        $space = $this->space();
        $this->actingAs($this->staff([...self::STAFF, 'edit_co_workspace']));

        foreach ([[], ['is_available' => ''], ['is_available' => 'maybe']] as $input) {
            $this->patchJson("co-working-space/{$space->id}/availability", $input)->assertUnprocessable()->assertJsonValidationErrors('is_available');
        }
        $this->assertTrue($space->fresh()->is_available);
    }

    public function test_a_space_name_is_shown_as_text_in_the_message(): void
    {
        $space = $this->space(['name' => '<img src=x>']);
        $this->actingAs($this->staff([...self::STAFF, 'edit_co_workspace']));

        $this->from('co-working-space')->followingRedirects()->patch("co-working-space/{$space->id}/availability", ['is_available' => 0])
            ->assertOk()->assertSee('showToast("\u0026lt;img src=x\u0026gt; is now Not Available.")', false);
    }

    public function test_others_cannot_change_it(): void
    {
        $space = $this->space();
        $url = "co-working-space/{$space->id}/availability";

        $this->patchJson($url, ['is_available' => 0])->assertRedirect();
        $this->actingAs($this->staff([...self::STAFF, 'create_co_workspace', 'view_co_workspace_request']));
        $this->get('co-working-space')->assertOk()->assertSee('CR16 Room')->assertDontSee('Mark as');
        $this->patchJson($url, ['is_available' => 0])->assertForbidden();
        $this->actingAs($this->person())->patch($url, ['is_available' => 0]);

        $this->assertTrue($space->fresh()->is_available);
    }

    public function test_search_and_export_rows_match_the_table_columns(): void
    {
        $this->space();
        $this->actingAs($this->staff([...self::STAFF, 'edit_co_workspace']));
        $headers = substr_count(strstr($this->get('co-working-space')->getContent(), '</thead>', true), '<th ');

        $html = $this->get('co-working-space?name=CR16', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('html');
        $this->assertSame($headers, substr_count($html, '<td'));
        $this->assertStringContainsString('Available', $html);
    }

    public function test_a_meeting_room_can_be_added_as_not_available(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff([...self::STAFF, 'create_co_workspace']));
        $this->get('create-co-working-space')->assertOk()->assertSee('name="is_available"', false);

        $input = ['name' => 'CR16 New', 'phone' => '966512345678', 'email' => 'cr16-new@example.test', 'facility_name' => 'CR16 House', 'hourly_price' => 100,
            'people' => 8, 'space_type' => 'Meeting Room', 'location' => 'Riyadh', 'is_active' => 1, 'available_from' => '2026-01-01', 'available_until' => '2099-12-31', 'space_overview' => 'a', 'space_description' => 'b',
            'space_amenities' => 'c', 'images' => [UploadedFile::fake()->image('room.png')]];
        $this->post('co-working-space', $input)->assertSessionHasErrors('is_available');
        $this->post('co-working-space', ['is_available' => 0] + $input)->assertSessionHasNoErrors()->assertRedirect(route('co-working-space.index'));

        $space = CoworkingSpace::where('email', 'cr16-new@example.test')->firstOrFail();
        $this->assertEquals([false, 1, 'Meeting Room'], [$space->is_available, $space->is_active, $space->space_type]);
    }

    public function test_people_see_the_availability_and_cannot_book_a_space_that_is_not_available(): void
    {
        $space = $this->space(['is_available' => false]);
        $booking = ['coworking_space_id' => $space->id, 'people_count' => '2', 'space_type' => 'co_workspace', 'duration_type' => 'days', 'start_time' => '09:00', 'end_time' => '17:00', 'first_name' => 'A',
            'last_name' => 'B', 'phone_number' => '966512345678', 'email' => 'a@example.test', 'start_date' => now()->addWeek()->toDateString(), 'end_date' => now()->addWeek()->toDateString(), 'terms' => '1'];

        $this->actingAs($this->person());
        $this->get('user/co-work-space')->assertOk()->assertSee('Not Available');
        $this->get("user/co-work-space-detail/{$space->id}")->assertOk()->assertSee('Not Available')->assertDontSee('Book Now');
        $this->postJson('user/co-work-space/booking', $booking)->assertUnprocessable()
            ->assertJsonPath('errors.coworking_space_id.0', 'This space is not available for booking at the moment.');
        $this->assertSame(0, BookingRequest::where('coworking_space_id', $space->id)->count());

        $space->update(['is_available' => true]);
        $this->get("user/co-work-space-detail/{$space->id}")->assertOk()->assertSee('Book Now')->assertDontSee('Not Available');
        $this->postJson('user/co-work-space/booking', $booking)->assertOk();
        $this->assertSame(1, BookingRequest::where('coworking_space_id', $space->id)->count());

        $company = $this->person('organization_admin', 6);
        $space->update(['is_available' => false]);
        $this->actingAs($company)->get('company/co-work-space')->assertOk()->assertSee('Not Available');
        $this->get("company/co-work-space-detail/{$space->id}")->assertOk()->assertSee('Not Available')->assertDontSee('Book Now');
    }

    public function test_the_dates_decide_when_a_space_is_available(): void
    {
        $today = BookingRequest::localNow()->startOfDay();
        $day = fn (int $n) => $today->copy()->addDays($n)->toDateString();
        $cases = [[0, 0, true], [-5, 5, true], [-5, 0, true], [0, 5, true], [1, 5, false], [-5, -1, false]];
        foreach ($cases as [$from, $until, $open]) {
            $space = $this->space(['available_from' => $day($from), 'available_until' => $day($until)]);
            $this->assertSame($open, $space->fresh()->isOpen(), "$from to $until");
        }
        $this->assertTrue($this->space()->isOpen(), 'a space saved without dates stays open');
        $this->assertFalse($this->space(['is_available' => false, 'available_from' => $day(-1), 'available_until' => $day(5)])->isOpen());
    }

    public function test_the_day_is_the_saudi_day(): void
    {
        $space = $this->space(['available_from' => '2027-03-10', 'available_until' => '2027-03-10']);
        foreach (['2027-03-09 20:59' => false, '2027-03-09 21:01' => true, '2027-03-10 20:59' => true, '2027-03-10 21:01' => false] as $utc => $open) {
            $this->travelTo(\Carbon\Carbon::parse($utc, 'UTC'));
            $this->assertSame($open, $space->isOpen(), $utc);
        }
    }

    public function test_bookings_must_fit_in_the_dates(): void
    {
        $day = fn (int $n) => BookingRequest::localNow()->addDays($n)->toDateString();
        $space = $this->space(['available_from' => $day(-1), 'available_until' => $day(5)]);
        $booking = fn (int $start, int $end) => ['coworking_space_id' => $space->id, 'people_count' => '2', 'space_type' => 'meeting_room', 'duration_type' => 'days', 'start_time' => '09:00',
            'end_time' => '17:00', 'first_name' => 'A', 'last_name' => 'B', 'phone_number' => '966512345678', 'email' => 'a@example.test', 'start_date' => $day($start), 'end_date' => $day($end), 'terms' => '1'];
        $this->actingAs($this->person());

        $this->get("user/co-work-space-detail/{$space->id}")->assertOk()->assertSee('Book Now')->assertSee($space->booking_dates)->assertSee('max="' . $day(5) . '"', false);
        $this->postJson('user/co-work-space/booking', $booking(4, 6))->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->postJson('user/co-work-space/booking', $booking(6, 7))->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->postJson('user/co-work-space/booking', $booking(4, 5))->assertOk();

        foreach ([[2, 9], [-9, -1]] as [$from, $until]) {
            $space->update(['available_from' => $day($from), 'available_until' => $day($until)]);
            $this->get("user/co-work-space-detail/{$space->id}")->assertOk()->assertSee('Not Available')->assertDontSee('Book Now');
            $this->postJson('user/co-work-space/booking', $booking(3, 3))->assertUnprocessable()->assertJsonValidationErrors('coworking_space_id');
        }
        $this->assertSame(1, BookingRequest::where('coworking_space_id', $space->id)->count());
    }

    public function test_companies_follow_the_dates_and_staff_are_told_about_them(): void
    {
        $day = fn (int $n) => BookingRequest::localNow()->addDays($n)->toDateString();
        $space = $this->space(['is_available' => false, 'available_from' => $day(3), 'available_until' => $day(6)]);
        $this->actingAs($this->staff([...self::STAFF, 'edit_co_workspace']))->patch("co-working-space/{$space->id}/availability", ['is_available' => 1])
            ->assertSessionHas('success', "CR16 Room is marked as Available, but can only be booked from {$space->booking_dates}.");

        $company = $this->person('organization_admin', 6);
        $url = "company/co-work-space-detail/{$space->id}";
        $this->actingAs($company)->get($url)->assertOk()->assertSee($space->booking_dates)->assertDontSee('Book Now');
        $space->update(['available_from' => $day(0)]);
        $this->get($url)->assertOk()->assertSee('Book Now');
        $this->get('company/co-work-space')->assertOk()->assertSee($space->fresh()->booking_dates);
    }

    public function test_staff_must_choose_valid_dates_and_can_change_them(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff([...self::STAFF, 'create_co_workspace', 'edit_co_workspace']));
        $day = fn (int $n) => BookingRequest::localNow()->addDays($n)->toDateString();
        $input = ['name' => 'Dated', 'phone' => '966512345678', 'email' => 'dated@example.test', 'facility_name' => 'Dated House', 'hourly_price' => 100, 'people' => 8, 'space_type' => 'Meeting Room',
            'location' => 'Riyadh', 'is_active' => 1, 'is_available' => 1, 'space_overview' => 'a', 'space_description' => 'b', 'space_amenities' => 'c'];
        $picture = ['images' => [UploadedFile::fake()->image('room.png')]];

        $this->post('co-working-space', $input + $picture)->assertSessionHasErrors(['available_from', 'available_until']);
        $this->post('co-working-space', ['available_from' => '0027-01-10', 'available_until' => $day(3)] + $input + $picture)->assertSessionHasErrors('available_from');
        foreach ([[5, 4], [-5, -1]] as [$from, $until]) {
            $this->post('co-working-space', ['available_from' => $day($from), 'available_until' => $day($until)] + $input + $picture)->assertSessionHasErrors('available_until');
        }
        $this->post('co-working-space', ['available_from' => 'soon', 'available_until' => $day(3)] + $input + $picture)->assertSessionHasErrors('available_from');
        $this->post('co-working-space', ['available_from' => $day(0), 'available_until' => $day(3)] + $input + $picture)->assertSessionHasNoErrors();

        $space = CoworkingSpace::where('email', 'dated@example.test')->firstOrFail();
        $this->get("co-working-space/{$space->id}/edit")->assertOk()->assertSee('value="' . $day(3) . '"', false);
        $this->get('co-working-space')->assertOk()->assertSee('Mark as Not Available')->assertSee($space->booking_dates);

        // Its last day has passed: other details can still be edited, and the list offers new dates
        $this->put("co-working-space/{$space->id}", ['available_from' => $day(-5), 'available_until' => $day(-1)] + $input)->assertSessionHasNoErrors();
        $this->assertFalse($space->fresh()->isOpen());
        $row = strstr(strstr($this->get('co-working-space')->assertOk()->getContent(), "id=\"space-{$space->id}\""), '</tr>', true);
        $this->assertStringContainsString('Change Booking Dates', $row);
        $this->assertStringNotContainsString('Mark as', $row);
        $this->put("co-working-space/{$space->id}", ['available_from' => $day(0), 'available_until' => $day(9)] + $input)->assertSessionHasNoErrors();
        $this->assertTrue($space->fresh()->isOpen());
    }

    private function space(array $data = []): CoworkingSpace
    {
        return CoworkingSpace::create($data + ['name' => 'CR16 Room', 'phone' => '966512345678', 'email' => 'cr16@example.test', 'space_type' => 'Meeting Room', 'is_active' => 1]);
    }

    private function staff(array $permissions): User
    {
        $role = Role::create(['name' => 'cr16_' . uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user = User::create(['name' => 'CR16 Staff', 'email' => uniqid('cr16') . '@example.test', 'is_active' => 1]);
        $user->assignRole($role->name);

        return $user;
    }

    private function person(string $role = 'customer', int $step = 5): User
    {
        $user = User::create(['name' => 'CR16 Person', 'email' => uniqid('cr16p') . '@example.test', 'phone' => '966512345678', 'step' => $step, 'is_active' => 1]);
        $user->assignRole($role);

        return $user;
    }
}
