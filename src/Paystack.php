<?php

namespace Matscode\PaystackLaravel;

use BadMethodCallException;
use Matscode\Paystack\Paystack as BasePaystack;
use Matscode\Paystack\Providers\ResourceContainer;
use Matscode\Paystack\Resources\BaseResource;
use Matscode\Paystack\Resources\Transaction;

class Paystack extends BasePaystack
{
    public function __construct(string $secretKey, ?string $callbackUrl = null)
    {
        parent::__construct($secretKey);

        $this->callbackUrl = $callbackUrl;
    }

    /**
     * @return BaseResource|ResourceContainer
     */
    public function __get(string $name)
    {
        $resource = parent::__get($name);

        // Only a default: setCallbackUrl() and the 'callback_url' key still win.
        if ($resource instanceof Transaction && $this->callbackUrl) {
            $resource->setCallbackUrl($this->callbackUrl);
        }

        return $resource;
    }

    /**
     * Laravel facades can only call methods, so transaction() returns the
     * same thing as the transaction property.
     *
     * @param  array<int, mixed>  $arguments
     * @return BaseResource|ResourceContainer
     */
    public function __call(string $method, array $arguments)
    {
        if ($arguments !== []) {
            throw new BadMethodCallException(
                "Paystack resources take no arguments. Call {$method}() and then a method on it."
            );
        }

        return $this->{$method};
    }
}
