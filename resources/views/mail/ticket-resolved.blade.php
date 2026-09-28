@php $ticketUrl = route(config('customer-support.routes.name_prefix', 'support.').'show', $ticket); @endphp
<x-mail::message>
# {{ __('Your ticket has been resolved') }}

{!! __("We've marked **:number — :subject** as resolved. We hope we were able to help.", ['number' => e($ticket->ticket_number), 'subject' => e($ticket->subject)]) !!}

{{ __("If you still need anything, just reply on the ticket page and we'll re-open it for you.") }}

<x-mail::button :url="$ticketUrl">
{{ __('Review the ticket') }}
</x-mail::button>

{{ __('Thanks for working with us,') }}<br>
{{ config('app.name') }}
</x-mail::message>
