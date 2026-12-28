<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\FormField;
use App\Models\Organization;
use App\Models\SlaPlan;
use App\Models\Ticket;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::exists()) {
            return; // already seeded
        }

        // First-run staff. Change these passwords after you sign in.
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'admin123', 'role' => 'admin']);
        $dewi = User::create(['name' => 'Dewi Lestari', 'email' => 'dewi@example.com', 'password' => 'agent123', 'role' => 'agent']);
        $agus = User::create(['name' => 'Agus Kurniawan', 'email' => 'agus@example.com', 'password' => 'agent123', 'role' => 'agent']);

        // SLA plans: hours until a ticket is due.
        $standard = SlaPlan::create(['name' => 'Standard', 'grace_hours' => 24, 'is_default' => true]);
        $priority = SlaPlan::create(['name' => 'Priority', 'grace_hours' => 8]);
        $extended = SlaPlan::create(['name' => 'Extended', 'grace_hours' => 72]);

        // Departments (with a plan) and the agents who work in them.
        $support = Department::create(['name' => 'Support', 'sla_plan_id' => $standard->id]);
        $billing = Department::create(['name' => 'Billing', 'sla_plan_id' => $standard->id]);
        $sales = Department::create(['name' => 'Sales', 'sla_plan_id' => $extended->id]);
        $dewi->departments()->sync([$support->id, $billing->id]);
        $agus->departments()->sync([$billing->id, $sales->id]);

        // Help topics route to a department. A topic's own SLA plan overrides the department's.
        $access = Topic::create(['name' => 'Account access', 'department_id' => $support->id, 'sla_plan_id' => $priority->id]);
        $bug = Topic::create(['name' => 'Report a bug', 'department_id' => $support->id]);
        $bill = Topic::create(['name' => 'Billing question', 'department_id' => $billing->id]);
        $sale = Topic::create(['name' => 'Sales inquiry', 'department_id' => $sales->id]);

        // Example custom form fields.
        foreach (Topic::all() as $t) {
            FormField::create(['topic_id' => $t->id, 'label' => 'Phone number', 'type' => 'text', 'required' => false, 'sort_order' => 0]);
        }
        FormField::create(['topic_id' => $bug->id, 'label' => 'Operating system', 'type' => 'list', 'options' => "Windows\nmacOS\nLinux\nAndroid\niOS", 'required' => true, 'sort_order' => 1]);
        FormField::create(['topic_id' => $bug->id, 'label' => 'Screenshot', 'type' => 'file', 'required' => false, 'sort_order' => 2]);
        FormField::create(['topic_id' => $bill->id, 'label' => 'Invoice number', 'type' => 'text', 'required' => false, 'sort_order' => 1]);

        $this->call(ExtrasSeeder::class); // knowledgebase starter articles and canned replies

        if (! config('helpdesk.demo_data')) {
            return;
        }

        // Two offices, with an agent in each. Clients belong to one of them.
        $head = Organization::create(['name' => 'Head Office', 'description' => 'Main office']);
        $bandung = Organization::create(['name' => 'Bandung Office', 'description' => 'Regional office']);
        $dewi->update(['organization_id' => $head->id]);
        $agus->update(['organization_id' => $bandung->id]);

        // Demo clients (password: client123).
        $budi = User::create(['name' => 'Budi Santoso', 'email' => 'budi@example.com', 'password' => 'client123', 'role' => 'client', 'organization_id' => $head->id]);
        $sari = User::create(['name' => 'Sari Wijaya', 'email' => 'sari@example.com', 'password' => 'client123', 'role' => 'client', 'organization_id' => $head->id]);
        $rizky = User::create(['name' => 'Rizky Pratama', 'email' => 'rizky@example.com', 'password' => 'client123', 'role' => 'client', 'organization_id' => $bandung->id]);

        $this->ticket(830199, 'Cannot reset my password', $budi, $support, $access, $priority, 'open', $dewi, 30, [
            ['message', 'Budi Santoso', 'The reset link says it has expired, even when I click it right away.', 30],
            ['note', 'Admin', 'Token lifetime looks like 5 minutes after the last deploy.', 27],
            ['reply', 'Dewi Lestari', 'Thanks Budi. We are looking into the link expiry and will update you today.', 24],
        ]);
        $this->ticket(null, 'Invoice shows wrong amount', $sari, $billing, $bill, $standard, 'open', $agus, 5, [
            ['message', 'Sari Wijaya', 'My December invoice is higher than the plan price.', 5],
        ]);
        $this->ticket(null, 'Request for API access', $rizky, $sales, $sale, $extended, 'answered', $agus, 9, [
            ['message', 'Rizky Pratama', 'We would like API access for our team.', 9],
            ['reply', 'Agus Kurniawan', 'Sent you the API form by email.', 3],
        ]);
    }

    private function ticket($id, $subject, $client, $dept, $topic, $plan, $status, $assignee, $hoursAgo, array $entries): void
    {
        $ticket = new Ticket([
            'subject' => $subject, 'client_id' => $client->id, 'department_id' => $dept->id, 'topic_id' => $topic->id,
            'sla_plan_id' => $plan->id, 'status' => $status, 'assignee_id' => $assignee->id,
        ]);
        if ($id) {
            $ticket->id = $id;
        }
        $ticket->created_at = now()->subHours($hoursAgo);
        $ticket->updated_at = now()->subHours(min(array_column($entries, 3)));
        $ticket->due_at = $plan->dueFrom($ticket->created_at);
        // The first staff reply counts as the "first response" (it is the oldest reply).
        $firstReply = collect($entries)->filter(fn ($e) => $e[0] === 'reply')->max(fn ($e) => $e[3]);
        if ($firstReply !== null) {
            $ticket->first_response_at = now()->subHours($firstReply);
        }
        $ticket->save();

        // Activity history for the demo tickets.
        foreach ([['created', 'Ticket created', $client->id, $hoursAgo], ['assigned', "Assigned automatically to {$assignee->name}", null, $hoursAgo]] as [$type, $detail, $by, $ago]) {
            $event = $ticket->events()->make(['type' => $type, 'detail' => $detail, 'user_id' => $by]);
            $event->created_at = now()->subHours($ago);
            $event->updated_at = $event->created_at;
            $event->save();
        }

        foreach ($entries as [$type, $author, $body, $ago]) {
            $entry = $ticket->entries()->make(['type' => $type, 'author' => $author, 'body' => $body]);
            $entry->created_at = now()->subHours($ago);
            $entry->updated_at = $entry->created_at;
            $entry->save(['touch' => false]); // don't bump the ticket time
        }
    }
}
