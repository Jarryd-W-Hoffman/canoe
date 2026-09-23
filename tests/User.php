<?php

namespace Payable\Tests;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Payable\Billable;
use Payable\Contracts\Billable as BillableContract;

class User extends Authenticatable implements BillableContract
{
    use Billable;

    protected $guarded = [];

    protected $fillable = ['name', 'email', 'password'];
}
