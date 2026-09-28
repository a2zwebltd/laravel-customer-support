@php $ticketUrl = route(config('customer-support.routes.name_prefix', 'support.').'show', $ticket); @endphp
<x-mail::message>
@if ($forCustomer)
# {{ __('New reply on your ticket') }}

{!! __("We've added a new reply to your ticket **:number — :subject**.", ['number' => e($ticket->ticket_number), 'subject' => e($ticket->subject)]) !!}

> {{ $message->body }}

<x-mail::button :url="$ticketUrl">
{{ __('Open ticket') }}
</x-mail::button>

{{ __('You can reply by visiting the ticket page above.') }}
@else
# {{ __('Customer replied to ticket :number', ['number' => $ticket->ticket_number]) }}

{!! __('**:name** sent a new reply on **:subject**.', ['name' => e($ticket->user?->name ?? $ticket->user?->email ?? __('Customer')), 'subject' => e($ticket->subject)]) !!}

> {{ $message->body }}

<x-mail::button :url="$ticketUrl">
{{ __('View ticket') }}
</x-mail::button>
@endif
</x-mail::message>
