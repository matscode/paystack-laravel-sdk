<?php

namespace Matscode\PaystackLaravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Matscode\Paystack\Resources\Transaction transaction()
 * @method static \Matscode\Paystack\Resources\Plan plan()
 * @method static \Matscode\Paystack\Resources\Subscription subscription()
 * @method static \Matscode\Paystack\Providers\ResourceContainer miscellaneous()
 *
 * @see \Matscode\PaystackLaravel\Paystack
 */
class Paystack extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'paystack';
    }
}
