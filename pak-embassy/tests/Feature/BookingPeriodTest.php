<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\CoworkingSpace;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** CR-017: bookings by hours or days, pending until authorized staff approve or reject them. */
class BookingPeriodTest extends TestCase
{
    use DatabaseTransactions;

    private const STAFF = ['manage_co_workspace', 'view_co_workspace', 'view_co_workspace_request'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2030-01-01 08:00:00'); // 11:00 in Saudi Arabia
    }

    public static function periods(): array
    {
        return [ // type, start, end, duration, price at SAR 100.50 an hour and SAR 900 a day
            'two hours' => ['hours', '2030-01-02 09:00', '2030-01-02 11:00', '2 hours', 'SAR 201'],
            'one hour, today' => ['hours', '2030-01-01 11:30', '2030-01-01 12:30', '1 hour', 'SAR 100.50'],
            'half hours' => ['hours', '2030-01-02 09:30', '2030-01-02 12:00', '2.5 hours', 'SAR 251.25'],
            'over midnight' => ['hours', '2030-01-02 22:00', '2030-01-03 02:00', '4 hours', 'SAR 402'],
            'one day' => ['days', '2030-01-02 09:00', '2030-01-02 17:00', '1 day', 'SAR 900'],
            'three days' => ['days', '2030-01-02 15:00', '2030-01-04 10:00', '3 days', 'SAR 2,700'],
            'over a leap day' => ['days', '2032-02-28 09:00', '2032-03-01 17:00', '3 days', 'SAR 2,700'],
        ];
    }

    #[DataProvider('periods')]
    public function test_the_duration_and_price_are_calculated_and_the_booking_is_pending(string $type, string $start, string $end, string $duration, string $price): void
    {
        $space = $this->space();
        $this->actingAs($this->person())->postJson('user/co-work-space/booking', ['duration' => 99, 'duration_count' => 99, 'total_price' => 1] + $this->input($space, $type, $start, $end))->assertOk();

        $booking = $space->bookingRequests()->sole();
        $this->assertSame([$duration, $price, 'Pending', $start, $end], [$booking->duration_label, $booking->price_label, $booking->status_label, $booking->start_label, $booking->end_label]);
        $this->assertSame(1, $space->newRequestsCount());

        $this->get("user/co-work-space-detail/{$space->id}")->assertOk()->assertSee('Book Now')->assertSee("$start to $end")->assertSee($duration);
        $this->actingAs($this->staff())->get('co-working-space/requests')->assertOk()->assertSeeInOrder([$start, $end, $duration, $price, 'Pending']);
        $this->get("co-working-space/{$space->id}/requests")->assertOk()->assertSeeInOrder(['Ana Bell', $start, $end, $duration, $price, 'Pending']);
        $html = $this->get("co-working-space/workspace-enquiry/{$booking->id}")->assertOk()->json('html');
        foreach (['Ana Bell', '966512345678', "$start to $end", "$duration, $price", 'Meeting Room No. 1'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('>Accept<', $html);
    }

    public static function wrong(): array
    {
        return [
            'end before start' => [['end_date' => '2030-01-01'], 'end_date'],
            'end time before start time' => [['end_time' => '08:00'], 'end_time'],
            'no time at all' => [['end_time' => '09:00'], 'end_time'],
            'same for days' => [['duration_type' => 'days', 'end_time' => '08:00'], 'end_time'],
            'half an hour' => [['end_time' => '09:30'], 'end_time'],
            'past day' => [['start_date' => '2029-12-31'], 'start_date'],
            'earlier today in Saudi Arabia' => [['start_date' => '2030-01-01', 'start_time' => '10:30'], 'start_time'],
            'longer than a year' => [['duration_type' => 'days', 'end_date' => '2031-01-03'], 'end_date'],
            'no such date' => [['start_date' => '2030-02-30', 'end_date' => '2030-03-02'], 'start_date'],
            'odd minutes' => [['end_time' => '11:10'], 'end_time'],
            'months' => [['duration_type' => 'months'], 'duration_type'],
            'no type' => [['duration_type' => ''], 'duration_type'],
            'no start date' => [['start_date' => ''], 'start_date'],
            'no end date' => [['end_date' => ''], 'end_date'],
            'no start time' => [['start_time' => ''], 'start_time'],
            'no end time' => [['end_time' => ''], 'end_time'],
            'unknown people' => [['people_count' => 'many'], 'people_count'],
        ];
    }

    #[DataProvider('wrong')]
    public function test_wrong_periods_are_refused(array $change, string $field): void
    {
        $space = $this->space();
        $this->actingAs($this->person())->postJson('user/co-work-space/booking', $change + $this->input($space))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame(0, $space->bookingRequests()->count());
    }

    public function test_a_space_is_booked_only_the_way_it_is_priced(): void
    {
        $daily = $this->space(['hourly_price' => null]);
        $this->actingAs($this->person())->get("user/co-work-space-detail/{$daily->id}")->assertOk()
            ->assertSee('Days (SAR 900 / day)')->assertDontSee('id="duration_hours"', false);
        $this->postJson('user/co-work-space/booking', $this->input($daily))->assertJsonValidationErrors(['duration_type' => 'This space cannot be booked by hours.']);
        $this->postJson('user/co-work-space/booking', ['duration_type' => 'days'] + $this->input($daily))->assertOk();

        // Saved before CR-018: no price to calculate with
        $old = $this->space(['hourly_price' => null, 'daily_price' => null, 'starting_price' => '5000', 'month_rentals' => 1]);
        $this->postJson('user/co-work-space/booking', $this->input($old))->assertOk();
        $this->assertSame('-', $old->bookingRequests()->sole()->price_label);
    }

    public function test_staff_with_the_permission_approve_and_a_room_is_never_approved_twice_for_the_same_time(): void
    {
        $space = $this->space();
        [$first, $overlap, $next, $day] = [
            $this->book($space, 'hours', '2030-01-02 09:00', '2030-01-02 11:00'),
            $this->book($space, 'hours', '2030-01-02 10:30', '2030-01-02 12:00'),
            $this->book($space, 'hours', '2030-01-02 11:00', '2030-01-02 12:00'),
            $this->book($space, 'days', '2030-01-02 18:00', '2030-01-03 10:00'),
        ];
        $this->actingAs($this->staff());
        foreach (['accept', 'reject', 'in-review'] as $action) {
            $this->post("co-working-space/workspace-enquiry/{$first->id}/$action")->assertForbidden();
        }

        $this->actingAs($this->staff([...self::STAFF, 'approve_co_workspace_request']));
        $this->assertStringContainsString('>Accept<', $this->get("co-working-space/workspace-enquiry/{$first->id}")->json('html'));
        $accept = fn ($booking) => $this->post("co-working-space/workspace-enquiry/{$booking->id}/accept");
        $accept($first)->assertSessionHas('success');
        $accept($first)->assertSessionHas('success'); // Again changes nothing
        $accept($overlap)->assertSessionHas('error');
        $accept($day)->assertSessionHas('error'); // The whole day is needed
        $accept($next)->assertSessionHas('success'); // Starts when the first one ends
        $this->assertSame(['Approved', 'Pending', 'Approved', 'Pending'], array_map(fn ($b) => $b->fresh()->status_label, [$first, $overlap, $next, $day]));
        $this->assertStringContainsString('Other approved bookings at this time: 2', $this->get("co-working-space/workspace-enquiry/{$day->id}")->json('html'));

        // Free again after a rejection
        $this->post("co-working-space/workspace-enquiry/{$first->id}/reject");
        $this->post("co-working-space/workspace-enquiry/{$next->id}/in-review");
        $accept($day)->assertSessionHas('success');

        $this->withSession(['error' => 'Not <b>accepted</b>'])->get('co-working-space/requests')->assertOk()->assertSee('showToast(', false)->assertDontSee('<b>accepted', false);
    }

    public function test_people_cannot_request_a_taken_time_or_the_same_time_twice(): void
    {
        $space = $this->space();
        $approved = Status::getStatusIdBySlug('approved');
        $this->book($space, 'days', '2030-01-05 09:00', '2030-01-06 17:00', ['status_id' => $approved]);
        $me = $this->person();
        $post = fn ($start, $end, $type = 'hours') => $this->actingAs($me)->postJson('user/co-work-space/booking', $this->input($space, $type, $start, $end));

        $post('2030-01-06 20:00', '2030-01-06 22:00')->assertJsonValidationErrors(['start_date' => 'This space is already booked for this time.']);
        $post('2030-01-04 22:00', '2030-01-05 00:00')->assertOk();
        $post('2030-01-07 00:00', '2030-01-07 02:00')->assertOk();
        $post('2030-01-07 01:00', '2030-01-07 03:00')->assertJsonValidationErrors(['start_date' => 'You have already requested']);
        $this->actingAs($this->person())->postJson('user/co-work-space/booking', $this->input($space, 'hours', '2030-01-07 01:00', '2030-01-07 03:00'))->assertOk(); // Only pending so far

        // After a rejection the person can ask again
        $space->bookingRequests()->where('user_id', $me->id)->update(['status_id' => Status::getStatusIdBySlug('rejected')]);
        $post('2030-01-07 01:00', '2030-01-07 03:00')->assertOk();

        // Open spaces and desks are shared by several bookings
        $shared = $this->space(['space_type' => 'Coworking Space']);
        [$one, $two] = [$this->book($shared, 'days', '2030-01-05 09:00', '2030-01-05 17:00', ['status_id' => $approved]), $this->book($shared, 'days', '2030-01-05 09:00', '2030-01-05 17:00')];
        $this->postJson('user/co-work-space/booking', $this->input($shared, 'hours', '2030-01-05 09:00', '2030-01-05 11:00'))->assertOk();
        $this->actingAs($this->staff([...self::STAFF, 'approve_co_workspace_request']))->post("co-working-space/workspace-enquiry/{$two->id}/accept")->assertSessionHas('success');
    }

    public function test_requests_made_before_stay_readable(): void
    {
        $space = $this->space();
        $old = BookingRequest::create(['coworking_space_id' => $space->id, 'user_id' => ($me = $this->person())->id, 'people_count' => '2', 'duration' => '3-6', 'first_name' => 'Old', 'estimated_start_date' => '2030-02-01']);

        $this->actingAs($this->staff([...self::STAFF, 'approve_co_workspace_request']))->get('co-working-space/requests')->assertOk()->assertSeeInOrder(['2030-02-01', '3-6 months', 'Pending']);
        $this->assertStringContainsString('3-6 months', $this->get("co-working-space/workspace-enquiry/{$old->id}")->assertOk()->json('html'));
        $this->post("co-working-space/workspace-enquiry/{$old->id}/accept")->assertSessionHas('success');
        $this->assertSame('2030-08-01', $old->fresh()->end_date->toDateString());
        $this->actingAs($me)->get("user/co-work-space-detail/{$space->id}")->assertOk()->assertSee('3-6 months');
    }

    public function test_requests_can_be_searched_by_status(): void
    {
        $space = $this->space();
        $pending = $this->book($space, 'hours', '2030-01-02 09:00', '2030-01-02 11:00', ['status_id' => null]);
        $approved = $this->book($space, 'hours', '2030-01-03 09:00', '2030-01-03 11:00', ['status_id' => Status::getStatusIdBySlug('approved')]);
        $find = fn ($status) => $space->bookingRequests()->applyFilter(new \Illuminate\Http\Request(['status' => $status]))->pluck('id')->all();
        $this->assertSame([[$pending->id], [$approved->id]], [$find('Pend'), $find('appr')]);
    }

    public function test_the_company_dashboard_shows_only_an_approved_booking_that_is_running(): void
    {
        $company = $this->person('organization_admin', 6);
        $space = $this->space();
        $booking = $this->book($space, 'days', '2030-01-01 09:00', '2030-01-02 17:00', ['user_id' => $company->id]);
        $this->actingAs($company);
        $running = fn () => $company->fresh()->latestActiveBookingRequest?->id;

        $this->assertNull($running());
        $booking->update(['status_id' => Status::getStatusIdBySlug('approved')]);
        $this->assertSame($booking->id, $running());
        $this->get('company/dashboard')->assertOk()->assertSee('01/01/2030 09:00')->assertSee('01/02/2030 17:00');
        Carbon::setTestNow('2030-01-02 15:00:00'); // 18:00 in Saudi Arabia
        $this->assertNull($running());
        $this->get("company/co-work-space-detail/{$space->id}")->assertOk()->assertSee('Book Now')->assertDontSee('id="myBookings"', false);
    }

    private function input(CoworkingSpace $space, string $type = 'hours', string $start = '2030-01-02 09:00', string $end = '2030-01-02 11:00'): array
    {
        [$startDate, $startTime, $endDate, $endTime] = [...explode(' ', $start), ...explode(' ', $end)];

        return ['coworking_space_id' => $space->id, 'people_count' => '2', 'space_type' => 'meeting_room', 'duration_type' => $type, 'start_date' => $startDate,
            'start_time' => $startTime, 'end_date' => $endDate, 'end_time' => $endTime, 'first_name' => 'Ana', 'last_name' => 'Bell',
            'phone_number' => '966512345678', 'email' => 'ana@example.test', 'terms' => 'on'];
    }

    private function book(CoworkingSpace $space, string $type, string $start, string $end, array $data = []): BookingRequest
    {
        return BookingRequest::create($data + ['coworking_space_id' => $space->id, 'user_id' => $this->person()->id, 'status_id' => Status::getStatusIdBySlug('pending'), 'people_count' => '2',
            'duration_type' => $type, 'duration_count' => 1, 'starts_at' => $start, 'ends_at' => $end, 'estimated_start_date' => substr($start, 0, 10), 'first_name' => 'B']);
    }

    private function space(array $data = []): CoworkingSpace
    {
        return CoworkingSpace::create($data + ['facility_name' => 'CR17 House', 'name' => 'Meeting Room No. 1', 'space_type' => 'Meeting Room', 'phone' => '966512345678', 'email' => 'cr17@example.test',
            'hourly_price' => 100.5, 'daily_price' => 900, 'location' => 'Riyadh', 'is_active' => 1, 'is_available' => true]);
    }

    private function person(string $role = 'customer', int $step = 5): User
    {
        $user = User::create(['name' => 'P', 'email' => uniqid('cr17') . '@example.test', 'phone' => '966512345678', 'step' => $step, 'is_active' => 1]);
        $user->assignRole($role);

        return $user;
    }

    private function staff(array $permissions = self::STAFF): User
    {
        $role = Role::create(['name' => 'cr17_' . uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user = User::create(['name' => 'CR17 Staff', 'email' => uniqid('cr17s') . '@example.test', 'is_active' => 1]);
        $user->assignRole($role->name);

        return $user;
    }
}
