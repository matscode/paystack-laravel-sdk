<?php

namespace Matscode\PaystackLaravel\Tests;

use Matscode\PaystackLaravel\Facades\Paystack;
use Matscode\PaystackLaravel\PaystackServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [PaystackServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Paystack' => Paystack::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('paystack.secret_key', 'sk_test_fake');
        $app['config']->set('paystack.webhook.secret', 'whsec_fake');
    }
}
