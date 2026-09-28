# Changelog

All notable changes to `a2zwebltd/laravel-customer-support` are documented here.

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
