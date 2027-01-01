<?php

namespace Tests\Feature;

use App\Models\ActionItem;
use App\Models\Event;
use App\Models\Lov;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** CR-011: staff export event action items to Excel, limited by their permissions and the event filters. */
class ActionItemExportTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = 'events/action-items/export';
    private const COLUMNS = ['Event Name', 'Action Item', 'Description', 'Assigned To', 'Due Date', 'Status', 'Comment', 'Lead Identification Status', 'Lead Description'];

    private User $admin;
    private Event $expo;
    private Event $webinar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail();
        $this->actingAs($this->admin);
        $this->expo = $this->event('CR11 Expo', 'onsite', 'Riyadh');
        $this->webinar = $this->event('CR11 Webinar', 'virtual', 'Jeddah');
        $this->item($this->expo, 'Call buyer', [
            'description' => 'About <rice>', 'assigned_to' => $this->admin->id, 'due_date' => '2027-02-03', 'status' => 'in_progress',
            'comment' => 'Urgent', 'is_lead' => true, 'lead_description' => '20 tons',
        ]);
        $this->item($this->webinar, 'Send slides');
    }

    public function test_export_buttons_carry_the_requested_columns(): void
    {
        foreach (['events', "events/{$this->expo->id}/action-items"] as $url) {
            preg_match('/data-columns="([^"]+)"/', $this->get($url)->assertOk()->getContent(), $match);
            $this->assertSame(self::COLUMNS, json_decode(html_entity_decode($match[1]), true));
        }
        $this->get('events')->assertSee('data-url="' . route('events.action-items.export') . '"', false)->assertSee('Action Items (Excel)');
        $this->get('users')->assertOk()->assertDontSee('data-columns');
    }

    public function test_rows_hold_every_column_in_order(): void
    {
        $rows = $this->export(['name' => 'CR11']);

        $this->assertSame([
            ['CR11 Webinar', 'Send slides', '-', '-', '-', 'Pending', '---', 'No', '-'],
            ['CR11 Expo', 'Call buyer', 'About <rice>', $this->admin->name, '03/02/2027', 'In Progress', 'Urgent', 'Yes', '20 tons'],
        ], $rows);
    }

    #[DataProvider('filters')]
    public function test_export_follows_the_event_filters(array $filter, array $expected): void
    {
        $this->assertSame($expected, array_column($this->export($filter), 1));
    }

    public static function filters(): array
    {
        return [
            'event name' => [['name' => 'CR11 Expo'], ['Call buyer']],
            'event mode' => [['name' => 'CR11', 'event_mode' => 'virtual'], ['Send slides']],
            'city' => [['name' => 'CR11', 'city' => 'Riyadh'], ['Call buyer']],
            'mode and city without a match' => [['name' => 'CR11', 'event_mode' => 'virtual', 'city' => 'Riyadh'], []],
        ];
    }

    public function test_deleted_events_and_items_are_left_out(): void
    {
        $this->expo->delete();
        $this->webinar->actionItems()->delete();

        $this->assertSame([], $this->export(['name' => 'CR11']));
    }

    public function test_every_page_is_reachable_without_repeats(): void
    {
        foreach (range(1, 5) as $number) {
            $this->item($this->expo, "Extra $number");
        }

        $pages = array_map(fn ($page) => array_column($this->export(['name' => 'CR11', 'per_page' => 3, 'page' => $page]), 1), [1, 2, 3]);
        $this->assertSame([3, 3, 1], array_map('count', $pages));
        $this->assertCount(7, array_unique(array_merge(...$pages)));
        $this->assertStringContainsString('of 7 entries', preg_replace('/\s+/', ' ', $this->get(self::URL . '?name=CR11&per_page=0')->assertOk()->json('pagination')));
    }

    #[DataProvider('permissions')]
    public function test_only_staff_who_can_view_events_can_export(array $permissions, bool $allowed): void
    {
        $role = Role::unguarded(fn () => Role::query()->create(['name' => 'cr11-role', 'guard_name' => 'web']));
        $role->givePermissionTo($permissions);
        $staff = User::create(['name' => 'Staff', 'email' => 'cr11@example.test', 'phone' => '966500000011', 'is_active' => 1]);

        $this->actingAs($staff->assignRole($role))->getJson(self::URL)->assertStatus($allowed ? 200 : 403);
    }

    public static function permissions(): array
    {
        return [
            'manage and view' => [['manage_events', 'view_events'], true],
            'manage only' => [['manage_events'], false],
            'view only' => [['view_events'], false],
            'another section' => [['manage_reports', 'view_events_report'], false],
        ];
    }

    public function test_guests_cannot_export(): void
    {
        auth()->logout();
        $this->getJson(self::URL)->assertRedirect(route('dashboard.loginForm'));
    }

    public function test_the_crm_page_still_opens_after_an_event_was_deleted(): void
    {
        $this->expo->delete();

        $this->get(route('dashboard.index'))->assertOk()->assertSee('Call buyer')->assertSee('CR11 Webinar')->assertDontSee('CR11 Expo');
    }

    private function export(array $query): array
    {
        $html = $this->get(self::URL . '?' . http_build_query($query))->assertOk()->assertJsonPath('success', true)->json('html');
        preg_match_all('/<tr>(.*?)<\/tr>/s', $html, $rows);

        return array_map(function ($row) {
            preg_match_all('/<td>(.*?)<\/td>/s', $row, $cells);
            return array_map(fn ($cell) => html_entity_decode(trim(strip_tags($cell))), $cells[1]);
        }, $rows[1]);
    }

    private function event(string $name, string $mode, string $city): Event
    {
        return Event::create([
            'name' => $name, 'event_mode' => $mode, 'event_type' => 'public', 'city' => $city,
            'status_id' => Status::where('slug', 'active')->value('id'), 'domain_id' => Lov::where('lov_type_id', 4)->value('id'),
            'start_date' => '2027-01-10', 'end_date' => '2027-01-11', 'start_time' => '10:00:00', 'end_time' => '12:00:00',
        ]);
    }

    private function item(Event $event, string $action, array $extra = []): ActionItem
    {
        return ActionItem::create($extra + ['event_id' => $event->id, 'action' => $action, 'status' => 'pending']);
    }
}
