<?php

namespace App\Services;

use Closure;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Carbon;

/** One automatic email the application will send: what it is, to whom, when, and how to build it. */
final class PlannedEmail
{
    /**
     * @param  list<string>  $recipients
     * @param  Closure(): Mailable  $mailable  a fresh mailable each call
     */
    public function __construct(
        public readonly string $key,
        public readonly string $type,
        public readonly string $about,
        public readonly array $recipients,
        public readonly ?Carbon $sendAt,
        public readonly Closure $mailable,
        public readonly ?string $timing = null,
    ) {}
}
