<?php

namespace Payable\Tests;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Payable\Billable;

class User extends Authenticatable
{
    use Billable;

    protected $guarded = [];

    protected $fillable = ['name', 'email', 'password'];
}
