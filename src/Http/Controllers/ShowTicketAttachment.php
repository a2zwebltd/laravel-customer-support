<?php

namespace A2ZWeb\CustomerSupport\Http\Controllers;

use A2ZWeb\CustomerSupport\Models\SupportTicket;
use A2ZWeb\CustomerSupport\Models\SupportTicketMessage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a ticket or message attachment to an authorised user from any disk
 * (public, a private local disk or S3), so files never need a public URL.
 */
class ShowTicketAttachment extends Controller
{
    /**
     * Types a browser may render in place. Anything else (HTML, SVG, archives)
     * is forced to download so an uploaded file can never run script here.
     *
     * @var list<string>
     */
    private const INLINE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'text/plain',
    ];

    public function __invoke(Request $request, SupportTicket $ticket, string $media): StreamedResponse
    {
        /** @var class-string<Media> $mediaModel */
        $mediaModel = config('media-library.media_model', Media::class);

        /** @var Media $attachment */
        // Addressed by the media UUID, never the sequential id: the link reveals
        // nothing about how many files other customers have uploaded.
        $attachment = $mediaModel::query()->where('uuid', $media)->firstOrFail();

        if ($attachment->collection_name !== config('customer-support.attachments.collection', 'attachments')) {
            abort(404);
        }

        $owner = $this->resolveOwner($attachment, $ticket);

        Gate::authorize('view', $owner);

        $inline = ! $request->boolean('download')
            && in_array(strtolower((string) $attachment->mime_type), self::INLINE_MIME_TYPES, true);

        $response = $inline
            ? $attachment->toInlineResponse($request)
            : $attachment->toResponse($request);

        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->remove('Pragma');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    /**
     * The ticket itself or one of its messages. Anything else is a 404, so a
     * media id from another ticket or another model never resolves here.
     */
    private function resolveOwner(Media $attachment, SupportTicket $ticket): SupportTicket|SupportTicketMessage
    {
        $model = $attachment->model;

        if ($model instanceof SupportTicket && $model->is($ticket)) {
            return $ticket;
        }

        if ($model instanceof SupportTicketMessage && (int) $model->ticket_id === (int) $ticket->getKey()) {
            $model->setRelation('ticket', $ticket);

            return $model;
        }

        abort(404);
    }
}
