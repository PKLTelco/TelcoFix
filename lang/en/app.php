<?php

return [
    'nav' => [
        'dashboard' => 'Dashboard', 'tickets' => 'Tickets', 'clients' => 'Clients', 'organizations' => 'Organizations',
        'canned_replies' => 'Canned replies', 'users' => 'Users', 'settings' => 'Settings', 'knowledgebase' => 'Knowledgebase',
        'my_tickets' => 'My Tickets', 'sign_in' => 'Sign in', 'sign_out' => 'Sign out',
        'sign_out_confirm' => 'Sign out now? Any reply you have typed but not posted will be lost.',
        'language' => 'Language',
    ],
    'login' => [
        'title' => 'Sign in',
        'intro' => 'Internal ticketing. Accounts are created by an administrator or an agent. If you cannot sign in, ask them for access.',
        'email' => 'Email', 'password' => 'Password', 'submit' => 'Sign in',
        'kb_title' => "Can't sign in? Check the knowledgebase",
        'kb_intro' => 'Answers to common questions. You do not need to sign in to read them.',
        'search_placeholder' => 'For example: password', 'search' => 'Search',
        'browse_all' => 'Browse all articles', 'no_articles' => 'No articles yet.',
    ],
    'client' => [
        'my_tickets' => 'My tickets', 'client_id' => 'Client ID', 'new_ticket' => 'New ticket', 'all' => 'All',
        'ticket' => 'Ticket', 'subject' => 'Subject', 'help_topic' => 'Help topic', 'department' => 'Department',
        'status' => 'Status', 'last_updated' => 'Last updated', 'created' => 'Created',
        'no_tickets' => 'You have no tickets here yet.', 'open_first' => 'Open your first ticket',
    ],
    'status' => [
        'open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed', 'declined' => 'Declined', 'overdue' => 'Overdue',
    ],
    'priority' => [
        'low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent',
    ],
];
