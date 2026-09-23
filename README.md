# Laravel Customer Support

[![Packagist Version](https://img.shields.io/packagist/v/a2zwebltd/laravel-customer-support.svg)](https://packagist.org/packages/a2zwebltd/laravel-customer-support)
[![Downloads](https://img.shields.io/packagist/dt/a2zwebltd/laravel-customer-support.svg)](https://packagist.org/packages/a2zwebltd/laravel-customer-support)
[![License](https://img.shields.io/packagist/l/a2zwebltd/laravel-customer-support.svg)](LICENSE)

A portable Laravel customer-support / helpdesk engine — tickets with threaded replies, attachments, internal notes, agent assignment, SLA tracking, mail notifications, a Livewire + Flux UI, and Nova admin resources.

Designed to drop into any Laravel app with minimal wiring while remaining fully customisable.

## Screenshots

| Agent dashboard | New ticket |
|---|---|
| ![Agent dashboard](https://raw.githubusercontent.com/a2zwebltd/laravel-customer-support/refs/heads/main/screenshots/agent-dashboard.png) | ![New ticket](https://raw.githubusercontent.com/a2zwebltd/laravel-customer-support/refs/heads/main/screenshots/new-ticket.png) |

| Ticket details | Nova admin |
|---|---|
| ![Ticket details](https://raw.githubusercontent.com/a2zwebltd/laravel-customer-support/refs/heads/main/screenshots/ticket-details.png) | ![Nova details](https://raw.githubusercontent.com/a2zwebltd/laravel-customer-support/refs/heads/main/screenshots/nova-details.png) |

## Requirements

- PHP 8.2+
- Laravel 11 / 12 / 13
- `livewire/livewire` ^3 or ^4 (for the bundled UI)
- `livewire/flux` ^2 (recommended — Blade templates use Flux components)
- `spatie/laravel-medialibrary` ^11 (attachments)
- `laravel/nova` ^5 (optional — auto-registers Nova resources when present)

## Installation

```bash
composer require a2zwebltd/laravel-customer-support
php artisan migrate
php artisan vendor:publish --tag=customer-support-config   # optional
```

Add the trait to your `User` model:

```php
use A2ZWeb\CustomerSupport\Concerns\HasSupportTickets;

class User extends Authenticatable
{
    use HasSupportTickets;
}
```

Define the agent gate in `AppServiceProvider::boot()`:

```php
Gate::define('manage-support-tickets', fn (User $user) => $user->is_admin);
```

Without this gate nobody counts as an agent: agent replies are treated as customer replies (wrong status, no `first_response_at`) and `/support/admin` returns 403 for everyone.

## Features

- Ticket statuses: Open, Pending, In Progress, Awaiting Customer, Resolved, Closed
- Priorities: Low / Normal / High / Urgent — each with configurable SLA hours
- Categories with configurable labels and icons (keys come from the `TicketCategory` enum)
- Threaded replies (`SupportTicketMessage`)
- Internal notes (visible only to agents)
- Attachments via `spatie/laravel-medialibrary` (on tickets and messages)
- Agent assignment with `assigned_to`
- SLA timer (`due_at`) + `EscalateOverdueTickets` console command for cron escalation
- Mail notifications: created / replied / status-changed / resolved (markdown, queueable)
- Domain events: `TicketCreated`, `TicketReplied`, `TicketStatusChanged`, `TicketAssigned`
- Policies on ticket + message resources
- Livewire + Flux UI (teal accent, dark-mode aware)
- Nova resources auto-registered when Nova is installed

## Routes

| Method | URI | Name |
|--------|-----|------|
| GET | `/support` | `support.index` |
| GET | `/support/new` | `support.create` |
| GET | `/support/{ticket}` | `support.show` |
| GET | `/support/admin` | `support.admin.dashboard` |

(Prefix and middleware configurable in `config/customer-support.php`.)

## Configuration

See `config/customer-support.php`. Highlights: `user_model`, `routes`, `admin_gate`, `categories`, `sla_hours`, `mail.admin_recipients`, `attachments`, `nova`, `layout`.

- `categories` keys must be `TicketCategory` enum values (`bug`, `question`, `billing`, `feature_request`, `account`, `other`). You can relabel, re-icon, reorder or remove them. The form saves unknown keys as `other`.
- `nova.register_resources` (default `true`), `nova.group` (default `Feedback`) and `nova.user_resource` (the Nova resource used for customer / assignee / author fields, default `App\Nova\User`).
- `layout` (env `CUSTOMER_SUPPORT_LAYOUT`, default `components.layouts.app`) must name a layout view that exists in your app.

## Styling (Tailwind v4)

The views use literal Tailwind classes with a teal accent. Tailwind v4 does not scan `vendor/`, so add the package views as a source in `resources/css/app.css`, then rebuild:

```css
@source '../../vendor/a2zwebltd/laravel-customer-support/resources/views/**/*.blade.php';
```

To change the accent colour (or anything else), publish the views with `php artisan vendor:publish --tag=customer-support-views`, edit them, and add `@source '../views/vendor/customer-support/**/*.blade.php';`. Published views take precedence over the package's and `composer update` does not refresh them, so re-sync them after upgrading.

> The `theme.accent` config key was removed in v1.1.0. It never reached the views.

## Cron

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('support:escalate-overdue')->hourly();
```

## Testing

```bash
composer test
```

## AI agents (Laravel Boost)

The package ships [Laravel Boost](https://github.com/laravel/boost) resources: a short guideline (`resources/boost/guidelines/core.blade.php`) and the `customer-support-development` skill (`resources/boost/skills/`). They need Boost 2 or newer in the host app:

```bash
composer require laravel/boost --dev
php artisan boost:install            # first time
php artisan boost:update --discover  # already using Boost
```

Select `a2zwebltd/laravel-customer-support` when Boost lists the packages.

---
## Security Vulnerabilities

If you discover a security vulnerability, please report it responsibly through private communication with the maintainers.

---
## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.

## Credits

Developed and maintained by the **A2Z WEB** crew:
* [Dawid Makowski](https://github.com/makowskid)
* Website: [https://a2zweb.co/](https://a2zweb.co/)
* GitHub: [https://github.com/a2zwebltd/](https://github.com/a2zwebltd/)
