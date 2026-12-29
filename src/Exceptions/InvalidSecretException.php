<?php

namespace Matscode\PaystackLaravel\Exceptions;

use RuntimeException;

class InvalidSecretException extends RuntimeException
{
    public static function webhookSecret(): self
    {
        return new self('Your Paystack webhook secret is not valid. Every secret in PAYSTACK_WEBHOOK_SECRET must start with whsec_.');
    }
}
