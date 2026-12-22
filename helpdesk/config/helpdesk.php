<?php

return [
    // Used only when a ticket has no SLA plan at all (see Settings > SLA plans).
    'sla_hours' => (int) env('HELPDESK_SLA_HOURS', 24),

    // Organizations (offices). When a client belongs to an organization, new tickets go to an agent of the same
    // organization first (if the department has one), then to any agent of the department.
    'prefer_same_office' => (bool) env('HELPDESK_PREFER_SAME_OFFICE', true),
    // Stricter: an agent who belongs to an organization only sees tickets of that organization's clients
    // (plus tickets assigned to them). Agents without an organization still see their whole departments.
    'office_isolation' => (bool) env('HELPDESK_OFFICE_ISOLATION', false),

    // Answered tickets the client never replies to are closed after this many days (0 = never).
    // Run `php artisan helpdesk:auto-close` on a schedule for this to take effect.
    'auto_close_days' => (int) env('HELPDESK_AUTO_CLOSE_DAYS', 7),

    // Email notifications (new tickets, replies, assignments, overdue). Where mail goes is set by MAIL_* in .env.
    'email_notifications' => (bool) env('HELPDESK_EMAIL', true),

    // Branding. The site name is APP_NAME in .env. Put image files in the public folder and give their path here
    // (for example HELPDESK_LOGO=images/logo.png). Leave the logo empty to show only the name.
    'brand' => [
        'logo' => env('HELPDESK_LOGO'),                 // shown in the top bar, next to the name
        'favicon' => env('HELPDESK_FAVICON', 'favicon.ico'), // the small icon on the browser tab
    ],

    // Look and feel. Pick a preset (blue, red, green, purple, orange, slate) with HELPDESK_THEME in .env,
    // or set your own #RRGGBB colours with HELPDESK_PRIMARY, HELPDESK_NAVBAR and HELPDESK_BACKGROUND.
    'theme' => [
        'preset' => env('HELPDESK_THEME', 'blue'),
        'primary' => env('HELPDESK_PRIMARY'),       // buttons, links, highlights
        'navbar' => env('HELPDESK_NAVBAR'),         // top bar
        'background' => env('HELPDESK_BACKGROUND'), // page background
        'presets' => [
            'blue'   => ['primary' => '#1F5FBF', 'navbar' => '#14233A', 'background' => '#F4F6F8'],
            'red'    => ['primary' => '#C0392B', 'navbar' => '#3B1210', 'background' => '#F8F5F5'],
            'green'  => ['primary' => '#1E7D4F', 'navbar' => '#0F2E21', 'background' => '#F3F7F5'],
            'purple' => ['primary' => '#6B46C1', 'navbar' => '#241545', 'background' => '#F6F4FA'],
            'orange' => ['primary' => '#C2570C', 'navbar' => '#33200F', 'background' => '#F9F6F3'],
            'slate'  => ['primary' => '#334155', 'navbar' => '#0F172A', 'background' => '#F1F5F9'],
        ],
    ],

    // File uploads (tickets, replies and "File upload" form fields).
    'max_upload_kb' => (int) env('HELPDESK_MAX_UPLOAD_KB', 5120),
    'allowed_files' => env('HELPDESK_ALLOWED_FILES', 'pdf,jpg,jpeg,png,gif,txt,csv,doc,docx,xls,xlsx,zip'),

    // Load sample users, clients and tickets when you run `php artisan db:seed`.
    'demo_data' => (bool) env('HELPDESK_DEMO_DATA', true),

    // Top-bar sections. To add a page: add a route, then add a line here.
    // access: auth (anyone signed in) | client | staff (agents and admins) | admin
    'modules' => [
        ['label' => 'My Tickets',    'route' => 'my.tickets.index',     'active' => 'my.tickets.*',    'access' => 'client'],
        ['label' => 'Dashboard',     'route' => 'dashboard',            'active' => 'dashboard',       'access' => 'staff'],
        ['label' => 'Tickets',       'route' => 'tickets.index',        'active' => 'tickets.*',       'access' => 'staff'],
        ['label' => 'Clients',       'route' => 'clients.index',        'active' => 'clients.*',       'access' => 'staff'],
        ['label' => 'Organizations',  'route' => 'organizations.index', 'active' => 'organizations.*', 'access' => 'staff'],
        ['label' => 'Canned replies', 'route' => 'canned.index',        'active' => 'canned.*',        'access' => 'staff'],
        ['label' => 'Users',         'route' => 'users.index',          'active' => 'users.*',         'access' => 'admin'],
        ['label' => 'Settings',      'route' => 'settings.index',       'active' => ['settings.index', 'settings.departments.*', 'settings.topics.*', 'settings.sla.*', 'settings.hours.*', 'settings.holidays.*'], 'access' => 'admin'],
        ['label' => 'Knowledgebase', 'route' => 'kb.index',             'active' => 'kb.*',            'access' => 'auth'],
    ],
];
