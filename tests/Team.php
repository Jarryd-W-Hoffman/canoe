<?php

namespace Payable\Tests;

use Illuminate\Database\Eloquent\Model;
use Payable\Billable;

class Team extends Model
{
    use Billable;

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
