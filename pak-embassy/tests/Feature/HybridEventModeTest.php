<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Lov;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** CR-009: events can be In Person, Virtual or Hybrid when created, edited, viewed, filtered and reported. */
class HybridEventModeTest extends TestCase
{
    use DatabaseTransactions;

    private const LINK = 'https://meet.example.test/cr9';
    private const AJAX = ['X-Requested-With' => 'XMLHttpRequest'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    public function test_add_and_edit_forms_offer_the_three_modes(): void
    {
        $event = $this->event('hybrid');
        $pages = [
            $this->get('events/store-event/public')->assertOk()->getContent(),
            $this->get("events/edit-event/{$event->id}/public")->assertOk()->getContent(),
        ];

        foreach ($pages as $html) {
            $select = strstr(strstr($html, 'id="event-mode"'), '</select>', true);
            preg_match_all('/<option value="(\w+)"[^>]*>([^<]+)</', $select, $options);
            $this->assertSame(['onsite' => 'In Person', 'virtual' => 'Virtual', 'hybrid' => 'Hybrid'], array_combine($options[1], $options[2]));
        }
        $this->assertMatchesRegularExpression('/value="hybrid" selected/', $pages[1]);
    }

    public function test_hybrid_event_is_created_with_venue_and_link(): void
    {
        $this->post('events/store-event', $this->payload(['event_mode' => 'hybrid', 'meeting_link' => self::LINK]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('events', ['name' => 'CR9 event', 'event_mode' => 'hybrid', 'meeting_link' => self::LINK, 'location' => 'Embassy Hall', 'city' => 'Riyadh']);
    }

    #[DataProvider('modes')]
    public function test_meeting_link_is_required_only_when_people_join_online(string $mode, bool $required): void
    {
        $response = $this->post('events/store-event', $this->payload(['event_mode' => $mode]));

        $required ? $response->assertSessionHasErrors('meeting_link') : $response->assertSessionHasNoErrors();
        $this->assertSame($required ? 0 : 1, Event::where('name', 'CR9 event')->count());
    }

    public static function modes(): array
    {
        return ['in person' => ['onsite', false], 'virtual' => ['virtual', true], 'hybrid' => ['hybrid', true]];
    }

    public function test_link_typed_before_switching_to_in_person_is_not_saved(): void
    {
        $this->post('events/store-event', $this->payload(['event_mode' => 'onsite', 'meeting_link' => self::LINK]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('events', ['name' => 'CR9 event', 'event_mode' => 'onsite', 'meeting_link' => null]);
    }

    public function test_unknown_mode_is_refused(): void
    {
        $this->post('events/store-event', $this->payload(['event_mode' => 'remote']))->assertSessionHasErrors('event_mode');
    }

    public function test_editing_moves_an_event_between_modes(): void
    {
        $event = $this->event('onsite');

        $this->post("events/edit-event/{$event->id}", $this->payload(['event_mode' => 'hybrid', 'meeting_link' => self::LINK]))->assertSessionHasNoErrors();
        $event->refresh();
        $this->assertSame(['hybrid', self::LINK, 'Embassy Hall'], [$event->event_mode, $event->meeting_link, $event->location]);

        $this->post("events/edit-event/{$event->id}", $this->payload(['event_mode' => 'onsite']))->assertSessionHasNoErrors();
        $event->refresh();
        $this->assertSame(['onsite', null], [$event->event_mode, $event->meeting_link]);
    }

    public function test_saving_minutes_keeps_the_hybrid_meeting_link(): void
    {
        $event = $this->event('hybrid');

        $this->postJson("events/{$event->id}/minutes", ['event_mom_detail' => '<p>Notes</p>'])->assertOk();

        $this->assertSame(['hybrid', self::LINK], [$event->fresh()->event_mode, $event->fresh()->meeting_link]);
    }

    #[DataProvider('details')]
    public function test_detail_pages_show_the_venue_and_link_that_apply(string $mode, string $label, bool $link, bool $venue): void
    {
        $event = $this->event($mode);
        $views = ['super-admin.events.view', 'user-dashboard.event.event-detail', 'company-dashboard.event.event-detail'];
        $data = ['event' => $event, 'relatedEvents' => collect(), 'isAttendee' => false, 'eventEnded' => false, 'hasMoM' => false, 'isEnrolled' => false];

        foreach ($views as $view) {
            $html = view($view, $data + ['errors' => new \Illuminate\Support\ViewErrorBag])->renderSections()['content'];
            $this->assertStringContainsString("Event Mode:</strong> $label", $html, $view);
            $this->assertSame($link, str_contains($html, 'Join Meeting'), "$view link");
            $this->assertSame($venue, str_contains($html, 'Embassy Hall'), "$view venue");
        }
    }

    public static function details(): array
    {
        return [['onsite', 'In Person', false, true], ['virtual', 'Virtual', true, false], ['hybrid', 'Hybrid', true, true]];
    }

    #[DataProvider('listings')]
    public function test_list_and_report_show_and_filter_the_mode(string $url): void
    {
        foreach (['onsite', 'virtual', 'hybrid'] as $mode) {
            $this->event($mode, "CR9 $mode");
        }

        $this->get($url)->assertOk()->assertSee('Event Mode')->assertSee('All Event Modes')
            ->assertSeeInOrder(['CR9 hybrid', '>Hybrid</td>', 'CR9 virtual', '>Virtual</td>', 'CR9 onsite', '>In Person</td>'], false);

        $this->get("$url?event_mode=hybrid")->assertOk()
            ->assertSee('CR9 hybrid')->assertDontSee('CR9 virtual')->assertDontSee('CR9 onsite')
            ->assertSee('<option value="hybrid" selected>Hybrid</option>', false);

        // Search, paging and exports use this request.
        $json = $this->get("$url?event_mode=hybrid&name=CR9&per_page=500", self::AJAX)->assertOk()->json();
        $this->assertStringContainsString('CR9 hybrid', $json['html']);
        $this->assertStringNotContainsString('CR9 virtual', $json['html']);
        $this->assertStringContainsString('of 1 entries', $json['pagination']);
        $this->assertStringContainsString('event_mode=hybrid', $json['pagination']);
    }

    #[DataProvider('listings')]
    public function test_every_row_has_as_many_cells_as_the_header(string $url): void
    {
        $this->event('hybrid');
        $rows = [strstr($this->get($url)->getContent(), '<table'), $this->get($url, self::AJAX)->json('html')];

        $count = fn (string $html, string $tag) => preg_match_all("/<$tag\b/", preg_replace('/\{\{--.*?--\}\}/s', '', $html));
        $head = strstr($rows[0], '</thead>', true);
        $body = strstr(strstr($rows[0], '<tbody'), '</tbody>', true);
        foreach ([$body, $rows[1]] as $html) {
            $this->assertSame($count($head, 'th'), $count(strstr($html, '</tr>', true), 'td'));
        }
    }

    public static function listings(): array
    {
        return ['events list' => ['events'], 'events report' => ['event-reports']];
    }

    #[DataProvider('listings')]
    public function test_malformed_filter_does_not_break_the_page(string $url): void
    {
        $this->get("$url?event_mode[]=x")->assertOk();
        $this->get("$url?event_mode=unknown")->assertOk()->assertSee('No record found');
    }

    public function test_other_listings_do_not_get_the_filter(): void
    {
        $this->get('users')->assertOk()->assertDontSee('eventModeFilter')->assertDontSee('event_mode');
    }

    private function event(string $mode, string $name = 'CR9 event'): Event
    {
        return Event::create([
            'name' => $name, 'event_mode' => $mode, 'event_type' => 'public', 'status_id' => $this->activeStatus(), 'domain_id' => $this->domain(),
            'start_date' => now()->addDays(5)->toDateString(), 'end_date' => now()->addDays(6)->toDateString(),
            'start_time' => '10:00:00', 'end_time' => '12:00:00', 'location' => 'Embassy Hall', 'city' => 'Riyadh',
            'meeting_link' => $mode === 'onsite' ? null : self::LINK,
            'event_overview' => 'o', 'event_agenda' => 'a', 'event_format' => 'f',
        ]);
    }

    private function payload(array $extra): array
    {
        return $extra + [
            'name' => 'CR9 event', 'event_type' => 'public', 'status_id' => $this->activeStatus(), 'domain_id' => $this->domain(),
            'start_date' => now()->addDays(5)->format('d-m-Y'), 'end_date' => now()->addDays(6)->format('d-m-Y'),
            'start_time' => '10:00 AM', 'end_time' => '12:00 PM', 'location' => 'Embassy Hall', 'city' => 'Riyadh',
            'event_overview' => '<p>o</p>', 'event_agenda' => '<p>a</p>', 'event_format' => '<p>f</p>',
        ];
    }

    private function domain(): int
    {
        return Lov::where('lov_type_id', 4)->value('id');
    }

    private function activeStatus(): int
    {
        return Status::where('slug', 'active')->value('id');
    }
}
