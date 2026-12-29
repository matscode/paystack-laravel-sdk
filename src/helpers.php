<?php

use Matscode\PaystackLaravel\Paystack;

if (! function_exists('paystack')) {
    /**
     * Get the Paystack SDK instance from the service container.
     */
    function paystack(): Paystack
    {
        return app(Paystack::class);
    }
}
