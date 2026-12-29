<?php

namespace Matscode\PaystackLaravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Matscode\Paystack\Paystack as BasePaystack;
use Matscode\Paystack\Webhook;
use Matscode\PaystackLaravel\Exceptions\InvalidSecretException;
use Matscode\PaystackLaravel\Exceptions\MissingSecretException;
use Matscode\PaystackLaravel\Http\Middleware\VerifyPaystackWebhook;

class PaystackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/paystack.php', 'paystack');

        $this->app->singleton(Paystack::class, function (Application $app) {
            $config = $app['config']['paystack'];

            if (blank($config['secret_key'] ?? null)) {
                throw MissingSecretException::secretKey();
            }

            return new Paystack($config['secret_key'], $config['callback_url'] ?? null);
        });

        $this->app->alias(Paystack::class, BasePaystack::class);
        $this->app->alias(Paystack::class, 'paystack');

        // Not shared: a Webhook holds the request it verified.
        $this->app->bind(Webhook::class, function (Application $app) {
            $config = $app['config']['paystack'];
            $webhook = $config['webhook'] ?? [];
            $legacy = (bool) ($webhook['support_legacy_signature'] ?? false);

            $secrets = $webhook['secret'] ?? [];
            $secrets = is_array($secrets) ? $secrets : explode(',', $secrets);
            $secrets = array_values(array_filter(array_map('trim', $secrets)));

            // The SDK silently ignores these, so every webhook would get a 401.
            foreach ($secrets as $secret) {
                if (! str_starts_with($secret, 'whsec_')) {
                    throw InvalidSecretException::webhookSecret();
                }
            }

            if ($secrets === [] && $legacy && filled($config['secret_key'] ?? null)) {
                $secrets = [$config['secret_key']];
            }

            if ($secrets === []) {
                throw MissingSecretException::webhookSecret();
            }

            return new Webhook($secrets, [
                'toleranceSeconds' => (int) ($webhook['tolerance'] ?? 300),
                'supportLegacySignature' => $legacy,
            ]);
        });
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('paystack.webhook', VerifyPaystackWebhook::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/paystack.php' => config_path('paystack.php'),
            ], ['paystack-config', 'config']);
        }
    }
}
