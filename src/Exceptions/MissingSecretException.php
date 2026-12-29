<?php

namespace Matscode\PaystackLaravel\Exceptions;

use RuntimeException;

class MissingSecretException extends RuntimeException
{
    public static function secretKey(): self
    {
        return new self('Your Paystack secret key is missing. Set PAYSTACK_SECRET_KEY in your .env file.');
    }

    public static function webhookSecret(): self
    {
        return new self('Your Paystack webhook secret is missing. Set PAYSTACK_WEBHOOK_SECRET in your .env file.');
    }
}
