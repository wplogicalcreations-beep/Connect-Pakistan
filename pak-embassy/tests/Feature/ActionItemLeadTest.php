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

/** CR-010: event action items can be marked, described, listed and filtered as business leads. */
class ActionItemLeadTest extends TestCase
{
    use DatabaseTransactions;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->event = Event::create([
            'name' => 'CR10 event', 'event_mode' => 'onsite', 'event_type' => 'public',
            'status_id' => Status::where('slug', 'active')->value('id'), 'domain_id' => Lov::where('lov_type_id', 4)->value('id'),
            'start_date' => '2027-01-10', 'end_date' => '2027-01-11', 'start_time' => '10:00:00', 'end_time' => '12:00:00',
        ]);
        $this->actingAs(User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))->firstOrFail());
    }

    public function test_both_forms_have_every_field(): void
    {
        $html = $this->get($this->url())->assertOk()->getContent();

        foreach (['addActionItemForm', 'editActionItemForm'] as $form) {
            $form = strstr(strstr($html, "id=\"$form\""), '</form>', true);
            foreach (['Action', 'Description', 'Assigned To', 'Due Date', 'Status', 'Comment', 'Is Lead', 'Lead Description'] as $label) {
                $this->assertStringContainsString(">$label</label>", $form);
            }
            $this->assertMatchesRegularExpression('/type="checkbox"[^>]*name="is_lead"/', $form);
        }
    }

    public function test_lead_is_created_with_its_description(): void
    {
        $this->send('post', $this->url(), ['action' => 'Call importer', 'is_lead' => '1', 'lead_description' => 'Wants rice'])
            ->assertOk()->assertJsonPath('actionItem.is_lead', true)->assertJsonPath('actionItem.lead_description', 'Wants rice');

        $this->assertDatabaseHas('action_items', ['action' => 'Call importer', 'is_lead' => 1, 'lead_description' => 'Wants rice']);
    }

    #[DataProvider('regularItems')]
    public function test_regular_item_never_stores_a_lead_description(array $lead): void
    {
        $this->send('post', $this->url(), ['action' => 'Send minutes'] + $lead)->assertOk();

        $this->assertDatabaseHas('action_items', ['action' => 'Send minutes', 'is_lead' => 0, 'lead_description' => null]);
    }

    public static function regularItems(): array
    {
        return ['unticked' => [['is_lead' => '0', 'lead_description' => 'typed, then unticked']], 'not sent' => [['lead_description' => 'x']]];
    }

    public function test_lead_can_be_marked_changed_cleared_and_unmarked(): void
    {
        $item = $this->item('Follow up', false);
        $steps = [
            [['is_lead' => '1', 'lead_description' => 'New'], [true, 'New']],
            [['is_lead' => '1', 'lead_description' => 'Changed'], [true, 'Changed']],
            [['status' => 'completed'], [true, 'Changed']], // lead fields not sent: left alone
            [['is_lead' => '1', 'lead_description' => ''], [true, null]],
            [['is_lead' => '1', 'lead_description' => 'Again'], [true, 'Again']],
            [['is_lead' => '0', 'lead_description' => 'Again'], [false, null]],
        ];

        foreach ($steps as [$input, $expected]) {
            $this->send('put', "events/action-items/{$item->id}", $input)->assertOk();
            $item->refresh();
            $this->assertSame($expected, [$item->is_lead, $item->lead_description]);
        }
        $this->assertSame(['Follow up', 'completed'], [$item->action, $item->status]);
    }

    public function test_optional_fields_can_be_emptied_and_unsent_ones_stay(): void
    {
        $person = User::create(['name' => 'Assigned Person', 'email' => uniqid() . '@example.test', 'is_active' => 1]);
        $person->assignRole('customer');
        $item = $this->item('Call', false);
        $item->update(['description' => 'd', 'comment' => 'c', 'due_date' => '2027-02-01', 'assigned_to' => $person->id]);

        $this->send('put', "events/action-items/{$item->id}", ['status' => 'completed'])->assertOk();
        $item->refresh();
        $this->assertSame(['Call', 'completed', 'd', 'c', '2027-02-01', $person->id], [$item->action, $item->status, $item->description, $item->comment, $item->due_date->toDateString(), $item->assigned_to]);

        // Deactivated later: still in the list, so the form keeps the person
        $person->update(['is_active' => 0]);
        $this->get($this->url())->assertOk()->assertSee("<option value=\"{$person->id}\">Assigned Person</option>", false);

        // One at a time, as the form sends them: every field, some of them empty
        $form = ['action' => 'Call', 'status' => 'completed', 'description' => 'd', 'comment' => 'c', 'due_date' => '2027-02-01', 'assigned_to' => $person->id, 'is_lead' => '0'];
        foreach (['description', 'comment', 'due_date', 'assigned_to'] as $field) {
            $form[$field] = '';
            $this->send('put', "events/action-items/{$item->id}", $form)->assertOk();
            $this->assertSame(array_filter([$form['description'], $form['comment'], $form['due_date'], $form['assigned_to']]),
                array_filter([$item->refresh()->description, $item->comment, $item->due_date?->toDateString(), $item->assigned_to]));
        }
        $this->assertSame('Call', $item->action);
    }

    public function test_staff_individuals_and_companies_can_be_assigned(): void
    {
        $people = [];
        foreach (['super_admin' => 1, 'customer' => 1, 'organization_admin' => 1, 'inactive staff' => 0] as $role => $active) {
            $people[$role] = User::create(['name' => "Pick $role", 'email' => uniqid() . '@example.test', 'is_active' => $active]);
            $people[$role]->assignRole($active ? $role : 'super_admin');
        }
        \App\Models\Organization::create(['user_id' => $people['organization_admin']->id, 'name' => 'Pick & Co', 'ceo_email' => 'x@example.test', 'step' => 6]);
        $html = $this->get($this->url())->assertOk()->getContent();

        $this->assertSame(2, preg_match_all('#<optgroup label="Embassy Staff">(.*?)</optgroup>\s*<optgroup label="Individuals and Companies">(.*?)</optgroup>#s', $html, $groups));
        foreach ([0, 1] as $form) { // add and edit
            $this->assertStringContainsString('>Pick super_admin<', $groups[1][$form]);
            $this->assertStringNotContainsString('>Pick super_admin<', $groups[2][$form]);
            $this->assertStringContainsString('>Pick customer<', $groups[2][$form]);
            $this->assertStringContainsString('>Pick &amp; Co (Pick organization_admin)<', $groups[2][$form]);
        }
        $this->assertStringNotContainsString('Pick inactive staff', $html);

        $this->send('post', $this->url(), ['action' => 'Staff follow-up', 'assigned_to' => $people['super_admin']->id])->assertOk();
        $this->assertDatabaseHas('action_items', ['action' => 'Staff follow-up', 'assigned_to' => $people['super_admin']->id]);
        $this->get($this->url())->assertSee('<td>Pick super_admin</td>', false);
    }

    public function test_listing_shows_and_filters_leads(): void
    {
        $this->item('Lead item', true, 'Big <b>buyer</b>');
        $this->item('Plain item', false);

        $this->get($this->url())->assertOk()->assertSeeInOrder(['<th>Is Lead</th>', '<th>Lead Description</th>'], false)
            ->assertSee('Lead item')->assertSee('Plain item')->assertSee('<td>Big &lt;b&gt;buyer&lt;/b&gt;</td>', false);
        $this->get($this->url() . '?is_lead=1')->assertSee('Lead item')->assertDontSee('Plain item')->assertSee('<option value="1" selected>', false);
        $this->get($this->url() . '?is_lead=0')->assertSee('Plain item')->assertDontSee('Lead item')->assertSee('<option value="0" selected>', false);
        $this->get($this->url() . '?is_lead=')->assertSee('Lead item')->assertSee('Plain item');
        $this->get($this->url() . '?is_lead[]=1')->assertOk();
    }

    public function test_rows_match_the_header(): void
    {
        $this->item('One', true, 'd');
        $table = strstr($this->get($this->url())->getContent(), '<table');
        $row = strstr(strstr($table, '<tr id="action-item-row-'), '</tr>', true);

        $this->assertSame(10, preg_match_all('/<th\b(?!ead)/', strstr($table, '</thead>', true)));
        $this->assertSame(10, preg_match_all('/<td\b/', $row));
    }

    public function test_only_staff_who_can_edit_events_can_change_leads(): void
    {
        $item = $this->item('Guarded', false);
        $role = Role::unguarded(fn () => Role::query()->create(['name' => 'cr10-viewer', 'guard_name' => 'web']));
        $role->givePermissionTo(['manage_events', 'view_events']);
        $viewer = User::create(['name' => 'Viewer', 'email' => 'cr10@example.test', 'phone' => '966500000010', 'is_active' => 1]);
        $this->actingAs($viewer->assignRole($role));

        $this->get($this->url())->assertOk()->assertSee('Guarded')->assertDontSee('+ Add New Action')->assertDontSee("openEditActionItemModal({$item->id})", false);
        $this->send('put', "events/action-items/{$item->id}", ['is_lead' => '1'])->assertForbidden();
        $this->send('post', $this->url(), ['action' => 'x', 'is_lead' => '1'])->assertForbidden();
        $this->assertFalse($item->fresh()->is_lead);

        $role->givePermissionTo('edit_events');
        $this->actingAs($viewer->fresh());
        $this->send('put', "events/action-items/{$item->id}", ['is_lead' => '1', 'lead_description' => 'ok'])->assertOk();
        $this->assertTrue($item->fresh()->is_lead);
    }

    private function url(): string
    {
        return "events/{$this->event->id}/action-items";
    }

    private function send(string $method, string $url, array $data)
    {
        return $this->{$method}($url, $data, ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
    }

    private function item(string $action, bool $lead, ?string $description = null): ActionItem
    {
        return ActionItem::create(['event_id' => $this->event->id, 'action' => $action, 'status' => 'pending', 'is_lead' => $lead, 'lead_description' => $description]);
    }
}
