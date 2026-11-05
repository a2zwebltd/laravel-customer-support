<?php

use A2ZWeb\CustomerSupport\Support\AttachmentFileName;
use Illuminate\Http\UploadedFile;

it('builds a safe stored name from the client name and the detected type', function (string $clientName, string $mime, string $expected) {
    expect(AttachmentFileName::for(UploadedFile::fake()->create($clientName, 1, $mime)))->toBe($expected);
})->with([
    ['screenshot.png', 'image/png', 'screenshot.png'],
    ['Q3 Report.PDF', 'application/pdf', 'q3-report.pdf'],
    ['evil.html', 'image/gif', 'evil.gif'],
    ['../../etc/passwd', 'text/plain', 'passwd.txt'],
    ['.htaccess', 'text/plain', 'attachment.txt'],
    ['weird.bin', 'application/x-unknown-thing', 'weird.bin'],
]);
