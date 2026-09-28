{{-- Minimal Flux-free stub so TicketsIndex can render inside the package testbench. --}}
<div>
    <ol>
        @foreach ($tickets as $ticket)
            <li>{{ $ticket->ticket_number }}:{{ $ticket->priority->value }}</li>
        @endforeach
    </ol>
</div>
