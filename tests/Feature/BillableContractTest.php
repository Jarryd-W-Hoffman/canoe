<?php

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Payable\Billable;
use Payable\Billables\BillableRegistry;
use Payable\Contracts\Billable as BillableContract;

/** A billable that also opts into Laravel's email verification. */
class VerifiedUser extends Authenticatable implements BillableContract, MustVerifyEmail
{
    use Billable;
    use Illuminate\Auth\MustVerifyEmail;

    protected $table = 'users';

    protected $guarded = [];
}

/** A model carrying the behaviour but not declaring the contract. */
class UndeclaredUser extends Model
{
    use Billable;

    protected $table = 'users';
}

/** A model that is not billable at all. */
class PlainUser extends Model
{
    protected $table = 'users';
}

it('lets a billable implement other interfaces alongside the contract', function () {
    $user = new VerifiedUser;

    expect($user)->toBeInstanceOf(BillableContract::class)
        ->and($user)->toBeInstanceOf(MustVerifyEmail::class)
        ->and($user->seatName())->toBe('seat');
});

it('tells a model that has the trait to declare the interface', function () {
    config()->set('payable.billables.user.model', UndeclaredUser::class);

    expect(fn () => new BillableRegistry)
        ->toThrow(RuntimeException::class, 'only needs to declare the interface');
});

it('tells a model without the trait to add it', function () {
    config()->set('payable.billables.user.model', PlainUser::class);

    expect(fn () => new BillableRegistry)
        ->toThrow(RuntimeException::class, 'Add the [Payable\Billable] trait');
});
