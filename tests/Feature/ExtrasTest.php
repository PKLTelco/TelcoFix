<?php

namespace Tests\Feature;

use App\Http\Controllers\TicketController;
use App\Mail\TicketNotification;
use App\Models\CannedResponse;
use App\Models\Department;
use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\ExtrasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    /* ---------------- knowledgebase ---------------- */

    public function test_the_seeder_adds_starter_articles_and_canned_replies_once(): void
    {
        $this->assertGreaterThan(0, KbArticle::count());
        $this->assertGreaterThan(0, CannedResponse::count());
        $before = [KbArticle::count(), CannedResponse::count(), KbCategory::count()];

        $this->seed(ExtrasSeeder::class);

        $this->assertSame($before, [KbArticle::count(), CannedResponse::count(), KbCategory::count()]);
    }

    public function test_staff_create_edit_and_delete_articles(): void
    {
        $category = KbCategory::firstOrFail();

        $response = $this->as('dewi@example.com')->post('/kb/articles', ['title' => 'Printer setup', 'kb_category_id' => $category->id, 'body' => "## Steps\n\n1. Plug it in.", 'is_published' => 1]);
        $article = KbArticle::where('title', 'Printer setup')->firstOrFail();
        $response->assertRedirect('/kb/'.$article->id);
        $this->assertSame($this->as('dewi@example.com')->app->make('auth')->user()->id, $article->author_id);
        $this->assertTrue($article->is_published);

        $this->as('agus@example.com')->get('/kb/'.$article->id.'/edit')->assertOk()->assertSee('Printer setup');
        $this->as('agus@example.com')->put('/kb/'.$article->id, ['title' => 'Printer setup v2', 'kb_category_id' => '', 'body' => 'New text'])->assertRedirect('/kb/'.$article->id);
        $article->refresh();
        $this->assertSame('Printer setup v2', $article->title);
        $this->assertNull($article->kb_category_id);
        $this->assertFalse($article->is_published, 'an unticked box saves the article as a draft');

        $this->as('admin@example.com')->delete('/kb/'.$article->id)->assertRedirect('/kb');
        $this->assertNull(KbArticle::find($article->id));
    }

    public function test_an_article_needs_a_title_and_text(): void
    {
        $this->as('dewi@example.com')->post('/kb/articles', ['title' => '', 'body' => ''])->assertSessionHasErrors(['title', 'body']);
    }

    public function test_clients_can_read_but_never_change_the_knowledgebase(): void
    {
        $article = KbArticle::published()->firstOrFail();
        $draft = KbArticle::where('is_published', false)->firstOrFail();

        $this->as('budi@example.com')->get('/kb')->assertOk()->assertSee($article->title)->assertDontSee($draft->title);
        $this->as('budi@example.com')->get('/kb/'.$article->id)->assertOk()->assertSee($article->title);
        $this->as('budi@example.com')->get('/kb/'.$draft->id)->assertNotFound();

        $this->as('budi@example.com')->get('/kb/articles/create')->assertForbidden();
        $this->as('budi@example.com')->post('/kb/articles', ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->as('budi@example.com')->get('/kb/'.$article->id.'/edit')->assertForbidden();
        $this->as('budi@example.com')->put('/kb/'.$article->id, ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->as('budi@example.com')->delete('/kb/'.$article->id)->assertForbidden();
        $this->as('budi@example.com')->get('/kb/categories')->assertForbidden();
        $this->assertNotNull($article->fresh());

        // The buttons for staff are not shown to clients.
        $this->as('budi@example.com')->get('/kb')->assertDontSee('New article');
        $this->as('dewi@example.com')->get('/kb')->assertSee('New article')->assertSee($draft->title);
        $this->as('dewi@example.com')->get('/kb/'.$draft->id)->assertOk();
    }

    public function test_guests_cannot_read_the_knowledgebase(): void
    {
        $this->get('/kb/'.KbArticle::published()->firstOrFail()->id)->assertOk();
        $this->get('/kb/'.KbArticle::where('is_published', false)->firstOrFail()->id)->assertNotFound();
    }

    public function test_article_text_is_markdown_and_is_made_safe(): void
    {
        $article = KbArticle::create(['title' => 'Safe', 'is_published' => true, 'body' => "**bold** text\n\n<script>alert('x')</script>\n\n[bad](javascript:alert(1)) [good](https://example.com)"]);

        $html = $this->as('budi@example.com')->get('/kb/'.$article->id)->assertOk()->getContent();

        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringNotContainsString("<script>alert('x')", $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
    }

    public function test_searching_the_knowledgebase(): void
    {
        $this->as('budi@example.com')->get('/kb?q=password')->assertOk()->assertSee('Resetting your password')->assertDontSee('Getting API access');
        $this->as('budi@example.com')->get('/kb?q=zzzzqqq')->assertOk()->assertSee('Nothing found');
    }

    public function test_viewing_an_article_counts_the_view_without_changing_its_date(): void
    {
        $article = KbArticle::published()->firstOrFail();
        DB::table('kb_articles')->where('id', $article->id)->update(['updated_at' => '2026-01-01 10:00:00']);

        $this->as('budi@example.com')->get('/kb/'.$article->id);
        $this->as('budi@example.com')->get('/kb/'.$article->id);

        $article->refresh();
        $this->assertSame(1, $article->views, 'the same person is counted once');
        $this->assertSame('2026-01-01 10:00:00', $article->updated_at->format('Y-m-d H:i:s'));
    }

    public function test_staff_manage_categories_and_deleting_one_keeps_its_articles(): void
    {
        $this->as('dewi@example.com')->get('/kb/categories')->assertOk();
        $this->as('dewi@example.com')->post('/kb/categories', ['name' => 'Hardware', 'description' => 'Devices', 'sort_order' => 3])->assertRedirect();
        $category = KbCategory::where('name', 'Hardware')->firstOrFail();

        $this->as('dewi@example.com')->post('/kb/categories', ['name' => 'Hardware'])->assertSessionHasErrors('name');
        $this->as('dewi@example.com')->put('/kb/categories/'.$category->id, ['name' => 'Equipment', 'description' => '', 'sort_order' => 1])->assertRedirect();
        $this->assertSame('Equipment', $category->fresh()->name);

        $article = KbArticle::create(['title' => 'Laptop', 'body' => 'x', 'kb_category_id' => $category->id, 'is_published' => true]);
        $this->as('dewi@example.com')->delete('/kb/categories/'.$category->id)->assertRedirect();
        $this->assertNull(KbCategory::find($category->id));
        $this->assertNull($article->fresh()->kb_category_id);
        $this->as('budi@example.com')->get('/kb')->assertSee('Laptop');
    }

    /* ---------------- canned replies ---------------- */

    public function test_staff_manage_canned_replies_and_clients_cannot(): void
    {
        $this->as('dewi@example.com')->get('/canned')->assertOk();
        $this->as('dewi@example.com')->post('/canned', ['title' => 'Bye', 'body' => 'Goodbye {client_name}'])->assertRedirect();
        $reply = CannedResponse::where('title', 'Bye')->firstOrFail();
        $this->as('agus@example.com')->put('/canned/'.$reply->id, ['title' => 'Bye bye', 'body' => 'See you'])->assertRedirect();
        $this->assertSame('Bye bye', $reply->fresh()->title);
        $this->as('dewi@example.com')->post('/canned', ['title' => '', 'body' => ''])->assertSessionHasErrors(['title', 'body']);
        $this->as('dewi@example.com')->delete('/canned/'.$reply->id)->assertRedirect();
        $this->assertNull(CannedResponse::find($reply->id));

        $this->as('budi@example.com')->get('/canned')->assertForbidden();
        $this->as('budi@example.com')->post('/canned', ['title' => 'x', 'body' => 'y'])->assertForbidden();
    }

    public function test_a_canned_reply_is_filled_in_for_the_ticket(): void
    {
        CannedResponse::create(['title' => 'Test', 'body' => 'Hi {client_name} ({client_id}), ticket #{ticket_id} "{subject}" in {department}. {agent_name}']);

        $page = $this->as('dewi@example.com')->get('/tickets/830199')->assertOk()->getContent();

        $this->assertStringContainsString('Hi Budi Santoso (CL-', $page);
        $this->assertStringContainsString('ticket #830199 &quot;Cannot reset my password&quot; in Support. Dewi Lestari', $page);
        $this->assertStringNotContainsString('{client_name}', $page);
    }

    /* ---------------- priority, history, transfer ---------------- */

    public function test_new_tickets_start_with_a_history_and_normal_priority(): void
    {
        $this->as('sari@example.com')->post('/my/tickets', ['topic_id' => \App\Models\Topic::where('name', 'Billing question')->value('id'), 'subject' => 'Refund', 'message' => 'Please']);
        $ticket = Ticket::where('subject', 'Refund')->firstOrFail();

        $this->assertSame('normal', $ticket->priority);
        $this->assertSame(['created', 'assigned'], $ticket->events->pluck('type')->all());
        $this->assertStringContainsString('Assigned automatically to', $ticket->events[1]->detail);
        $this->as('dewi@example.com')->get('/tickets/'.$ticket->id)->assertSee('Ticket created')->assertSee('Assigned automatically to');
    }

    public function test_staff_change_priority_and_it_is_recorded_and_filterable(): void
    {
        $this->as('dewi@example.com')->patch('/tickets/830199', ['priority' => 'urgent'])->assertRedirect();
        $ticket = Ticket::findOrFail(830199);
        $this->assertSame('urgent', $ticket->priority);
        $this->assertSame('Priority changed to Urgent', $ticket->events()->reorder('id', 'desc')->first()->detail);

        $this->as('dewi@example.com')->patch('/tickets/830199', ['priority' => 'bogus'])->assertSessionHasErrors('priority');

        $this->as('dewi@example.com')->get('/tickets?priority=urgent')->assertSee('Cannot reset my password');
        $this->as('dewi@example.com')->get('/tickets?priority=low')->assertDontSee('Cannot reset my password');
    }

    public function test_the_first_reply_sets_the_first_response_time_only_once(): void
    {
        $ticket = Ticket::findOrFail(830199);
        $this->assertNotNull($ticket->first_response_at, 'the seeded ticket already has a reply');

        $new = Ticket::where('subject', 'Invoice shows wrong amount')->firstOrFail();
        $this->assertNull($new->first_response_at);

        $this->as('agus@example.com')->post('/tickets/'.$new->id.'/entries', ['type' => 'note', 'body' => 'internal'])->assertRedirect();
        $this->assertNull($new->fresh()->first_response_at, 'an internal note is not a response');

        $this->as('agus@example.com')->post('/tickets/'.$new->id.'/entries', ['type' => 'reply', 'body' => 'Hello'])->assertRedirect();
        $first = $new->fresh()->first_response_at;
        $this->assertNotNull($first);

        $this->travel(2)->hours();
        $this->as('agus@example.com')->post('/tickets/'.$new->id.'/entries', ['type' => 'reply', 'body' => 'Again'])->assertRedirect();
        $this->assertTrue($new->fresh()->first_response_at->equalTo($first));
    }

    public function test_closing_and_reopening_keep_the_closed_time_and_history_right(): void
    {
        $this->as('dewi@example.com')->patch('/tickets/830199', ['status' => 'closed'])->assertRedirect();
        $ticket = Ticket::findOrFail(830199);
        $this->assertNotNull($ticket->closed_at);

        $this->as('dewi@example.com')->patch('/tickets/830199', ['status' => 'open'])->assertRedirect();
        $ticket->refresh();
        $this->assertNull($ticket->closed_at);
        $this->assertSame(['Ticket closed', 'Ticket reopened'], $ticket->events()->whereIn('detail', ['Ticket closed', 'Ticket reopened'])->pluck('detail')->all());
    }

    public function test_a_client_reply_to_a_closed_ticket_reopens_it_and_records_it(): void
    {
        $this->as('dewi@example.com')->patch('/tickets/830199', ['status' => 'closed']);
        $this->as('budi@example.com')->post('/my/tickets/830199/reply', ['body' => 'Still broken'])->assertRedirect();

        $ticket = Ticket::findOrFail(830199);
        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->closed_at);
        $this->assertSame('Ticket reopened by the client', $ticket->events()->reorder('id', 'desc')->first()->detail);
    }

    public function test_transfer_moves_the_ticket_and_gives_it_to_an_agent_of_the_new_department(): void
    {
        Mail::fake();
        $sales = Department::where('name', 'Sales')->firstOrFail();

        $this->as('admin@example.com')->patch('/tickets/830199', ['department_id' => $sales->id])->assertRedirect('/tickets/830199');

        $ticket = Ticket::findOrFail(830199);
        $this->assertSame($sales->id, $ticket->department_id);
        $this->assertSame('agus@example.com', $ticket->assignee->email, 'Agus is the only Sales agent');
        $this->assertSame(['Transferred from Support to Sales'], $ticket->events()->where('type', 'transferred')->pluck('detail')->all());
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('agus@example.com'));
    }

    public function test_an_agent_who_transfers_a_ticket_away_is_sent_back_to_the_queue(): void
    {
        $sales = Department::where('name', 'Sales')->firstOrFail();

        // Dewi works in Support and Billing, so she can no longer see the ticket once it is in Sales.
        $this->as('dewi@example.com')->patch('/tickets/830199', ['department_id' => $sales->id])->assertRedirect('/tickets');
        $this->as('dewi@example.com')->get('/tickets/830199')->assertForbidden();
    }

    public function test_transfer_to_a_department_without_agents_leaves_the_ticket_unassigned(): void
    {
        $empty = Department::create(['name' => 'Legal']);

        $this->as('admin@example.com')->patch('/tickets/830199', ['department_id' => $empty->id])->assertRedirect();
        $this->assertNull(Ticket::findOrFail(830199)->assignee_id);
    }

    /* ---------------- dashboard ---------------- */

    public function test_the_dashboard_shows_numbers_and_only_admins_see_agent_workload(): void
    {
        $this->as('admin@example.com')->get('/dashboard')->assertOk()
            ->assertSee('Agent workload')->assertSee('Average first response')->assertSee('6h')
            ->assertSee('Tickets opened per day');
        $this->as('dewi@example.com')->get('/dashboard')->assertOk()->assertDontSee('Agent workload');
        $this->as('budi@example.com')->get('/dashboard')->assertForbidden();
    }

    /* ---------------- client rating ---------------- */

    public function test_a_client_rates_a_closed_ticket_and_staff_and_the_dashboard_see_it(): void
    {
        $this->as('budi@example.com')->post('/my/tickets/830199/rate', ['rating' => 4])->assertStatus(422); // still open

        $this->as('dewi@example.com')->patch('/tickets/830199', ['status' => 'closed']);
        $this->as('budi@example.com')->get('/my/tickets/830199')->assertSee('How did we do?');
        $this->as('budi@example.com')->post('/my/tickets/830199/rate', ['rating' => 4, 'rating_comment' => 'Quick help'])->assertRedirect('/my/tickets/830199');

        $ticket = Ticket::findOrFail(830199);
        $this->assertSame(4, $ticket->rating);
        $this->assertNotNull($ticket->rated_at);

        $this->as('dewi@example.com')->get('/tickets/830199')->assertSee('Client feedback')->assertSee('Quick help')->assertSee('4/5');
        $this->as('admin@example.com')->get('/dashboard')->assertSee('4 / 5');
    }

    public function test_ratings_are_validated_and_private(): void
    {
        $this->as('dewi@example.com')->patch('/tickets/830199', ['status' => 'closed']);
        $this->as('budi@example.com')->post('/my/tickets/830199/rate', ['rating' => 6])->assertSessionHasErrors('rating');
        $this->as('budi@example.com')->post('/my/tickets/830199/rate', [])->assertSessionHasErrors('rating');
        $this->as('sari@example.com')->post('/my/tickets/830199/rate', ['rating' => 5])->assertNotFound();
        $this->as('dewi@example.com')->post('/my/tickets/830199/rate', ['rating' => 5])->assertForbidden();
    }

    /* ---------------- auto-close ---------------- */

    public function test_answered_tickets_with_no_client_reply_are_closed_automatically(): void
    {
        Mail::fake();
        config(['helpdesk.auto_close_days' => 7]);
        $old = Ticket::where('subject', 'Request for API access')->firstOrFail(); // answered
        DB::table('tickets')->where('id', $old->id)->update(['updated_at' => now()->subDays(8)]);

        $this->artisan('helpdesk:auto-close')->assertSuccessful();

        $old->refresh();
        $this->assertSame('closed', $old->status);
        $this->assertNotNull($old->closed_at);
        $this->assertStringContainsString('Closed automatically', $old->events()->reorder('id', 'desc')->first()->detail);
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('rizky@example.com'));
        $this->assertSame('open', Ticket::findOrFail(830199)->status, 'open tickets are never auto-closed');
    }

    public function test_recent_answered_tickets_and_a_zero_setting_are_left_alone(): void
    {
        $answered = Ticket::where('subject', 'Request for API access')->firstOrFail();

        config(['helpdesk.auto_close_days' => 7]);
        $this->artisan('helpdesk:auto-close')->assertSuccessful();
        $this->assertSame('answered', $answered->fresh()->status);

        DB::table('tickets')->where('id', $answered->id)->update(['updated_at' => now()->subDays(60)]);
        config(['helpdesk.auto_close_days' => 0]);
        $this->artisan('helpdesk:auto-close')->assertSuccessful();
        $this->assertSame('answered', $answered->fresh()->status);
    }

    /* ---------------- CSV export ---------------- */

    public function test_staff_export_the_current_list_as_csv(): void
    {
        $response = $this->as('admin@example.com')->get('/tickets/export?queue=open');
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Ticket,Subject,"Client ID",Client,Email,Organization,Department', $csv);
        $this->assertStringContainsString('830199,"Cannot reset my password"', $csv);
        $this->assertStringContainsString('Overdue', $csv);

        $billingId = Department::where('name', 'Billing')->value('id');
        $filtered = $this->as('admin@example.com')->get('/tickets/export?queue=open&department='.$billingId)->streamedContent();
        $this->assertStringContainsString('Invoice shows wrong amount', $filtered);
        $this->assertStringNotContainsString('Cannot reset my password', $filtered);
    }

    public function test_an_agent_only_exports_tickets_they_may_see_and_clients_cannot_export(): void
    {
        $csv = $this->as('dewi@example.com')->get('/tickets/export?queue=answered')->streamedContent();
        $this->assertStringNotContainsString('Request for API access', $csv, 'a Sales ticket is outside Dewi\'s departments');

        $this->as('budi@example.com')->get('/tickets/export')->assertForbidden();
        $this->post('/logout');
        $this->get('/tickets/export')->assertRedirect('/login');
    }

    public function test_csv_cells_that_could_run_as_spreadsheet_formulas_are_neutralised(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", TicketController::csvSafe('=HYPERLINK("x")'));
        $this->assertSame("'+1", TicketController::csvSafe('+1'));
        $this->assertSame("'-1", TicketController::csvSafe('-1'));
        $this->assertSame("'@SUM(A1)", TicketController::csvSafe('@SUM(A1)'));
        $this->assertSame('Normal text', TicketController::csvSafe('Normal text'));
        $this->assertSame('2026-12-18 16:00', TicketController::csvSafe('2026-12-18 16:00'));

        User::where('email', 'budi@example.com')->update(['name' => '=cmd|calc']);
        $csv = $this->as('admin@example.com')->get('/tickets/export?queue=open')->streamedContent();
        $this->assertStringContainsString("'=cmd|calc", $csv);
    }

    /* ---------------- navigation ---------------- */

    public function test_the_menu_shows_the_right_links_to_each_role(): void
    {
        $this->as('dewi@example.com')->get('/tickets')->assertSee('Dashboard')->assertSee('Canned replies')->assertSee('Knowledgebase')->assertDontSee('>Users<', false);
        $this->as('admin@example.com')->get('/tickets')->assertSee('Users')->assertSee('Settings');
        $this->as('budi@example.com')->get('/my/tickets')->assertSee('Knowledgebase')->assertDontSee('Canned replies')->assertDontSee('Dashboard');
    }
}
