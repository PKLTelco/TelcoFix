<?php

namespace Tests\Feature;

use App\Mail\TicketNotification;
use App\Models\Attachment;
use App\Models\Department;
use App\Models\Entry;
use App\Models\Holiday;
use App\Models\KbArticle;
use App\Models\KbAttachment;
use App\Models\Organization;
use App\Models\SlaPlan;
use App\Models\Ticket;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizationsAndMoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function as(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    private function org(string $name): Organization
    {
        return Organization::where('name', $name)->firstOrFail();
    }

    private function open(string $clientEmail, string $topic, string $subject): Ticket
    {
        $this->as($clientEmail)->post('/my/tickets', ['topic_id' => Topic::where('name', $topic)->value('id'), 'subject' => $subject, 'message' => 'Please help']);

        return Ticket::where('subject', $subject)->firstOrFail();
    }

    /* ================= organizations ================= */

    public function test_the_demo_data_has_two_offices_with_people_in_them(): void
    {
        $this->assertSame('Head Office', $this->org('Head Office')->name);
        $this->assertSame(['Budi Santoso', 'Sari Wijaya'], $this->org('Head Office')->clients()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['Dewi Lestari'], $this->org('Head Office')->staff()->pluck('name')->all());
        $this->assertSame(['Agus Kurniawan'], $this->org('Bandung Office')->staff()->pluck('name')->all());
    }

    public function test_staff_manage_organizations_and_clients_cannot(): void
    {
        $this->as('dewi@example.com')->get('/organizations')->assertOk()->assertSee('Bandung Office');
        $this->as('dewi@example.com')->post('/organizations', ['name' => 'Surabaya Office', 'description' => 'East'])->assertRedirect();
        $surabaya = $this->org('Surabaya Office');

        $this->as('agus@example.com')->put('/organizations/'.$surabaya->id, ['name' => 'Surabaya Branch', 'description' => ''])->assertRedirect();
        $this->assertSame('Surabaya Branch', $surabaya->fresh()->name);

        $this->as('dewi@example.com')->post('/organizations', ['name' => 'Head Office'])->assertSessionHasErrors('name');
        $this->as('dewi@example.com')->post('/organizations', ['name' => ''])->assertSessionHasErrors('name');
        $this->as('dewi@example.com')->put('/organizations/'.$surabaya->id, ['name' => 'Bandung Office'])->assertSessionHasErrors('name');

        $this->as('budi@example.com')->get('/organizations')->assertForbidden();
        $this->as('budi@example.com')->post('/organizations', ['name' => 'X'])->assertForbidden();
    }

    public function test_an_organization_page_lists_its_people_and_tickets(): void
    {
        $this->as('admin@example.com')->get('/organizations/'.$this->org('Head Office')->id)->assertOk()
            ->assertSee('Budi Santoso')->assertSee('Dewi Lestari')->assertSee('Cannot reset my password')->assertDontSee('Rizky Pratama');
    }

    public function test_deleting_an_organization_keeps_its_people(): void
    {
        $bandung = $this->org('Bandung Office');
        $this->as('admin@example.com')->delete('/organizations/'.$bandung->id)->assertRedirect('/organizations');

        $this->assertNull(Organization::find($bandung->id));
        $this->assertNull(User::where('email', 'rizky@example.com')->first()->organization_id);
        $this->assertNotNull(User::where('email', 'agus@example.com')->first());
    }

    public function test_staff_put_clients_in_an_organization_and_filter_by_it(): void
    {
        $head = $this->org('Head Office');
        $this->as('dewi@example.com')->post('/clients', ['name' => 'Nia', 'email' => 'nia@example.com', 'password' => 'secret123', 'organization_id' => $head->id])->assertRedirect();
        $this->assertSame($head->id, User::where('email', 'nia@example.com')->value('organization_id'));

        $rizky = User::where('email', 'rizky@example.com')->first();
        $this->as('dewi@example.com')->put('/clients/'.$rizky->id.'/organization', ['organization_id' => $head->id])->assertRedirect();
        $this->assertSame($head->id, $rizky->fresh()->organization_id);
        $this->as('dewi@example.com')->put('/clients/'.$rizky->id.'/organization', ['organization_id' => ''])->assertRedirect();
        $this->assertNull($rizky->fresh()->organization_id);

        $this->as('dewi@example.com')->put('/clients/'.$rizky->id.'/organization', ['organization_id' => 9999])->assertSessionHasErrors('organization_id');
        $this->as('dewi@example.com')->get('/clients?organization='.$head->id)->assertOk()->assertSee('Nia')->assertSee('Budi Santoso')->assertDontSee('Rizky Pratama');
        $this->as('budi@example.com')->put('/clients/'.$rizky->id.'/organization', ['organization_id' => $head->id])->assertForbidden();
    }

    public function test_the_admin_sets_the_office_of_staff(): void
    {
        $bandung = $this->org('Bandung Office');
        $dewi = User::where('email', 'dewi@example.com')->first();

        $this->as('admin@example.com')->put('/users/'.$dewi->id.'/organization', ['organization_id' => $bandung->id])->assertRedirect();
        $this->assertSame($bandung->id, $dewi->fresh()->organization_id);

        $this->as('admin@example.com')->post('/users', ['name' => 'Tono', 'email' => 'tono@example.com', 'role' => 'agent', 'password' => 'longpass1', 'organization_id' => $bandung->id])->assertRedirect();
        $this->assertSame($bandung->id, User::where('email', 'tono@example.com')->value('organization_id'));

        $this->as('dewi@example.com')->put('/users/'.$dewi->id.'/organization', ['organization_id' => ''])->assertForbidden();
        $this->as('admin@example.com')->get('/users')->assertOk()->assertSee('Office');
    }

    public function test_the_ticket_list_shows_filters_searches_and_exports_the_organization(): void
    {
        $bandung = $this->org('Bandung Office');
        $page = $this->as('admin@example.com')->get('/tickets?queue=answered')->assertOk();
        $page->assertSee('Request for API access')->assertSee('Bandung Office');

        $this->as('admin@example.com')->get('/tickets?queue=open&organization='.$bandung->id)->assertDontSee('Cannot reset my password');
        $this->as('admin@example.com')->get('/tickets?queue=open&organization='.$this->org('Head Office')->id)->assertSee('Cannot reset my password');
        $this->as('admin@example.com')->get('/tickets?queue=answered&q=Bandung')->assertSee('Request for API access');
        $this->as('admin@example.com')->get('/tickets?queue=open&q=Bandung')->assertDontSee('Cannot reset my password');

        $csv = $this->as('admin@example.com')->get('/tickets/export?queue=answered&organization='.$bandung->id)->streamedContent();
        $this->assertStringContainsString('"Bandung Office"', $csv);
        $csvOther = $this->as('admin@example.com')->get('/tickets/export?queue=open&organization='.$bandung->id)->streamedContent();
        $this->assertStringNotContainsString('Cannot reset my password', $csvOther);

        $this->as('dewi@example.com')->get('/tickets/830199')->assertSee('Organization:')->assertSee('Head Office');
    }

    /* ---------------- office-aware assignment ---------------- */

    public function test_a_ticket_prefers_an_agent_from_the_clients_own_office(): void
    {
        // Billing agents: Dewi (Head Office) and Agus (Bandung Office). Agus is busier, but Rizky is from Bandung.
        $ticket = $this->open('rizky@example.com', 'Billing question', 'Local please');
        $this->assertSame('agus@example.com', $ticket->assignee->email);

        $ticket = $this->open('sari@example.com', 'Billing question', 'Head office ticket');
        $this->assertSame('dewi@example.com', $ticket->assignee->email, 'Sari is from the Head Office');
    }

    public function test_assignment_falls_back_to_any_agent_when_the_office_has_none_in_that_department(): void
    {
        // Support has only Dewi (Head Office). Rizky is from Bandung but still gets Dewi.
        $this->assertSame('dewi@example.com', $this->open('rizky@example.com', 'Account access', 'Bug')->assignee->email);
    }

    public function test_office_preference_can_be_turned_off_and_clients_without_an_office_use_the_workload_rule(): void
    {
        config(['helpdesk.prefer_same_office' => false]);
        // Dewi has 1 active Billing-department ticket, Agus has 2, so the workload rule picks Dewi even for a Bandung client.
        $this->assertSame('dewi@example.com', $this->open('rizky@example.com', 'Billing question', 'Workload only')->assignee->email);

        config(['helpdesk.prefer_same_office' => true]);
        User::where('email', 'rizky@example.com')->update(['organization_id' => null]);
        // No office for the client: Dewi has 2 active tickets and Agus has 2, so the tie goes to the lower user id (Dewi).
        $this->assertSame('dewi@example.com', $this->open('rizky@example.com', 'Billing question', 'No office')->assignee->email);

        // Once Agus has fewer tickets than Dewi he is chosen, again by workload alone.
        Ticket::where('assignee_id', User::where('email', 'agus@example.com')->value('id'))->update(['status' => 'closed']);
        $this->assertSame('agus@example.com', $this->open('rizky@example.com', 'Billing question', 'Agus is free')->assignee->email);
    }

    public function test_a_transfer_also_prefers_the_clients_office(): void
    {
        // Budi (Head Office) transfers to Billing: Dewi (Head Office) is chosen over Agus (Bandung).
        $billing = Department::where('name', 'Billing')->first();
        $this->as('admin@example.com')->patch('/tickets/830199', ['department_id' => $billing->id]);
        $this->assertSame('dewi@example.com', Ticket::findOrFail(830199)->assignee->email);
    }

    /* ---------------- office isolation ---------------- */

    public function test_with_isolation_on_an_agent_only_sees_clients_of_their_own_office(): void
    {
        config(['helpdesk.office_isolation' => true]);
        $bandungClientTicket = $this->open('rizky@example.com', 'Account access', 'Bandung bug'); // Support, assigned to Dewi (fallback)
        $this->assertSame('dewi@example.com', $bandungClientTicket->assignee->email);

        // Assigned tickets stay visible to their agent.
        $this->as('dewi@example.com')->get('/tickets/'.$bandungClientTicket->id)->assertOk();

        // Hand it to nobody: Dewi is in the Head Office, the client in Bandung, so she can no longer see it.
        $bandungClientTicket->update(['assignee_id' => null]);
        $this->as('dewi@example.com')->get('/tickets/'.$bandungClientTicket->id)->assertForbidden();
        $this->as('dewi@example.com')->get('/tickets')->assertDontSee('Bandung bug');

        // Head Office clients are still visible, and the admin sees everything.
        $this->as('dewi@example.com')->get('/tickets/830199')->assertOk();
        $this->as('admin@example.com')->get('/tickets/'.$bandungClientTicket->id)->assertOk();

        // An agent without an office is not restricted.
        User::where('email', 'dewi@example.com')->update(['organization_id' => null]);
        $this->as('dewi@example.com')->get('/tickets/'.$bandungClientTicket->id)->assertOk();
    }

    public function test_without_isolation_agents_see_their_whole_departments(): void
    {
        config(['helpdesk.office_isolation' => false]);
        $ticket = $this->open('rizky@example.com', 'Account access', 'Bandung bug');
        $ticket->update(['assignee_id' => null]);
        $this->as('dewi@example.com')->get('/tickets/'.$ticket->id)->assertOk();
    }

    /* ================= knowledgebase attachments ================= */

    public function test_staff_attach_files_to_an_article_and_clients_download_them(): void
    {
        $response = $this->as('dewi@example.com')->post('/kb/articles', [
            'title' => 'Setup guide', 'body' => 'See the PDF.', 'is_published' => 1,
            'attachments' => [UploadedFile::fake()->create('guide.pdf', 50, 'application/pdf'), UploadedFile::fake()->create('sheet.csv', 5, 'text/csv')],
        ]);
        $article = KbArticle::where('title', 'Setup guide')->firstOrFail();
        $response->assertRedirect('/kb/'.$article->id);
        $this->assertSame(2, $article->attachments()->count());
        $file = $article->attachments()->first();
        Storage::disk('local')->assertExists($file->path);
        $this->assertSame('guide.pdf', $file->original_name);

        $this->as('budi@example.com')->get('/kb/'.$article->id)->assertOk()->assertSee('guide.pdf')->assertSee('sheet.csv');
        $this->as('budi@example.com')->get('/kb/attachments/'.$file->id)->assertOk();
    }

    public function test_attachments_of_a_draft_are_only_for_staff(): void
    {
        $draft = KbArticle::where('is_published', false)->firstOrFail();
        Storage::disk('local')->put('kb/'.$draft->id.'/x.txt', 'secret draft');
        $file = $draft->attachments()->create(['original_name' => 'x.txt', 'path' => 'kb/'.$draft->id.'/x.txt', 'mime' => 'text/plain', 'size' => 12]);

        $this->as('budi@example.com')->get('/kb/attachments/'.$file->id)->assertNotFound();
        $this->as('dewi@example.com')->get('/kb/attachments/'.$file->id)->assertOk();
        $this->post('/logout');
        $this->get('/kb/attachments/'.$file->id)->assertRedirect('/login');
    }

    public function test_clients_cannot_upload_to_the_knowledgebase_and_bad_files_are_refused(): void
    {
        $this->as('budi@example.com')->post('/kb/articles', ['title' => 'x', 'body' => 'y', 'attachments' => [UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]])->assertForbidden();

        $this->as('dewi@example.com')->post('/kb/articles', ['title' => 'Bad', 'body' => 'y', 'is_published' => 1, 'attachments' => [UploadedFile::fake()->create('virus.exe', 5, 'application/x-msdownload')]])
            ->assertSessionHasErrors('attachments.0');
        $this->assertNull(KbArticle::where('title', 'Bad')->first());
    }

    public function test_attached_files_can_be_removed_on_edit_and_go_with_a_deleted_article(): void
    {
        $this->as('dewi@example.com')->post('/kb/articles', ['title' => 'Files', 'body' => 'x', 'is_published' => 1,
            'attachments' => [UploadedFile::fake()->create('one.pdf', 5, 'application/pdf'), UploadedFile::fake()->create('two.pdf', 5, 'application/pdf')]]);
        $article = KbArticle::where('title', 'Files')->firstOrFail();
        [$one, $two] = $article->attachments->all();

        $this->as('dewi@example.com')->get('/kb/'.$article->id.'/edit')->assertOk()->assertSee('one.pdf')->assertSee('Remove');
        $this->as('dewi@example.com')->put('/kb/'.$article->id, ['title' => 'Files', 'body' => 'x', 'is_published' => 1, 'remove_attachments' => [$one->id]])->assertRedirect();
        $this->assertNull(KbAttachment::find($one->id));
        Storage::disk('local')->assertMissing($one->path);
        Storage::disk('local')->assertExists($two->path);

        // A file id that belongs to another article is ignored.
        $other = KbArticle::published()->where('id', '!=', $article->id)->firstOrFail();
        $foreign = $other->attachments()->create(['original_name' => 'f.txt', 'path' => 'kb/'.$other->id.'/f.txt', 'mime' => 'text/plain', 'size' => 1]);
        $this->as('dewi@example.com')->put('/kb/'.$article->id, ['title' => 'Files', 'body' => 'x', 'is_published' => 1, 'remove_attachments' => [$foreign->id]])->assertRedirect();
        $this->assertNotNull(KbAttachment::find($foreign->id));

        $this->as('dewi@example.com')->delete('/kb/'.$article->id)->assertRedirect('/kb');
        Storage::disk('local')->assertMissing($two->path);
        $this->assertSame(0, KbAttachment::where('kb_article_id', $article->id)->count());
    }

    /* ================= business hours shown to clients ================= */

    public function test_clients_see_the_support_hours_and_whether_we_are_open(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0)); // Wednesday morning
        $this->as('budi@example.com')->get('/my/tickets')->assertOk()
            ->assertSee('Support hours')->assertSee('Open now')->assertSee('open until 17:00')->assertSee('Mon - Fri')->assertSee('09:00 - 17:00')->assertSee('Sat - Sun')->assertSee('Closed');

        Carbon::setTestNow(Carbon::create(2026, 12, 19, 11, 0)); // Saturday
        $this->as('budi@example.com')->get('/my/tickets')->assertSee('Closed now')->assertSee('reopen Monday, Dec 21 at 09:00');

        Carbon::setTestNow(Carbon::create(2026, 12, 17, 20, 0)); // Thursday evening
        $this->as('budi@example.com')->get('/my/tickets')->assertSee('Closed now')->assertSee('reopen tomorrow at 09:00');
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 7, 0)); // Thursday before opening
        $this->as('budi@example.com')->get('/my/tickets')->assertSee('reopen today at 09:00');
    }

    public function test_upcoming_holidays_are_listed_and_past_ones_are_not(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0));
        Holiday::create(['date' => '2026-12-25', 'name' => 'Christmas Day']);
        Holiday::create(['date' => '2026-01-01', 'name' => 'Old New Year']);

        $this->as('budi@example.com')->get('/my/tickets/create')->assertOk()->assertSee('Christmas Day')->assertDontSee('Old New Year');
    }

    public function test_the_hours_card_is_hidden_when_no_day_is_open_and_the_formatting_handles_other_schedules(): void
    {
        \App\Models\BusinessHour::query()->update(['is_open' => false]);
        $this->as('budi@example.com')->get('/my/tickets')->assertOk()->assertDontSee('Support hours');

        \App\Models\BusinessHour::where('day_of_week', 6)->update(['is_open' => true, 'opens_at' => '10:00', 'closes_at' => '14:00']);
        \App\Models\BusinessHour::whereIn('day_of_week', [1, 2, 3])->update(['is_open' => true, 'opens_at' => '08:00', 'closes_at' => '12:00']);
        $this->as('budi@example.com')->get('/my/tickets')->assertSee('Mon - Wed')->assertSee('08:00 - 12:00')->assertSee('Sat')->assertSee('10:00 - 14:00');
    }

    public function test_the_new_ticket_form_says_when_we_aim_to_reply(): void
    {
        // Friday 16:00. A business-hours plan of 8h is due Monday 16:00, a calendar-hours plan of 8h is due Friday 24:00 (Saturday 00:00).
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0));
        $plan = SlaPlan::create(['name' => 'BH 8', 'grace_hours' => 8, 'use_business_hours' => true]);
        Topic::where('name', 'Sales inquiry')->update(['sla_plan_id' => $plan->id]);

        $page = $this->as('budi@example.com')->get('/my/tickets/create')->assertOk()->assertSee('We aim to reply by');
        $page->assertSee('data-due="Mon, Dec 21, 16:00"', false);
        $page->assertSee('data-due="Sat, Dec 19, 16:00"', false); // another topic: the 24h calendar plan
    }

    /* ================= merging and transfer emails ================= */

    private function twoTicketsOfBudi(): array
    {
        $first = Ticket::findOrFail(830199);
        $second = $this->open('budi@example.com', 'Account access', 'Same problem again');
        $this->as('budi@example.com')->post('/my/tickets/'.$second->id.'/reply', ['body' => 'Any news?']);

        return [$first, $second->fresh()];
    }

    public function test_a_duplicate_ticket_is_merged_into_another_one_of_the_same_client(): void
    {
        Mail::fake();
        [$target, $source] = $this->twoTicketsOfBudi();
        $sourceMessages = $source->entries()->count();
        $targetMessages = $target->entries()->count();
        $attachment = $source->attachments()->create(['entry_id' => $source->entries()->first()->id, 'original_name' => 'shot.png', 'path' => 'tickets/x/shot.png', 'mime' => 'image/png', 'size' => 5]);

        $this->as('dewi@example.com')->post('/tickets/'.$source->id.'/merge', ['target_id' => $target->id])->assertRedirect('/tickets/'.$target->id);

        $source->refresh(); $target->refresh();
        $this->assertSame($target->id, $source->merged_into_id);
        $this->assertSame('closed', $source->status);
        $this->assertNotNull($source->closed_at);
        $this->assertSame(0, $source->entries()->count(), 'the messages moved');
        $this->assertSame($targetMessages + $sourceMessages + 1, $target->entries()->count(), 'plus a note about the merge');
        $this->assertSame($target->id, $attachment->fresh()->ticket_id, 'files that came with a message moved too');
        $this->assertContains("Merged into ticket #{$target->id}", $source->events->pluck('detail')->all());
        $this->assertContains("Ticket #{$source->id} was merged into this ticket", $target->events->pluck('detail')->all());

        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('budi@example.com') && str_contains($m->subjectLine, 'Merged into'));
    }

    public function test_merging_an_open_ticket_reopens_a_target_that_was_answered(): void
    {
        [$target, $source] = $this->twoTicketsOfBudi();
        $target->applyStatus('answered');
        $target->save();

        $this->as('dewi@example.com')->post('/tickets/'.$source->id.'/merge', ['target_id' => $target->id]);

        $this->assertSame('open', $target->fresh()->status);
        $this->assertTrue($target->fresh()->due_at->isFuture());
    }

    public function test_merged_messages_appear_in_date_order_and_the_page_says_so(): void
    {
        [$target, $source] = $this->twoTicketsOfBudi();
        $this->as('dewi@example.com')->post('/tickets/'.$source->id.'/merge', ['target_id' => $target->id]);

        $times = $target->fresh()->entries->pluck('created_at')->map->getTimestamp()->all();
        $sorted = $times; sort($sorted);
        $this->assertSame($sorted, $times);

        $this->as('dewi@example.com')->get('/tickets/'.$target->id)->assertSee('Any news?')->assertSee('Merged in')->assertSee('#'.$source->id);
        $this->as('dewi@example.com')->get('/tickets/'.$source->id)->assertSee('was merged into')->assertDontSee('Add internal note');
        $this->as('budi@example.com')->get('/my/tickets/'.$source->id)->assertSee('was combined with')->assertDontSee('Send reply');
    }

    public function test_merge_is_refused_for_the_wrong_tickets(): void
    {
        [$target, $source] = $this->twoTicketsOfBudi();
        $sari = Ticket::where('subject', 'Invoice shows wrong amount')->firstOrFail();

        $as = fn () => $this->as('admin@example.com');
        $as()->post('/tickets/'.$source->id.'/merge', ['target_id' => $source->id])->assertSessionHasErrors('target_id');          // itself
        $as()->post('/tickets/'.$source->id.'/merge', ['target_id' => 999999])->assertSessionHasErrors('target_id');                // missing
        $as()->post('/tickets/'.$source->id.'/merge', ['target_id' => $sari->id])->assertSessionHasErrors('target_id');             // another client
        $as()->post('/tickets/'.$source->id.'/merge', [])->assertSessionHasErrors('target_id');
        $this->assertNull($source->fresh()->merged_into_id);
        $this->assertSame('open', $source->fresh()->status);

        // After a merge: not twice, and not into a ticket that was itself merged away.
        $as()->post('/tickets/'.$source->id.'/merge', ['target_id' => $target->id]);
        $as()->post('/tickets/'.$source->id.'/merge', ['target_id' => $target->id])->assertSessionHasErrors('target_id');
        $third = $this->open('budi@example.com', 'Account access', 'Third');
        $as()->post('/tickets/'.$third->id.'/merge', ['target_id' => $source->id])->assertSessionHasErrors('target_id');
    }

    public function test_an_agent_cannot_merge_into_a_ticket_they_cannot_see(): void
    {
        $hidden = Ticket::where('subject', 'Request for API access')->firstOrFail(); // Sales, Rizky
        $own = Ticket::findOrFail(830199);
        $this->as('dewi@example.com')->post('/tickets/'.$own->id.'/merge', ['target_id' => $hidden->id])->assertSessionHasErrors('target_id');
        $this->as('dewi@example.com')->post('/tickets/'.$hidden->id.'/merge', ['target_id' => $own->id])->assertForbidden();
        $this->as('budi@example.com')->post('/tickets/'.$own->id.'/merge', ['target_id' => $hidden->id])->assertForbidden();
    }

    public function test_nobody_can_reply_to_a_merged_ticket(): void
    {
        [$target, $source] = $this->twoTicketsOfBudi();
        $this->as('dewi@example.com')->post('/tickets/'.$source->id.'/merge', ['target_id' => $target->id]);
        $count = Entry::count();

        $this->as('dewi@example.com')->post('/tickets/'.$source->id.'/entries', ['type' => 'reply', 'body' => 'x'])->assertSessionHasErrors('body');
        $this->as('budi@example.com')->post('/my/tickets/'.$source->id.'/reply', ['body' => 'x'])->assertSessionHasErrors('body');
        $this->assertSame($count, Entry::count());
        $this->assertSame('closed', $source->fresh()->status);
    }

    public function test_the_agent_of_the_target_is_told_about_a_merge_but_not_the_person_who_did_it(): void
    {
        Mail::fake();
        [$target, $source] = $this->twoTicketsOfBudi(); // both with Dewi
        Mail::fake();

        $this->as('admin@example.com')->post('/tickets/'.$source->id.'/merge', ['target_id' => $target->id]);
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('dewi@example.com') && str_contains($m->subjectLine, 'was merged into yours'));

        [$t2, $s2] = [Ticket::findOrFail(830199), $this->open('budi@example.com', 'Account access', 'Another duplicate')];
        Mail::fake(); // forget the emails sent while the ticket was created
        $this->as('dewi@example.com')->post('/tickets/'.$s2->id.'/merge', ['target_id' => $t2->id]);
        Mail::assertNotSent(TicketNotification::class, fn ($m) => $m->hasTo('dewi@example.com'));
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('budi@example.com'));
    }

    public function test_a_transfer_emails_the_client_and_the_agent_who_had_the_ticket(): void
    {
        Mail::fake();
        $sales = Department::where('name', 'Sales')->firstOrFail();

        // Admin transfers Dewi's ticket to Sales: the client, Dewi (previous) and Agus (new) are all told.
        $this->as('admin@example.com')->patch('/tickets/830199', ['department_id' => $sales->id])->assertRedirect();

        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('budi@example.com') && str_contains($m->subjectLine, 'Moved to Sales'));
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('dewi@example.com') && str_contains($m->subjectLine, 'Transferred away'));
        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('agus@example.com') && str_contains($m->subjectLine, 'Assigned to you'));
    }

    public function test_an_agent_who_transfers_their_own_ticket_is_not_emailed_about_it(): void
    {
        Mail::fake();
        $this->as('dewi@example.com')->patch('/tickets/830199', ['department_id' => Department::where('name', 'Billing')->value('id')])->assertRedirect();

        Mail::assertSent(TicketNotification::class, fn ($m) => $m->hasTo('budi@example.com'));
        Mail::assertNotSent(TicketNotification::class, fn ($m) => $m->hasTo('dewi@example.com'));
    }

    public function test_the_menu_links_to_organizations_for_staff_only(): void
    {
        $this->as('dewi@example.com')->get('/tickets')->assertSee('Organizations');
        $this->as('budi@example.com')->get('/my/tickets')->assertDontSee('Organizations');
    }
}
