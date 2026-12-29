<?php

namespace Matscode\PaystackLaravel\Http\Middleware;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Matscode\Paystack\Exceptions\InvalidSignatureException;
use Matscode\Paystack\Exceptions\InvalidWebhookPayloadException;
use Matscode\Paystack\Exceptions\JsonException;
use Matscode\Paystack\Webhook;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaystackWebhook
{
    public function __construct(private Container $container)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        // Drop the last verified webhook, so this one is checked with the current config.
        $this->container->forgetInstance(Webhook::class);

        $webhook = $this->container->make(Webhook::class);

        try {
            $webhook->handleRequest($request->getContent(), $request->headers->all());
        } catch (InvalidSignatureException) {
            return new JsonResponse(['message' => 'Invalid webhook signature.'], 401);
        } catch (InvalidWebhookPayloadException|JsonException) {
            return new JsonResponse(['message' => 'Invalid webhook payload.'], 400);
        }

        // Lets the controller type-hint Webhook and receive the verified one.
        $this->container->instance(Webhook::class, $webhook);

        return $next($request);
    }
}
