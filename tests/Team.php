<?php

namespace Payable\Tests;

use Illuminate\Database\Eloquent\Model;
use Payable\Contracts\Billable;
use Payable\HasBilling;

class Team extends Model implements Billable
{
    use HasBilling;

    protected $guarded = [];

    protected $fillable = ['name', 'owner_id'];

    public function paddleName(): string
    {
        return $this->name;
    }

    public function paddleEmail(): string
    {
        return str($this->name)->slug().'@example.com';
    }
}
