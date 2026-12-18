<?php

namespace Tests\Feature;

use App\Mail\TicketNotification;
use App\Models\Attachment;
use App\Models\BusinessHour;
use App\Models\Department;
use App\Models\FormField;
use App\Models\Holiday;
use App\Models\SlaPlan;
use App\Models\Ticket;
use App\Models\Topic;
use App\Models\User;
use App\Services\BusinessHours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpdeskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function actingAsEmail(string $email): static
    {
        return $this->actingAs($this->user($email));
    }

    private function topic(string $name): Topic
    {
        return Topic::where('name', $name)->firstOrFail();
    }

    /* ---------------- sign in and access ---------------- */

    public function test_guests_are_sent_to_the_sign_in_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/tickets')->assertRedirect('/login');
        $this->get('/my/tickets')->assertRedirect('/login');
        $this->get('/kb')->assertRedirect('/login');
    }

    public function test_sign_in_sends_each_role_to_its_own_area(): void
    {
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'admin123'])->assertRedirect('/tickets');
        $this->post('/logout');
        $this->post('/login', ['email' => 'budi@example.com', 'password' => 'client123'])->assertRedirect('/my/tickets');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'password1', 'password_confirmation' => 'password1'])->assertStatus(404);
    }

    public function test_every_staff_page_renders_for_the_admin(): void
    {
        $urls = ['/tickets', '/tickets?queue=overdue', '/tickets?queue=mine', '/tickets?department=1', '/tickets?q=password', '/tickets/830199',
            '/clients', '/clients?q=budi', '/users', '/settings/departments', '/settings/topics', '/settings/topics?department=1', '/settings/sla',
            '/settings/hours', '/forms', '/forms/all', '/forms/dept-1', '/forms/topic-1', '/kb', '/account'];
        foreach ($urls as $url) {
            $this->actingAsEmail('admin@example.com')->get($url)->assertOk();
        }
        $this->actingAsEmail('admin@example.com')->get('/settings')->assertRedirect('/settings/departments');
    }

    public function test_every_client_page_renders_for_a_client(): void
    {
        foreach (['/my/tickets', '/my/tickets?status=open', '/my/tickets/create', '/my/tickets/830199', '/kb', '/account'] as $url) {
            $this->actingAsEmail('budi@example.com')->get($url)->assertOk();
        }
    }

    public function test_roles_cannot_open_each_others_pages(): void
    {
        $this->actingAsEmail('budi@example.com')->get('/tickets')->assertForbidden();
        $this->actingAsEmail('budi@example.com')->get('/clients')->assertForbidden();
        $this->actingAsEmail('dewi@example.com')->get('/users')->assertForbidden();
        $this->actingAsEmail('dewi@example.com')->get('/settings/departments')->assertForbidden();
        $this->actingAsEmail('dewi@example.com')->get('/forms')->assertForbidden();
        $this->actingAsEmail('admin@example.com')->get('/my/tickets')->assertForbidden();
    }

    public function test_a_client_cannot_open_someone_elses_ticket(): void
    {
        $sari = Ticket::where('subject', 'Invoice shows wrong amount')->firstOrFail();
        $this->actingAsEmail('budi@example.com')->get('/my/tickets/'.$sari->id)->assertNotFound();
    }

    public function test_an_agent_only_sees_tickets_of_their_departments(): void
    {
        $sales = Ticket::where('subject', 'Request for API access')->firstOrFail(); // Sales, assigned to Agus
        $this->actingAsEmail('dewi@example.com')->get('/tickets/'.$sales->id)->assertForbidden();
        $this->actingAsEmail('agus@example.com')->get('/tickets/'.$sales->id)->assertOk();
        $this->actingAsEmail('dewi@example.com')->get('/tickets')->assertOk()->assertDontSee('Request for API access');
    }

    /* ---------------- client tickets ---------------- */

    public function test_a_client_opens_a_ticket_with_custom_fields_and_a_file(): void
    {
        Mail::fake();
        $topic = $this->topic('Report a bug');
        $os = FormField::where('label', 'Operating system')->firstOrFail();
        $shot = FormField::where('label', 'Screenshot')->firstOrFail();
        $phone = FormField::where('label', 'Phone number')->firstOrFail();

        $response = $this->actingAsEmail('sari@example.com')->post('/my/tickets', [
            'topic_id' => $topic->id,
            'subject' => 'App crashes',
            'message' => 'It closes by itself.',
            'fields' => [$os->id => 'Windows', $phone->id => '0812'],
            'files' => [$shot->id => UploadedFile::fake()->create('shot.pdf', 20, 'application/pdf')],
        ]);

        $ticket = Ticket::where('subject', 'App crashes')->firstOrFail();
        $response->assertRedirect('/my/tickets/'.$ticket->id);
        $this->assertSame($this->user('sari@example.com')->id, $ticket->client_id);
        $this->assertSame('Support', $ticket->department->name);
        $this->assertSame($this->user('dewi@example.com')->id, $ticket->assignee_id, 'only Dewi works in Support');
        $this->assertNotNull($ticket->due_at);
        $values = $ticket->values->pluck('value', 'label')->all();
        ksort($values);
        $this->assertSame(['Operating system' => 'Windows', 'Phone number' => '0812'], $values);
        $this->assertSame(1, $ticket->attachments()->count());
        Storage::disk('local')->assertExists($ticket->attachments()->first()->path);

        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('sari@example.com'));
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('dewi@example.com'));
        $this->actingAsEmail('sari@example.com')->get('/my/tickets/'.$ticket->id)->assertOk()->assertSee('App crashes')->assertSee('Windows');
    }

    public function test_required_custom_fields_are_enforced_only_for_their_topic(): void
    {
        $bug = $this->topic('Report a bug');
        $os = FormField::where('label', 'Operating system')->firstOrFail();

        $this->actingAsEmail('sari@example.com')->post('/my/tickets', ['topic_id' => $bug->id, 'subject' => 's', 'message' => 'm'])
            ->assertSessionHasErrors('fields.'.$os->id);

        // A billing ticket does not need the operating system.
        $this->actingAsEmail('sari@example.com')->post('/my/tickets', ['topic_id' => $this->topic('Billing question')->id, 'subject' => 'b', 'message' => 'm'])
            ->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('tickets', ['subject' => 'b']);
    }

    public function test_a_list_field_rejects_values_that_are_not_in_the_list(): void
    {
        $os = FormField::where('label', 'Operating system')->firstOrFail();
        $this->actingAsEmail('sari@example.com')->post('/my/tickets', [
            'topic_id' => $this->topic('Report a bug')->id, 'subject' => 's', 'message' => 'm', 'fields' => [$os->id => 'Amiga'],
        ])->assertSessionHasErrors('fields.'.$os->id);
    }

    public function test_new_tickets_go_to_the_agent_with_the_fewest_open_tickets(): void
    {
        config(['helpdesk.prefer_same_office' => false]); // this test is about the workload rule alone
        // Billing agents: Dewi has 1 open ticket, Agus has 2 (one open, one answered).
        $this->actingAsEmail('rizky@example.com')->post('/my/tickets', ['topic_id' => $this->topic('Billing question')->id, 'subject' => 'First', 'message' => 'm']);
        $this->assertSame('dewi@example.com', Ticket::where('subject', 'First')->firstOrFail()->assignee->email);

        // Now Dewi has 2 and Agus has 2: the tie goes to the lower user id (Dewi).
        $this->actingAsEmail('rizky@example.com')->post('/my/tickets', ['topic_id' => $this->topic('Billing question')->id, 'subject' => 'Second', 'message' => 'm']);
        $this->assertSame('dewi@example.com', Ticket::where('subject', 'Second')->firstOrFail()->assignee->email);

        // Dewi has 3, Agus has 2: Agus is next.
        $this->actingAsEmail('rizky@example.com')->post('/my/tickets', ['topic_id' => $this->topic('Billing question')->id, 'subject' => 'Third', 'message' => 'm']);
        $this->assertSame('agus@example.com', Ticket::where('subject', 'Third')->firstOrFail()->assignee->email);
    }

    public function test_a_topic_with_no_agents_leaves_the_ticket_unassigned_and_emails_the_admins(): void
    {
        Mail::fake();
        $dept = Department::create(['name' => 'Legal']);
        $topic = Topic::create(['name' => 'Contract', 'department_id' => $dept->id]);

        $this->actingAsEmail('budi@example.com')->post('/my/tickets', ['topic_id' => $topic->id, 'subject' => 'NDA', 'message' => 'm']);

        $this->assertNull(Ticket::where('subject', 'NDA')->firstOrFail()->assignee_id);
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('admin@example.com'));
    }

    public function test_a_client_reply_reopens_the_ticket_restarts_the_clock_and_emails_the_agent(): void
    {
        Mail::fake();
        $ticket = Ticket::where('subject', 'Request for API access')->firstOrFail(); // answered
        $oldDue = $ticket->due_at;

        $this->actingAsEmail('rizky@example.com')->post('/my/tickets/'.$ticket->id.'/reply', ['body' => 'Thanks, one more question.'])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertTrue($ticket->due_at->gt($oldDue) || $ticket->due_at->isFuture());
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('agus@example.com'));
        $this->assertSame(3, $ticket->entries()->count());
    }

    public function test_clients_never_see_internal_notes(): void
    {
        $this->actingAsEmail('budi@example.com')->get('/my/tickets/830199')
            ->assertOk()
            ->assertSee('Thanks Budi')
            ->assertDontSee('Token lifetime looks like');
    }

    /* ---------------- staff work ---------------- */

    public function test_staff_reply_emails_the_client_and_marks_the_ticket_answered(): void
    {
        Mail::fake();
        $ticket = Ticket::findOrFail(830199);
        $this->assertSame('open', $ticket->status);

        $this->actingAsEmail('dewi@example.com')->post('/tickets/830199/entries', [
            'type' => 'reply', 'body' => 'Fixed, please try again.',
            'attachment' => UploadedFile::fake()->create('guide.pdf', 10, 'application/pdf'),
        ])->assertRedirect('/tickets/830199');

        $this->assertSame('answered', $ticket->fresh()->status);
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('budi@example.com'));
        $this->assertSame(1, Attachment::count());
    }

    public function test_an_internal_note_does_not_email_the_client_or_change_the_status(): void
    {
        Mail::fake();
        $this->actingAsEmail('dewi@example.com')->post('/tickets/830199/entries', ['type' => 'note', 'body' => 'Secret'])->assertRedirect();

        Mail::assertNothingSent();
        $this->assertSame('open', Ticket::findOrFail(830199)->status);
    }

    public function test_assigning_to_someone_else_emails_them_but_only_to_people_in_the_department(): void
    {
        Mail::fake();
        $agus = $this->user('agus@example.com');
        // 830199 is a Support ticket; Agus works in Billing and Sales, not Support.
        $this->actingAsEmail('admin@example.com')->patch('/tickets/830199', ['assignee_id' => $agus->id])->assertSessionHasErrors('assignee_id');

        $billing = Ticket::where('subject', 'Invoice shows wrong amount')->firstOrFail(); // Billing, assigned to Agus
        $this->actingAsEmail('admin@example.com')->patch('/tickets/'.$billing->id, ['assignee_id' => $this->user('dewi@example.com')->id])->assertRedirect();
        $this->assertSame('dewi@example.com', $billing->fresh()->assignee->email);
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('dewi@example.com'));
    }

    public function test_closing_and_reopening_a_ticket(): void
    {
        $this->actingAsEmail('dewi@example.com')->patch('/tickets/830199', ['status' => 'closed'])->assertRedirect();
        $this->assertSame('closed', Ticket::findOrFail(830199)->status);

        $this->actingAsEmail('dewi@example.com')->patch('/tickets/830199', ['status' => 'open'])->assertRedirect();
        $ticket = Ticket::findOrFail(830199);
        $this->assertSame('open', $ticket->status);
        $this->assertTrue($ticket->due_at->isFuture(), 'reopening restarts the SLA clock');
    }

    public function test_the_department_filter_and_queue_counts(): void
    {
        $page = $this->actingAsEmail('admin@example.com')->get('/tickets?queue=open&department='.Department::where('name', 'Billing')->value('id'));
        $page->assertOk()->assertSee('Invoice shows wrong amount')->assertDontSee('Cannot reset my password');
    }

    public function test_overdue_tickets_are_flagged_and_the_command_emails_once(): void
    {
        Mail::fake();
        $this->assertTrue(Ticket::findOrFail(830199)->isOverdue());
        $this->actingAsEmail('admin@example.com')->get('/tickets?queue=overdue')->assertSee('Cannot reset my password');

        $this->artisan('helpdesk:notify-overdue')->assertSuccessful();
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('dewi@example.com'));
        Mail::assertSent(TicketNotification::class, 1);

        $this->artisan('helpdesk:notify-overdue')->assertSuccessful();
        Mail::assertSent(TicketNotification::class, 1); // not sent again
    }

    public function test_attachments_are_only_downloadable_by_permitted_people(): void
    {
        $ticket = Ticket::findOrFail(830199);
        Storage::disk('local')->put('tickets/830199/a.txt', 'hello');
        $att = $ticket->attachments()->create(['original_name' => 'a.txt', 'path' => 'tickets/830199/a.txt', 'mime' => 'text/plain', 'size' => 5]);

        $this->actingAsEmail('budi@example.com')->get('/attachments/'.$att->id)->assertOk();
        $this->actingAsEmail('dewi@example.com')->get('/attachments/'.$att->id)->assertOk();
        $this->actingAsEmail('sari@example.com')->get('/attachments/'.$att->id)->assertNotFound();
        $this->actingAsEmail('agus@example.com')->get('/attachments/'.$att->id)->assertForbidden();
    }

    /* ---------------- admin: users, clients, settings ---------------- */

    public function test_staff_create_clients_who_get_a_client_id_and_can_sign_in(): void
    {
        $this->actingAsEmail('dewi@example.com')->post('/clients', ['name' => 'New Client', 'email' => 'new@example.com', 'password' => 'secret123'])->assertRedirect();
        $client = $this->user('new@example.com');
        $this->assertSame('client', $client->role);
        $this->assertMatchesRegularExpression('/^CL-\d{5}$/', $client->client_number);

        $this->post('/logout');
        $this->post('/login', ['email' => 'new@example.com', 'password' => 'secret123'])->assertRedirect('/my/tickets');
    }

    public function test_staff_can_reset_a_client_password(): void
    {
        $budi = $this->user('budi@example.com');
        $this->actingAsEmail('dewi@example.com')->put('/clients/'.$budi->id.'/password', ['password' => 'brandnew99'])->assertRedirect();
        $this->post('/logout');
        $this->post('/login', ['email' => 'budi@example.com', 'password' => 'brandnew99'])->assertRedirect('/my/tickets');
    }

    public function test_the_admin_manages_staff_and_agent_departments(): void
    {
        $support = Department::where('name', 'Support')->firstOrFail();
        $this->actingAsEmail('admin@example.com')->post('/users', [
            'name' => 'Nina', 'email' => 'nina@example.com', 'role' => 'agent', 'password' => 'longpass1', 'departments' => [$support->id],
        ])->assertRedirect();
        $nina = $this->user('nina@example.com');
        $this->assertTrue($nina->departments->contains($support));

        $this->actingAsEmail('admin@example.com')->put('/users/'.$nina->id.'/departments', ['departments' => []])->assertRedirect();
        $this->assertCount(0, $nina->fresh()->departments);

        $this->actingAsEmail('admin@example.com')->delete('/users/'.$nina->id)->assertRedirect();
        $this->assertNull(User::where('email', 'nina@example.com')->first());
    }

    public function test_the_admin_manages_departments_topics_and_sla_plans(): void
    {
        $admin = $this->actingAsEmail('admin@example.com');
        $admin->post('/settings/departments', ['name' => 'IT'])->assertRedirect();
        $it = Department::where('name', 'IT')->firstOrFail();

        $admin->post('/settings/topics', ['name' => 'Printer', 'department_id' => $it->id])->assertRedirect();
        $topic = $this->topic('Printer');
        $this->assertSame($it->id, $topic->department_id);

        $admin->post('/settings/sla', ['name' => 'Rush', 'grace_hours' => 2, 'use_business_hours' => 1])->assertRedirect();
        $plan = SlaPlan::where('name', 'Rush')->firstOrFail();
        $this->assertTrue($plan->use_business_hours);

        $admin->put('/settings/topics/'.$topic->id, ['name' => 'Printers', 'department_id' => Department::where('name', 'Support')->value('id'), 'sla_plan_id' => $plan->id])->assertRedirect();
        $this->assertSame('Printers', $topic->fresh()->name);

        $admin->put('/settings/sla/'.$plan->id.'/hours')->assertRedirect();
        $this->assertFalse($plan->fresh()->use_business_hours);
        $admin->put('/settings/sla/'.$plan->id.'/default')->assertRedirect();
        $this->assertTrue($plan->fresh()->is_default);

        $admin->delete('/settings/topics/'.$topic->id)->assertRedirect();
        $admin->delete('/settings/departments/'.$it->id)->assertRedirect();
        $this->assertNull(Department::where('name', 'IT')->first());
    }

    public function test_a_department_with_tickets_cannot_be_deleted(): void
    {
        $support = Department::where('name', 'Support')->firstOrFail();
        $this->actingAsEmail('admin@example.com')->delete('/settings/departments/'.$support->id)->assertSessionHasErrors('delete');
        $this->assertNotNull($support->fresh());
    }

    public function test_the_admin_edits_forms_at_all_three_levels(): void
    {
        $admin = $this->actingAsEmail('admin@example.com');
        $support = Department::where('name', 'Support')->firstOrFail();
        $bug = $this->topic('Report a bug');

        $admin->post('/forms', ['label' => 'Floor', 'type' => 'list', 'options' => "1\n2", 'department_id' => $support->id])->assertRedirect();
        $admin->post('/forms', ['label' => 'Build', 'type' => 'text', 'topic_id' => $bug->id, 'required' => 1])->assertRedirect();
        $admin->post('/forms', ['label' => 'Bad', 'type' => 'list', 'options' => "  \n", 'topic_id' => $bug->id])->assertSessionHasErrors('options');

        $labels = FormField::forTopic($bug)->pluck('label')->all();
        $this->assertContains('Phone number', $labels, 'fields for all topics');
        $this->assertContains('Floor', $labels, 'fields of the topic\'s department');
        $this->assertContains('Build', $labels, 'fields of the topic itself');
        $this->assertNotContains('Floor', FormField::forTopic($this->topic('Sales inquiry'))->pluck('label')->all(), 'department fields stay in their department');

        // The client's form shows all three layers, tagged so the page can show/hide them.
        $this->actingAsEmail('budi@example.com')->get('/my/tickets/create')->assertOk()
            ->assertSee('data-scope="dept:'.$support->id.'"', false)
            ->assertSee('data-scope="topic:'.$bug->id.'"', false)
            ->assertSee('data-scope="all"', false);

        $field = FormField::where('label', 'Build')->firstOrFail();
        $admin = $this->actingAsEmail('admin@example.com');
        $admin->put('/forms/'.$field->id, ['label' => 'Build number', 'sort_order' => 3])->assertRedirect();
        $this->assertSame('Build number', $field->fresh()->label);
        $this->assertFalse($field->fresh()->required);
        $admin->delete('/forms/'.$field->id)->assertRedirect();
        $this->assertNull(FormField::find($field->id));
    }

    public function test_business_hours_skip_nights_weekends_and_holidays(): void
    {
        $calc = new BusinessHours();
        $fri = Carbon::create(2026, 12, 18, 16, 0); // Friday 16:00, open Mon-Fri 09:00-17:00

        $this->assertSame('2026-12-21 16:00', $calc->addHours($fri, 8)->format('Y-m-d H:i'), '1h Friday + 7h Monday');
        $this->assertSame('2026-12-18 16:30', $calc->addHours(Carbon::create(2026, 12, 18, 16, 30), 0)->format('Y-m-d H:i'));
        $this->assertSame('2026-12-18 17:00', $calc->addHours($fri, 1)->format('Y-m-d H:i'));

        Holiday::create(['date' => '2026-12-21', 'name' => 'Closed']);
        $this->assertSame('2026-12-22 16:00', (new BusinessHours())->addHours($fri, 8)->format('Y-m-d H:i'), 'Monday is a holiday');

        // Saturday 10:00 start waits for Monday 09:00.
        $this->assertSame('2026-12-22 10:00', (new BusinessHours())->addHours(Carbon::create(2026, 12, 19, 10, 0), 1)->format('Y-m-d H:i'));
    }

    public function test_a_business_hours_plan_sets_the_ticket_due_time(): void
    {
        $plan = SlaPlan::create(['name' => 'BH', 'grace_hours' => 8, 'use_business_hours' => true]);
        $this->assertTrue($plan->dueFrom(Carbon::create(2026, 12, 18, 16, 0))->equalTo(Carbon::create(2026, 12, 21, 16, 0)));

        $plan->update(['use_business_hours' => false]);
        $this->assertTrue($plan->dueFrom(Carbon::create(2026, 12, 18, 16, 0))->equalTo(Carbon::create(2026, 12, 19, 0, 0)));
    }

    public function test_the_admin_saves_business_hours_and_holidays(): void
    {
        $admin = $this->actingAsEmail('admin@example.com');
        $days = [];
        foreach (range(0, 6) as $d) {
            $days[$d] = $d === 6 ? ['is_open' => 1, 'opens_at' => '10:00', 'closes_at' => '14:00'] : ($d === 0 ? [] : ['is_open' => 1, 'opens_at' => '08:00', 'closes_at' => '16:00']);
        }
        $admin->put('/settings/hours', ['days' => $days])->assertRedirect();
        $this->assertStringStartsWith('14:00', BusinessHour::where('day_of_week', 6)->value('closes_at'));
        $this->assertFalse((bool) BusinessHour::where('day_of_week', 0)->value('is_open'));

        $bad = $days; $bad[1] = ['is_open' => 1, 'opens_at' => '17:00', 'closes_at' => '09:00'];
        $admin->put('/settings/hours', ['days' => $bad])->assertSessionHasErrors('hours');

        $admin->post('/settings/holidays', ['date' => '2026-12-25', 'name' => 'Christmas'])->assertRedirect();
        $holiday = Holiday::firstOrFail();
        $admin->delete('/settings/holidays/'.$holiday->id)->assertRedirect();
        $this->assertSame(0, Holiday::count());
    }

    public function test_the_theme_and_branding_come_from_config(): void
    {
        config(['helpdesk.theme.preset' => 'red', 'helpdesk.theme.primary' => null, 'helpdesk.brand.logo' => 'logo.png']);
        $this->actingAsEmail('admin@example.com')->get('/tickets')->assertSee('--hd-primary:#C0392B', false)->assertSee('logo.png', false);

        config(['helpdesk.theme.primary' => 'javascript:alert(1)']);
        $this->actingAsEmail('admin@example.com')->get('/tickets')->assertDontSee('alert(1)', false)->assertSee('--hd-primary:#C0392B', false);
    }

    public function test_changing_a_password(): void
    {
        $this->actingAsEmail('budi@example.com')->put('/account', ['current_password' => 'client123', 'password' => 'newpass999', 'password_confirmation' => 'newpass999'])->assertRedirect();
        $this->post('/logout');
        $this->post('/login', ['email' => 'budi@example.com', 'password' => 'newpass999'])->assertRedirect('/my/tickets');

        $this->actingAsEmail('budi@example.com')->put('/account', ['current_password' => 'wrong', 'password' => 'xxxxxxxx1', 'password_confirmation' => 'xxxxxxxx1'])->assertSessionHasErrors('current_password');
    }
}
