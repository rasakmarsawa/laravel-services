<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function getCookieFromResponse(TestResponse $response, string $name): ?string
    {
        $cookieHeader = $response->headers->get('Set-Cookie');
        if (! $cookieHeader) {
            return null;
        }

        foreach (explode(',', $cookieHeader) as $cookie) {
            $parts = explode(';', $cookie);
            $nameValue = trim($parts[0]);
            if (str_starts_with($nameValue, $name . '=')) {
                return substr($nameValue, strlen($name) + 1);
            }
        }

        return null;
    }
}
