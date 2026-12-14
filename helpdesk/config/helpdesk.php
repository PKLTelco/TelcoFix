<?php

return [
    // Used only when a ticket has no SLA plan at all (see Settings > SLA plans).
    'sla_hours' => (int) env('HELPDESK_SLA_HOURS', 24),

    // File uploads (tickets, replies and "File upload" form fields).
    'max_upload_kb' => (int) env('HELPDESK_MAX_UPLOAD_KB', 5120),
    'allowed_files' => env('HELPDESK_ALLOWED_FILES', 'pdf,jpg,jpeg,png,gif,txt,csv,doc,docx,xls,xlsx,zip'),

    // Load sample users, clients and tickets when you run `php artisan db:seed`.
    'demo_data' => (bool) env('HELPDESK_DEMO_DATA', true),

    // Top-bar sections. To add a page: add a route, then add a line here.
    // access: public | client | staff (agents and admins) | admin
    'modules' => [
        ['label' => 'My Tickets',    'route' => 'my.tickets.index',  'active' => 'my.tickets.*',    'access' => 'client'],
        ['label' => 'Tickets',       'route' => 'tickets.index',     'active' => 'tickets.*',       'access' => 'staff'],
        ['label' => 'Users',         'route' => 'users.index',       'active' => 'users.*',         'access' => 'admin'],
        ['label' => 'Settings',      'route' => 'settings.index',    'active' => 'settings.index',  'access' => 'admin'],
        ['label' => 'Forms',         'route' => 'settings.forms.index', 'active' => 'settings.forms.*', 'access' => 'admin'],
        ['label' => 'Knowledgebase', 'route' => 'kb',                'active' => 'kb',              'access' => 'public'],
        ['label' => 'Home',          'route' => 'portal',            'active' => 'portal',          'access' => 'public'],
    ],
];
