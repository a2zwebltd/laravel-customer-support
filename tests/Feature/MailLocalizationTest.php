<?php

use A2ZWeb\CustomerSupport\Actions\CreateTicket;
use A2ZWeb\CustomerSupport\DataTransferObjects\TicketData;
use A2ZWeb\CustomerSupport\Enums\TicketCategory;
use A2ZWeb\CustomerSupport\Enums\TicketStatus;
use A2ZWeb\CustomerSupport\Mail\TicketCreatedMail;
use A2ZWeb\CustomerSupport\Mail\TicketOverdueMail;
use A2ZWeb\CustomerSupport\Mail\TicketRepliedMail;
use A2ZWeb\CustomerSupport\Mail\TicketResolvedMail;
use A2ZWeb\CustomerSupport\Mail\TicketStatusChangedMail;
use A2ZWeb\CustomerSupport\Models\SupportTicket;
use A2ZWeb\CustomerSupport\Models\SupportTicketMessage;
use A2ZWeb\CustomerSupport\Tests\LocalizedUser;
use A2ZWeb\CustomerSupport\Tests\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

function createTicketFor(User $user): SupportTicket
{
    return app(CreateTicket::class)->execute(new TicketData(
        userId: $user->id,
        subject: 'Umowa najmu',
        description: 'Proszę o sprawdzenie umowy.',
        category: TicketCategory::Question,
    ));
}

it('queues the customer mail in the locale the user model prefers', function () {
    Mail::fake();
    config()->set('customer-support.user_model', LocalizedUser::class);
    $user = User::factory()->create(['email' => 'klient@example.com']);

    createTicketFor($user);

    Mail::assertQueued(TicketCreatedMail::class, fn (TicketCreatedMail $mail) => $mail->hasTo('klient@example.com') && $mail->locale === 'pl');
    Mail::assertQueued(TicketCreatedMail::class, fn (TicketCreatedMail $mail) => $mail->hasTo('agents@example.com') && $mail->locale === null);
});

it('builds the subject and body inside the recipient locale', function () {
    config()->set('mail.default', 'array');
    config()->set('customer-support.user_model', LocalizedUser::class);
    app('translator')->addLines([
        '*.We received your ticket :number' => 'Otrzymaliśmy Twoje zgłoszenie :number',
        '*.View ticket' => 'Zobacz zgłoszenie',
    ], 'pl');
    $user = User::factory()->create(['email' => 'klient@example.com']);

    $ticket = createTicketFor($user);

    $messages = collect(app('mailer')->getSymfonyTransport()->messages());
    $customerMail = $messages->first(fn ($sent) => $sent->getEnvelope()->getRecipients()[0]->getAddress() === 'klient@example.com')->getOriginalMessage();
    $agentMail = $messages->first(fn ($sent) => $sent->getEnvelope()->getRecipients()[0]->getAddress() === 'agents@example.com')->getOriginalMessage();

    expect($customerMail->getSubject())->toBe('Otrzymaliśmy Twoje zgłoszenie '.$ticket->ticket_number)
        ->and($customerMail->getHtmlBody())->toContain('Zobacz zgłoszenie')
        ->and($agentMail->getSubject())->toStartWith('[New Ticket] '.$ticket->ticket_number)
        ->and(app()->getLocale())->toBe('en');
});

it('links mails through the configured support route prefix', function (string $mail) {
    config()->set('customer-support.routes.prefix', 'app/support');
    config()->set('customer-support.routes.name_prefix', 'app.support.');
    Route::group([
        'prefix' => 'app/support',
        'as' => 'app.support.',
        'middleware' => ['web', 'auth'],
    ], __DIR__.'/../../routes/web.php');
    app('router')->getRoutes()->refreshNameLookups();

    $ticket = SupportTicket::factory()->create();

    $mailable = match ($mail) {
        'created-customer' => new TicketCreatedMail($ticket),
        'created-agent' => new TicketCreatedMail($ticket, forAgent: true),
        'replied' => new TicketRepliedMail($ticket, SupportTicketMessage::factory()->create(['ticket_id' => $ticket->id])),
        'resolved' => new TicketResolvedMail($ticket),
        'status-changed' => new TicketStatusChangedMail($ticket, TicketStatus::Open, TicketStatus::InProgress),
        'overdue' => new TicketOverdueMail($ticket),
    };

    $html = $mailable->render();

    expect($html)->toContain('/app/support/CS-')
        ->and($html)->not->toContain('localhost/support/CS-');
})->with(['created-customer', 'created-agent', 'replied', 'resolved', 'status-changed', 'overdue']);
