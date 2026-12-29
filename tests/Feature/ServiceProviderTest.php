<?php

namespace Matscode\PaystackLaravel\Tests\Feature;

use BadMethodCallException;
use Matscode\Paystack\Paystack as BasePaystack;
use Matscode\Paystack\Resources\Miscellaneous\Bank;
use Matscode\Paystack\Resources\Miscellaneous\Card;
use Matscode\Paystack\Resources\Miscellaneous\Country;
use Matscode\Paystack\Resources\Plan;
use Matscode\Paystack\Resources\Subscription;
use Matscode\Paystack\Resources\Transaction;
use Matscode\PaystackLaravel\Exceptions\MissingSecretException;
use Matscode\PaystackLaravel\Facades\Paystack as PaystackFacade;
use Matscode\PaystackLaravel\Paystack;
use Matscode\PaystackLaravel\Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_every_way_of_getting_the_sdk_returns_the_same_instance(): void
    {
        $paystack = $this->app->make(Paystack::class);

        $this->assertSame($paystack, paystack());
        $this->assertSame($paystack, $this->app->make('paystack'));
        $this->assertSame($paystack, $this->app->make(BasePaystack::class));
        $this->assertSame($paystack, PaystackFacade::getFacadeRoot());
    }

    public function test_the_facade_and_the_helper_reach_every_resource(): void
    {
        $this->assertInstanceOf(Transaction::class, PaystackFacade::transaction());
        $this->assertInstanceOf(Plan::class, PaystackFacade::plan());
        $this->assertInstanceOf(Subscription::class, PaystackFacade::subscription());
        $this->assertInstanceOf(Bank::class, PaystackFacade::miscellaneous()->bank);
        $this->assertInstanceOf(Card::class, PaystackFacade::miscellaneous()->card);
        $this->assertInstanceOf(Country::class, PaystackFacade::miscellaneous()->country);

        $this->assertInstanceOf(Transaction::class, paystack()->transaction);
        $this->assertInstanceOf(Bank::class, paystack()->miscellaneous->bank);
    }

    public function test_arguments_passed_to_a_resource_are_not_silently_dropped(): void
    {
        $this->expectException(BadMethodCallException::class);

        PaystackFacade::transaction('ref_123');
    }

    public function test_a_missing_secret_key_gives_a_clear_error(): void
    {
        config(['paystack.secret_key' => null]);

        $this->expectException(MissingSecretException::class);
        $this->expectExceptionMessage('PAYSTACK_SECRET_KEY');

        paystack();
    }

    public function test_the_facade_can_be_mocked_in_an_app(): void
    {
        PaystackFacade::shouldReceive('transaction->isSuccessful')->with('ref_123')->andReturn(true);

        $this->assertTrue(PaystackFacade::transaction()->isSuccessful('ref_123'));
    }
}
