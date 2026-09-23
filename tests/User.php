<?php

namespace Payable\Tests;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Payable\Contracts\Billable;
use Payable\HasBilling;

class User extends Authenticatable implements Billable
{
    use HasBilling;

    protected $guarded = [];

    protected $fillable = ['name', 'email', 'password'];
}
