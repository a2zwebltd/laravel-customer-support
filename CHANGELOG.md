# Changelog

All notable changes to `a2zwebltd/laravel-customer-support` are documented here.

## v1.3.1

### Changed

- **Ticket lists are ordered by creation date.** `TicketsIndex` now defaults to the new `newest` sort (`created_at` desc), and the agent `TicketsDashboard` orders the same way. A reply no longer moves an old ticket to the top. Sorting by last activity is still available as the `recent` option ("Most recent activity").

### Upgrade notes

- If you published `livewire/tickets-index.blade.php`, add `<flux:select.option value="newest">{{ __('Newest first') }}</flux:select.option>` to the sort select, and translate `Newest first` in your `lang/*.json`.

## v1.3.0

### Security

- **Attachments are private by default.** `attachments.disk` now defaults to the private `local` disk (env `CUSTOMER_SUPPORT_ATTACHMENTS_DISK`) instead of `public`. On a public disk every attachment was reachable at `/storage/{id}/{name}` without the ticket policy. New uploads go to the new disk; existing files keep their `media.disk` and are still served through `support.attachment`. Move them yourself to make them private.
- **Stored file names no longer trust the client.** Attachments are stored as a slug of the original name plus an extension taken from the detected content type (`AttachmentFileName`), so a GIF/HTML polyglot named `x.html` is stored as `x.gif` and can never be served as HTML.

### Upgrade notes

- If you relied on attachments being on `public` (e.g. linking `$media->getUrl()`), set `CUSTOMER_SUPPORT_ATTACHMENTS_DISK=public` temporarily and switch those links to `route('support.attachment', ['ticket' => $ticket, 'media' => $media->uuid])`.

### Fixed

- Boost guideline and skill now link attachments by `$media->uuid`, matching the route since v1.2.1 (they still said `$media->id`).

## v1.2.0

### Added

- **Private attachments.** New authenticated route `GET /support/{ticket}/attachments/{media}` (name `support.attachment`, controller `Http\Controllers\ShowTicketAttachment`). It checks that the file belongs to that ticket or one of its messages, authorises `view` through the existing policies (internal-note files are agent-only) and streams the file from any disk: public, a private local disk or S3. Responses carry `Cache-Control: private, no-store` and `X-Content-Type-Options: nosniff`. Only images, PDFs and plain text open inline; other types download.
- **Translations.** Every user-facing string in the Livewire views, mail views, mail subjects, enum labels (`TicketStatus`, `TicketPriority`, `TicketCategory`, including category labels from config), `SlaTracking::humanLabel()` and the ticket-created flash message goes through `__()`. Keys are full English sentences with `:placeholders`. No lang files ship; translate in your app's `lang/*.json`.
- **Recipient locale.** Customer mails are addressed to the user model instead of the email string, so a `User` implementing `HasLocalePreference` gets the subject and body in `preferredLocale()`. Agent mails keep the app locale.

### Changed

- **Visual change: the teal accent is gone.** The views now use Flux's accent variables (`--color-accent`, `--color-accent-content`, `--color-accent-foreground`) through Tailwind arbitrary values, so the support pages follow the host brand in light and dark mode. Apps that liked the teal look can set `--color-accent` to a teal in their theme.
- Mail buttons link through `route(config('customer-support.routes.name_prefix').'show', $ticket)` instead of a hard-coded `/support/...` URL, so a custom `routes.prefix` reaches the mails.
- The ticket views link attachments through `support.attachment` instead of `$media->getUrl()`.
- The config comment on `attachments.disk` now recommends a private disk for confidential data. The default stays `public` for backwards compatibility.
- A few English strings lost their em dashes while becoming translation keys (e.g. the flash message is now `Ticket :number created. We'll be in touch soon.`).

### Fixed

- The "Highest priority" sort in `TicketsIndex` used MySQL-only `FIELD()`. It now uses a portable `CASE` expression and works on SQLite and Postgres.

### Upgrading

- Published views in `resources/views/vendor/customer-support` shadow these changes. Re-sync them, or at least replace `$media->getUrl()` with the `attachment` route and the `url('/support/...')` mail links with the named route.
- With `routes.enabled` set to `false`, also declare `{name_prefix}attachment` (`/{ticket}/attachments/{media}`) before `{name_prefix}show`.
- Moving to a private disk affects new uploads only. Existing media keep their `disk` column and are still served through the new route.
- Rebuild your frontend assets so Tailwind picks up the new arbitrary-value classes.
