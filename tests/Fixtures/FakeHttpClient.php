<?php

namespace Matscode\PaystackLaravel\Tests\Fixtures;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Matscode\Paystack\Utility\HTTP\HTTPClient;

/**
 * Answers from a queue of canned replies, so no test ever reaches Paystack.
 */
class FakeHttpClient extends HTTPClient
{
    /** @var array<int, array{request: \Psr\Http\Message\RequestInterface}> */
    public array $history = [];

    /** @param array<string, mixed> ...$replies */
    public function __construct(array ...$replies)
    {
        $responses = array_map(fn ($reply) => new Response(200, [], json_encode($reply)), $replies);
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        Client::__construct(['base_uri' => 'https://api.paystack.co/', 'handler' => $stack]);
    }

    /** @return array<string, mixed> */
    public function sentJson(int $index = 0): array
    {
        return json_decode((string) $this->history[$index]['request']->getBody(), true);
    }

    public function sentTo(int $index = 0): string
    {
        $request = $this->history[$index]['request'];

        return $request->getMethod().' '.$request->getUri();
    }
}
