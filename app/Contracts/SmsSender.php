<?php

namespace App\Contracts;

interface SmsSender
{
    /** Send one SMS. $phone is 2547XXXXXXXX. Returns the provider's message id, if any. */
    public function send(string $phone, string $message, ?int $accountId = null, ?string $template = null): ?string;
}
