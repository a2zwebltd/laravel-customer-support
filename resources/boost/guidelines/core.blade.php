## Laravel Customer Support (a2zwebltd/laravel-customer-support)

Helpdesk engine: support tickets, threaded replies, internal notes, attachments, SLA, queued mails, Livewire + Flux UI and Nova resources.

@verbatim
- Define the agent gate (`Gate::define('manage-support-tickets', ...)`, name set by `customer-support.admin_gate`). Without it nobody is an agent: agent replies set status Pending instead of AwaitingCustomer, `first_response_at` stays null, and `/support/admin` returns 403 for everyone.
- Create and reply only through `A2ZWeb\CustomerSupport\Actions\CreateTicket` / `ReplyToTicket` (with the `TicketData` / `MessageData` DTOs), `ChangeTicketStatus`, `AssignTicket` and `AddInternalNote`. Never `SupportTicket::create()` directly: that skips the first message, events, status/SLA updates and mails.
- Tickets route by `ticket_number` (e.g. `CS-000042`), not by id: `route('support.show', $ticket)`.
- Category keys must be `TicketCategory` enum values. The form saves unknown config keys as `other`; config only relabels, re-icons or hides.
- Tailwind v4 needs `@source` for `vendor/a2zwebltd/laravel-customer-support/resources/views` and, if views are published, `resources/views/vendor/customer-support`.
- Published views in `resources/views/vendor/customer-support` shadow the package views and `composer update` does not refresh them. Re-sync them after every package upgrade.
- Never put `multiple` on a Livewire file input: the S3 temporary-upload driver rejects it. Use the one-file `attachment` staging property instead.
- Every user-facing string goes through `__()` with English sentences as keys: translate them in the host's `lang/*.json`. Customer mails follow the user model's `HasLocalePreference::preferredLocale()`; agent mails use the app locale.
- Keep `attachments.disk` private (default `local`, or private S3), never `public`. Link files only via `route('support.attachment', ['ticket' => $ticket, 'media' => $media->uuid])` (the route resolves the media UUID), never `$media->getUrl()`.
- Schedule `support:escalate-overdue` hourly. All mails are queued: a queue worker and `SUPPORT_ADMIN_RECIPIENTS` are required.
@endverbatim

For integration details, use the `customer-support-development` skill.
