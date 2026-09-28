<?php

namespace A2ZWeb\CustomerSupport\Mail;

use A2ZWeb\CustomerSupport\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketCreatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public SupportTicket $ticket, public bool $forAgent = false) {}

    public function envelope(): Envelope
    {
        $subject = $this->forAgent
            ? __('[New Ticket] :number — :subject', ['number' => $this->ticket->ticket_number, 'subject' => $this->ticket->subject])
            : __('We received your ticket :number', ['number' => $this->ticket->ticket_number]);

        return new Envelope(
            subject: $subject,
            from: $this->resolveFrom(),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'customer-support::mail.ticket-created',
            with: [
                'ticket' => $this->ticket,
                'forAgent' => $this->forAgent,
            ],
        );
    }

    private function resolveFrom(): ?Address
    {
        $address = config('customer-support.mail.from.address');
        if (! $address) {
            return null;
        }

        return new Address(
            $address,
            (string) (config('customer-support.mail.from.name') ?? config('app.name'))
        );
    }
}
