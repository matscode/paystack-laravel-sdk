# Paystack Laravel SDK

Take [Paystack](https://paystack.com) payments in Laravel. Built on the [Paystack PHP SDK](https://github.com/matscode/paystack-php-sdk).

### [Full documentation](https://paystack-laravel.matsco.de)

- Transactions, plans, subscriptions, banks, cards and countries
- A facade, a `paystack()` helper and dependency injection
- A middleware that verifies webhooks

## Requirements

- PHP 8.1 or newer
- Laravel 10, 11, 12 or 13

## Installation

```bash
composer require matscode/paystack-laravel-sdk
```

```bash
# .env
PAYSTACK_SECRET_KEY=sk_test_xxxxxxxxxxxxxxxxxxxx
PAYSTACK_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxxxxxxxxx
```

## Take a payment

```php
use Matscode\PaystackLaravel\Facades\Paystack;

$response = Paystack::transaction()->initialize([
    'email' => 'customer@example.com',
    'amount' => 500000, // NGN 5,000 in kobo
    'callback_url' => route('payment.callback'),
]);

return redirect()->away($response->data->authorization_url);
```

Amounts are always in the smallest unit, such as kobo or pesewas.

## Confirm it

```php
if (Paystack::transaction()->isSuccessful($reference)) {
    // ...
}
```

## Verify webhooks

```php
Route::post('/paystack/webhook', PaystackWebhookController::class)
    ->middleware('paystack.webhook');
```

See the [webhook guide](https://paystack-laravel.matsco.de/docs/webhooks) for the controller.

## Upgrading

Coming from an earlier version? Read the [upgrade guide](https://paystack-laravel.matsco.de/docs/upgrade). It includes a correction about amounts that may affect what you charge.

## Tests

```bash
composer install
composer test
```

## License

GPL-3.0. See [LICENSE](./LICENSE).
