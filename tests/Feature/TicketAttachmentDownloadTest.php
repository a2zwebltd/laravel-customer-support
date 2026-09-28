<?php

use A2ZWeb\CustomerSupport\Actions\AddInternalNote;
use A2ZWeb\CustomerSupport\Actions\CreateTicket;
use A2ZWeb\CustomerSupport\DataTransferObjects\TicketData;
use A2ZWeb\CustomerSupport\Enums\TicketCategory;
use A2ZWeb\CustomerSupport\Models\SupportTicket;
use A2ZWeb\CustomerSupport\Tests\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Confidential attachments live on a private disk.
    Storage::fake('local');
    config()->set('customer-support.attachments.disk', 'local');
    Mail::fake();
});

function ticketWithAttachment(User $owner, string $contents = 'confidential contents'): SupportTicket
{
    return app(CreateTicket::class)->execute(new TicketData(
        userId: $owner->id,
        subject: 'Contract review',
        description: 'Please see the attached file.',
        category: TicketCategory::Question,
        attachments: [UploadedFile::fake()->createWithContent('contract.txt', $contents)],
    ));
}

function firstAttachment(SupportTicket $ticket): Media
{
    return $ticket->messages()->first()->getFirstMedia('attachments');
}

function attachmentUrl(SupportTicket $ticket, Media $media): string
{
    return route('support.attachment', ['ticket' => $ticket, 'media' => $media->getKey()]);
}

it('streams the attachment from a private disk to the ticket owner', function () {
    $owner = User::factory()->create();
    $ticket = ticketWithAttachment($owner);
    $media = firstAttachment($ticket);

    expect($media->disk)->toBe('local');

    $response = actingAs($owner)->get(attachmentUrl($ticket, $media));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->streamedContent())->toBe('confidential contents')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline');
});

it('forbids another customer from downloading the attachment', function () {
    $ticket = ticketWithAttachment(User::factory()->create());

    actingAs(User::factory()->create())
        ->get(attachmentUrl($ticket, firstAttachment($ticket)))
        ->assertForbidden();
});

it('lets an agent download any ticket attachment', function () {
    $ticket = ticketWithAttachment(User::factory()->create());

    actingAs(User::factory()->admin()->create())
        ->get(attachmentUrl($ticket, firstAttachment($ticket)))
        ->assertOk();
});

it('hides internal-note attachments from the customer but not from agents', function () {
    $owner = User::factory()->create();
    $agent = User::factory()->admin()->create();
    $ticket = ticketWithAttachment($owner);

    $note = app(AddInternalNote::class)->execute(
        $ticket->id,
        $agent->id,
        'Internal assessment attached.',
        [UploadedFile::fake()->createWithContent('assessment.txt', 'agents only')],
    );
    $media = $note->getFirstMedia('attachments');

    actingAs($owner)->get(attachmentUrl($ticket, $media))->assertForbidden();
    actingAs($agent)->get(attachmentUrl($ticket, $media))->assertOk();
});

it('refuses media that belongs to another ticket', function () {
    $owner = User::factory()->create();
    $ticket = ticketWithAttachment($owner);
    $otherTicket = ticketWithAttachment($owner, 'other ticket');

    // The owner may see both tickets, but the pair must still match.
    actingAs($owner)
        ->get(attachmentUrl($ticket, firstAttachment($otherTicket)))
        ->assertNotFound();

    actingAs(User::factory()->admin()->create())
        ->get(attachmentUrl($ticket, firstAttachment($otherTicket)))
        ->assertNotFound();
});

it('forces a download for types a browser could execute', function () {
    config()->set('customer-support.attachments.accepted_mimes', ['text/html']);
    $owner = User::factory()->create();
    $ticket = app(CreateTicket::class)->execute(new TicketData(
        userId: $owner->id,
        subject: 'Exported page',
        description: 'An HTML export of the page.',
        category: TicketCategory::Other,
        attachments: [UploadedFile::fake()->createWithContent('page.html', '<script>alert(1)</script>')],
    ));

    $response = actingAs($owner)->get(attachmentUrl($ticket, firstAttachment($ticket)));

    $response->assertOk();
    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment');
});

it('requires authentication', function () {
    $ticket = ticketWithAttachment(User::factory()->create());

    getJson(attachmentUrl($ticket, firstAttachment($ticket)))->assertUnauthorized();
});
