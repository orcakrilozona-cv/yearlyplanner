<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--database' => 'sqlite'])->run();
    }

    protected function jsonPost(string $uri, array $payload): TestResponse
    {
        return $this->postJson($uri, $payload, ['Accept' => 'application/json']);
    }
}
