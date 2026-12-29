<?php

namespace Matscode\PaystackLaravel\Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Matscode\Paystack\Enums\WebhookEvent;
use Matscode\Paystack\Webhook;
use Matscode\PaystackLaravel\Exceptions\InvalidSecretException;
use Matscode\PaystackLaravel\Exceptions\MissingSecretException;
use Matscode\PaystackLaravel\Tests\TestCase;

class WebhookTest extends TestCase
{
    private const BODY = '{"event":"charge.success","data":{"reference":"ref_123","amount":5000}}';

    protected function defineRoutes($router): void
    {
        Route::post('/paystack/webhook', function (Webhook $webhook) {
            return response()->json([
                'paid' => $webhook->event() === WebhookEvent::CHARGE_SUCCESS->value,
                'reference' => $webhook->data()->reference,
            ]);
        })->middleware('paystack.webhook');
    }

    /** @param array<string, string> $headers */
    private function send(string $body, array $headers): TestResponse
    {
        $server = $this->transformHeadersToServerVars($headers + ['Content-Type' => 'application/json']);

        return $this->call('POST', '/paystack/webhook', [], [], [], $server, $body);
    }

    /** @return array<string, string> */
    private function signature(string $body, string $secret = 'whsec_fake', ?int $time = null): array
    {
        $time ??= time();

        return ['Paystack-Signature' => "t={$time},v1=".hash_hmac('sha512', "{$time}.{$body}", $secret)];
    }

    public function test_a_signed_webhook_reaches_the_controller(): void
    {
        $this->send(self::BODY, $this->signature(self::BODY))
            ->assertOk()
            ->assertExactJson(['paid' => true, 'reference' => 'ref_123']);
    }

    public function test_a_changed_body_is_rejected(): void
    {
        $this->send(str_replace('5000', '1', self::BODY), $this->signature(self::BODY))->assertUnauthorized();
    }

    public function test_a_wrong_secret_or_no_signature_is_rejected(): void
    {
        $this->send(self::BODY, $this->signature(self::BODY, 'whsec_other'))->assertUnauthorized();
        $this->send(self::BODY, [])->assertUnauthorized();
    }

    public function test_an_old_webhook_is_rejected_unless_the_tolerance_allows_it(): void
    {
        $old = $this->signature(self::BODY, time: time() - 600);

        $this->send(self::BODY, $old)->assertUnauthorized();

        config(['paystack.webhook.tolerance' => 900]);
        $this->send(self::BODY, $old)->assertOk();
    }

    public function test_a_signed_payload_without_an_event_is_a_bad_request(): void
    {
        $this->send('{"data":{}}', $this->signature('{"data":{}}'))->assertStatus(400);
    }

    public function test_both_secrets_work_during_rotation(): void
    {
        config(['paystack.webhook.secret' => 'whsec_new, whsec_old']);

        $this->send(self::BODY, $this->signature(self::BODY, 'whsec_new'))->assertOk();
        $this->send(self::BODY, $this->signature(self::BODY, 'whsec_old'))->assertOk();
    }

    public function test_each_webhook_is_checked_with_the_current_config(): void
    {
        $this->send(self::BODY, $this->signature(self::BODY))->assertOk();

        config(['paystack.webhook.secret' => 'whsec_changed']);

        $this->send(self::BODY, $this->signature(self::BODY))->assertUnauthorized();
        $this->send(self::BODY, $this->signature(self::BODY, 'whsec_changed'))->assertOk();
    }

    public function test_the_legacy_signature_only_works_when_turned_on(): void
    {
        $legacy = ['X-Paystack-Signature' => hash_hmac('sha512', self::BODY, 'sk_test_fake')];

        $this->send(self::BODY, $legacy)->assertUnauthorized();

        config(['paystack.webhook.secret' => null, 'paystack.webhook.support_legacy_signature' => true]);
        $this->send(self::BODY, $legacy)->assertOk();
    }

    public function test_a_webhook_secret_without_the_prefix_gives_a_clear_error(): void
    {
        config(['paystack.webhook.secret' => 'whsec_new, sk_test_fake']);

        try {
            $this->app->make(Webhook::class);
            $this->fail('Expected an InvalidSecretException.');
        } catch (InvalidSecretException $e) {
            $this->assertStringContainsString('whsec_', $e->getMessage());
            $this->assertStringNotContainsString('sk_test_fake', $e->getMessage());
        }
    }

    public function test_a_missing_webhook_secret_gives_a_clear_error(): void
    {
        config(['paystack.webhook.secret' => null]);

        $this->expectException(MissingSecretException::class);
        $this->expectExceptionMessage('PAYSTACK_WEBHOOK_SECRET');

        $this->app->make(Webhook::class);
    }
}
