<?php

use Illuminate\Testing\TestResponse;
use Payable\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

function portalPayload(TestResponse $response): array
{
    preg_match('/window\.Payable = (\{.*?\})\s*;\s*Paddle\.Initialize/s', $response->getContent(), $matches);

    return json_decode($matches[1] ?? 'null', true) ?? [];
}
