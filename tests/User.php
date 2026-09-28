<?php

namespace BillKit\Tests;

use BillKit\Contracts\Billable;
use BillKit\HasBilling;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements Billable
{
    use HasBilling;

    protected $guarded = [];

    protected $fillable = ['name', 'email', 'password'];
}
