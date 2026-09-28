@php $ticketUrl = route(config('customer-support.routes.name_prefix', 'support.').'show', $ticket); @endphp
<x-mail::message>
# {{ __('Ticket overdue — needs attention') }}

{!! __('Ticket **:number — :subject** is past its SLA and is still open.', ['number' => e($ticket->ticket_number), 'subject' => e($ticket->subject)]) !!}

- **{{ __('Status') }}:** {{ $ticket->status->label() }}
- **{{ __('Priority') }}:** {{ $ticket->priority->label() }}
- **{{ __('Due') }}:** {{ $ticket->due_at?->toDayDateTimeString() }} ({{ $ticket->due_at?->diffForHumans() }})

<x-mail::button :url="$ticketUrl">
{{ __('View ticket') }}
</x-mail::button>

{{ __('Thanks,') }}<br>
{{ config('app.name') }}
</x-mail::message>
