<?php

use BillKit\Tests\User;
use Illuminate\Support\Facades\Event;
use Laravel\Paddle\Events\TransactionCompleted;
use Laravel\Paddle\Transaction;

it('clears the pending checkout id when a transaction completes', function () {
    $user = $this->createBillableUser();

    $this->createCustomer($user)->forceFill(['pending_checkout_id' => 'chk_123'])->save();

    $transaction = Transaction::create([
        'billable_type' => User::class,
        'billable_id' => $user->getKey(),
        'paddle_id' => 'txn_1',
        'status' => Transaction::STATUS_COMPLETED,
        'currency' => 'USD',
        'total' => 0,
        'tax' => 0,
        'billed_at' => now(),
    ]);

    Event::dispatch(new TransactionCompleted($user, $transaction, []));

    expect($user->customer->fresh()->pending_checkout_id)->toBeNull();
});
