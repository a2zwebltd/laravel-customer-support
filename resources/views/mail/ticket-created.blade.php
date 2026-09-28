@php $ticketUrl = route(config('customer-support.routes.name_prefix', 'support.').'show', $ticket); @endphp
<x-mail::message>
@if ($forAgent)
# {{ __('New support ticket — :number', ['number' => $ticket->ticket_number]) }}

{!! __('A new support ticket was just submitted by **:name**.', ['name' => e($ticket->user?->name ?? $ticket->user?->email ?? __('a customer'))]) !!}

**{{ __('Subject') }}:** {{ $ticket->subject }}
**{{ __('Category') }}:** {{ $ticket->category->label() }}
**{{ __('Priority') }}:** {{ $ticket->priority->label() }}
**{{ __('SLA due') }}:** {{ optional($ticket->due_at)->format('Y-m-d H:i') ?? '—' }}

> {{ \Illuminate\Support\Str::limit($ticket->description, 600) }}

<x-mail::button :url="$ticketUrl">
{{ __('View ticket') }}
</x-mail::button>

@else
# {{ __('Thanks, we got your ticket') }}

{{ __('Hi :name,', ['name' => $ticket->user?->name ?? '']) }}

{{ __("We've received your support ticket. A member of our team will get back to you as soon as possible.") }}

**{{ __('Ticket number') }}:** {{ $ticket->ticket_number }}
**{{ __('Subject') }}:** {{ $ticket->subject }}
**{{ __('Priority') }}:** {{ $ticket->priority->label() }}

{{ __("Here's a copy of what you sent us:") }}

> {{ \Illuminate\Support\Str::limit($ticket->description, 600) }}

<x-mail::button :url="$ticketUrl">
{{ __('View ticket') }}
</x-mail::button>

{{ __('Thanks for reaching out,') }}<br>
{{ config('app.name') }}
@endif
</x-mail::message>
