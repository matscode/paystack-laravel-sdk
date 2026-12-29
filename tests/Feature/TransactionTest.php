<?php

namespace Matscode\PaystackLaravel\Tests\Feature;

use Matscode\PaystackLaravel\Facades\Paystack as PaystackFacade;
use Matscode\PaystackLaravel\Paystack;
use Matscode\PaystackLaravel\Tests\Fixtures\FakeHttpClient;
use Matscode\PaystackLaravel\Tests\Fixtures\FakePaystack;
use Matscode\PaystackLaravel\Tests\TestCase;

class TransactionTest extends TestCase
{
    private const CREATED = ['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc']];

    private function fakePaystack(FakeHttpClient $client): void
    {
        $this->app->instance(Paystack::class, (new FakePaystack(
            config('paystack.secret_key'),
            config('paystack.callback_url'),
        ))->useClient($client));
    }

    public function test_the_amount_is_sent_exactly_as_given_in_kobo(): void
    {
        $this->fakePaystack($client = new FakeHttpClient(self::CREATED));

        $response = PaystackFacade::transaction()
            ->setEmail('customer@example.com')
            ->setAmount(7500000) // NGN 75,000
            ->initialize();

        $this->assertSame('https://checkout.paystack.com/abc', $response->data->authorization_url);
        $this->assertSame('POST https://api.paystack.co/transaction/initialize/', $client->sentTo());
        $this->assertSame(7500000, $client->sentJson()['amount']);
        $this->assertSame('customer@example.com', $client->sentJson()['email']);
    }

    public function test_the_configured_callback_url_is_the_default(): void
    {
        config(['paystack.callback_url' => 'https://app.test/from-config']);
        $this->fakePaystack($client = new FakeHttpClient(self::CREATED));

        PaystackFacade::transaction()->initialize(['email' => 'a@example.com', 'amount' => 5000]);

        $this->assertSame('https://app.test/from-config', $client->sentJson()['callback_url']);
    }

    public function test_a_callback_url_set_in_code_wins_over_the_config(): void
    {
        config(['paystack.callback_url' => 'https://app.test/from-config']);
        $this->fakePaystack($client = new FakeHttpClient(self::CREATED, self::CREATED));
        $payment = ['email' => 'a@example.com', 'amount' => 5000];

        PaystackFacade::transaction()->setCallbackUrl('https://app.test/fluent')->initialize($payment);
        PaystackFacade::transaction()->initialize($payment + ['callback_url' => 'https://app.test/array']);

        $this->assertSame('https://app.test/fluent', $client->sentJson(0)['callback_url']);
        $this->assertSame('https://app.test/array', $client->sentJson(1)['callback_url']);
    }

    public function test_the_config_reaches_the_real_sdk_instance(): void
    {
        config(['paystack.callback_url' => 'https://app.test/from-config']);

        $callbackUrl = (fn () => $this->callbackUrl)->call(paystack()->transaction);

        $this->assertSame('https://app.test/from-config', $callbackUrl);
    }

    public function test_one_payment_does_not_leak_into_the_next(): void
    {
        $first = PaystackFacade::transaction()->setAmount(5000);
        $second = PaystackFacade::transaction();

        $this->assertNull($second->getAmount());
        $this->assertNotSame($first->getReference(), $second->getReference());
    }

    public function test_is_successful_is_only_true_for_a_paid_transaction(): void
    {
        $this->fakePaystack(new FakeHttpClient(
            ['status' => true, 'data' => ['status' => 'success']],
            ['status' => true, 'data' => ['status' => 'abandoned']],
        ));

        $this->assertTrue(PaystackFacade::transaction()->isSuccessful('ref_paid'));
        $this->assertFalse(PaystackFacade::transaction()->isSuccessful('ref_abandoned'));
    }
}
