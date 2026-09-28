<?php

namespace A2ZWeb\CustomerSupport\Tests;

use Illuminate\Contracts\Translation\HasLocalePreference;

/**
 * A test user that prefers Polish, to check mails follow the recipient locale.
 */
class LocalizedUser extends User implements HasLocalePreference
{
    protected $table = 'users';

    public function preferredLocale(): string
    {
        return 'pl';
    }
}
