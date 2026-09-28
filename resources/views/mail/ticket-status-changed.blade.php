@php $ticketUrl = route(config('customer-support.routes.name_prefix', 'support.').'show', $ticket); @endphp
<x-mail::message>
# {{ __('Status update on your ticket') }}

{!! __('Your ticket **:number — :subject** has been updated.', ['number' => e($ticket->ticket_number), 'subject' => e($ticket->subject)]) !!}

**{{ __('Status') }}:** {{ $previous->label() }} → **{{ $current->label() }}**

<x-mail::button :url="$ticketUrl">
{{ __('View ticket') }}
</x-mail::button>

{{ __('Thanks,') }}<br>
{{ config('app.name') }}
</x-mail::message>
