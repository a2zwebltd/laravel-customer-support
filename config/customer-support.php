<?php

return [
    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | The Eloquent model used for ticket authors, agents, and assignees.
    | Defaults to the application's auth provider model.
    |
    */
    'user_model' => null,

    /*
    |--------------------------------------------------------------------------
    | Database Tables
    |--------------------------------------------------------------------------
    */
    'tables' => [
        'prefix' => '',
        'tickets' => 'support_tickets',
        'messages' => 'support_ticket_messages',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    */
    'routes' => [
        'enabled' => true,
        'prefix' => 'support',
        'name_prefix' => 'support.',
        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization Gate
    |--------------------------------------------------------------------------
    |
    | Gate name used to decide whether a user can manage tickets as an agent
    | (assign, change status, add internal notes, view all tickets).
    | Define it in your AppServiceProvider, e.g.:
    |
    |   Gate::define('manage-support-tickets', fn ($user) => $user->is_admin);
    |
    */
    'admin_gate' => 'manage-support-tickets',

    /*
    |--------------------------------------------------------------------------
    | Ticket Numbering
    |--------------------------------------------------------------------------
    */
    'ticket_number' => [
        'prefix' => 'CS-',
        'pad' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    |
    | Override here to relabel, re-icon, reorder or hide the categories shown
    | on the ticket form. Keys MUST be values of the TicketCategory enum
    | (bug, question, billing, feature_request, account, other) because the
    | column is cast to that enum. The ticket form silently saves any other
    | key as `other`, and saving one from Nova throws a ValueError. A new
    | category needs a new enum case, not just a new key here.
    | Icons are Heroicon names rendered through Flux. Labels pass through
    | __(), so translate them in your lang/*.json like any other string.
    |
    */
    'categories' => [
        'bug' => ['label' => 'Bug Report', 'icon' => 'bug-ant'],
        'question' => ['label' => 'Question', 'icon' => 'question-mark-circle'],
        'billing' => ['label' => 'Billing & Payments', 'icon' => 'credit-card'],
        'feature_request' => ['label' => 'Feature Request', 'icon' => 'sparkles'],
        'account' => ['label' => 'Account & Access', 'icon' => 'user-circle'],
        'other' => ['label' => 'Other', 'icon' => 'ellipsis-horizontal'],
    ],

    /*
    |--------------------------------------------------------------------------
    | SLA (in hours) per priority level
    |--------------------------------------------------------------------------
    */
    'sla_hours' => [
        'urgent' => 4,
        'high' => 12,
        'normal' => 48,
        'low' => 120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Mail Notifications
    |--------------------------------------------------------------------------
    */
    'mail' => [
        'from' => [
            'address' => env('SUPPORT_MAIL_FROM_ADDRESS'),
            'name' => env('SUPPORT_MAIL_FROM_NAME'),
        ],
        'admin_recipients' => array_filter(array_map(
            'trim',
            explode(',', (string) env('SUPPORT_ADMIN_RECIPIENTS', ''))
        )),
        'notifications' => [
            'ticket_created' => true,
            'ticket_replied' => true,
            'status_changed' => true,
            'ticket_resolved' => true,
            'ticket_overdue' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Attachments (spatie/laravel-medialibrary)
    |--------------------------------------------------------------------------
    |
    | The UI links attachments through the authenticated `{name_prefix}attachment`
    | route, which checks the ticket and message policies and streams the file
    | from its disk. Any disk works: 'public', a private local disk or S3.
    |
    | `disk` defaults to the private 'local' disk. Never use 'public': files on
    | a public disk can be fetched by anyone who learns their URL, bypassing
    | the ticket policy. A private S3 bucket works too. Changing the disk
    | applies to new uploads only; move existing files and update `media.disk`
    | yourself. Stored file names are a slug of the original name plus an
    | extension taken from the detected content type, never the client's.
    |
    */
    'attachments' => [
        'enabled' => true,
        'disk' => env('CUSTOMER_SUPPORT_ATTACHMENTS_DISK', 'local'),
        'collection' => 'attachments',
        'max_size_kb' => 10240,
        'accepted_mimes' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'application/pdf',
            'text/plain',
            'text/csv',
            'application/zip',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Nova
    |--------------------------------------------------------------------------
    |
    | `register_resources` auto-registers the SupportTicket and
    | SupportTicketMessage resources when laravel/nova is installed.
    | `group` is the sidebar group name. `user_resource` is the Nova resource
    | class used for the Customer / Assignee / Author BelongsTo fields; null
    | falls back to App\Nova\User.
    |
    */
    'nova' => [
        'register_resources' => true,
        'group' => 'Feedback',
        'user_resource' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Page Layout
    |--------------------------------------------------------------------------
    |
    | Blade layout used by the package's Livewire pages. Defaults to the
    | Livewire convention `components.layouts.app`, override here (or via
    | the CUSTOMER_SUPPORT_LAYOUT env var) to match your host application
    | (e.g. `layouts.app` if you use a Blade layout file at
    | `resources/views/layouts/app.blade.php`).
    |
    */
    'layout' => env('CUSTOMER_SUPPORT_LAYOUT', 'components.layouts.app'),
];
