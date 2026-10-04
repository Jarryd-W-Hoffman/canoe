<?php

namespace Canoe\Tests;

use Canoe\Contracts\Billable;
use Canoe\HasBilling;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements Billable
{
    use HasBilling;

    protected $guarded = [];

    protected $fillable = ['name', 'email', 'password'];
}
