<?php

namespace Database\Seeders;

use App\Models\CannedResponse;
use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

// Starter knowledgebase articles and canned replies. Safe to run more than once.
// On an existing install, run it with: php artisan db:seed --class=ExtrasSeeder
class ExtrasSeeder extends Seeder
{
    public function run(): void
    {
        if (! KbArticle::exists()) {
            $account = KbCategory::firstOrCreate(['name' => 'Account'], ['description' => 'Sign in and password help', 'sort_order' => 1]);
            $billing = KbCategory::firstOrCreate(['name' => 'Billing'], ['description' => 'Invoices and payments', 'sort_order' => 2]);
            $author = User::where('role', 'admin')->value('id');

            KbArticle::create(['kb_category_id' => $account->id, 'author_id' => $author, 'title' => 'Resetting your password',
                'body' => "## Reset your password\n\n1. Ask your support contact for a password reset.\n2. Sign in with the temporary password.\n3. Open your name at the top right and choose a new password (8 or more characters).\n\nIf you cannot sign in at all, **open a ticket** under the topic *Account access*."]);
            KbArticle::create(['kb_category_id' => $billing->id, 'author_id' => $author, 'title' => 'Updating billing details',
                'body' => "## Change the billing contact\n\nOpen a ticket under *Billing question* and tell us:\n\n- the new contact name and email\n- your invoice number\n\nWe will confirm by reply once it is done."]);
            KbArticle::create(['kb_category_id' => null, 'author_id' => $author, 'title' => 'Getting API access',
                'body' => "Request access through a *Sales inquiry* ticket. Tell us what you plan to build and we will send the API form."]);
            KbArticle::create(['kb_category_id' => $account->id, 'author_id' => $author, 'is_published' => false, 'title' => 'Two-step sign-in (draft)',
                'body' => 'Draft article. Only staff can see this until it is published.']);
        }

        // Decline reasons. Added by title, so an existing install gets them too.
        CannedResponse::firstOrCreate(['title' => 'Declined - outside our support'], ['body' => 'This request is outside the services our {department} team provides, so we cannot take it further. Please contact the team that handles this.']);
        CannedResponse::firstOrCreate(['title' => 'Declined - duplicate'], ['body' => 'This request duplicates an existing ticket, which our team is already working on. Please follow that ticket for updates.']);
        CannedResponse::firstOrCreate(['title' => 'Declined - details missing'], ['body' => 'We cannot process this request without the details we asked for. Please open a new ticket with the full information if you still need help.']);

        if (! CannedResponse::exists()) {
            CannedResponse::create(['title' => 'Greeting and thanks', 'body' => "Hello {client_name},\n\nThank you for contacting us about \"{subject}\" (ticket #{ticket_id}). We are looking into it.\n\nKind regards,\n{agent_name}"]);
            CannedResponse::create(['title' => 'Need more information', 'body' => "Hello {client_name},\n\nTo help with ticket #{ticket_id} we need a little more information. Could you please send us:\n\n- what you were doing when the problem happened\n- any error message you saw\n\nKind regards,\n{agent_name}\n{department} team"]);
            CannedResponse::create(['title' => 'Resolved, closing soon', 'body' => "Hello {client_name},\n\nWe believe ticket #{ticket_id} is now resolved. If you still have a problem, just reply and we will reopen it. Otherwise it will be closed automatically.\n\nKind regards,\n{agent_name}"]);
        }
    }
}
