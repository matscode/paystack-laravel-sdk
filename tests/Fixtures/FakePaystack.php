<?php

namespace Matscode\PaystackLaravel\Tests\Fixtures;

use Matscode\PaystackLaravel\Paystack;

class FakePaystack extends Paystack
{
    public function useClient(FakeHttpClient $client): static
    {
        $this->HTTPClient = $client;

        return $this;
    }
}
