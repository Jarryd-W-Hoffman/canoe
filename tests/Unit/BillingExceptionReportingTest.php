<?php

use BillKit\Exceptions\BillingException;
use BillKit\Exceptions\PaddleRequestFailed;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Log;
use Laravel\Paddle\Exceptions\PaddleException;

it('keeps a customer-facing billing failure out of the error log', function () {
    Log::spy();

    app(ExceptionHandler::class)->report(BillingException::alreadySubscribed());

    Log::shouldNotHaveReceived('error');
});

it('reports what Paddle did when a request to it fails', function () {
    Log::spy();

    $cause = new PaddleException('Paddle said no.');

    app(ExceptionHandler::class)->report(new PaddleRequestFailed('We are unable to cancel.', $cause));

    Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(fn ($message, $context) => $message === 'Paddle said no.' && $context['exception'] === $cause);
});

it('keeps the Paddle failure as the previous exception', function () {
    $cause = new PaddleException('Paddle said no.');

    expect((new PaddleRequestFailed('We are unable to cancel.', $cause))->getPrevious())->toBe($cause);
});

it('does not report a failure until it reaches the exception handler', function () {
    Log::spy();

    new PaddleRequestFailed('We are unable to cancel.', new PaddleException('Paddle said no.'));

    Log::shouldNotHaveReceived('error');
});
