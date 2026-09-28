<?php

namespace BillKit\Tests;

use BillKit\Contracts\Billable;
use BillKit\HasBilling;
use Illuminate\Database\Eloquent\Model;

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
