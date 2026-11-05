<?php

namespace A2ZWeb\CustomerSupport\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\Mime\MimeTypes;

/**
 * Builds the stored name of an uploaded attachment.
 *
 * The client's filename is untrusted: a GIF/HTML polyglot named `invoice.html`
 * passes a content-type allowlist, and on a disk served from the app's own
 * origin it would be rendered as HTML. The stored name therefore keeps only a
 * slug of the original basename and takes its extension from the detected
 * content type, so the file is always served as what it actually is.
 */
final class AttachmentFileName
{
    public static function for(UploadedFile $file): string
    {
        $base = Str::limit(
            Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)),
            100,
            ''
        ) ?: 'attachment';

        return $base.'.'.self::extension($file);
    }

    private static function extension(UploadedFile $file): string
    {
        $mime = $file->getMimeType();

        $extension = $mime ? (MimeTypes::getDefault()->getExtensions($mime)[0] ?? null) : null;

        return $extension ?: 'bin';
    }
}
