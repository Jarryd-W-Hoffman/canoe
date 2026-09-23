<?php

namespace Payable\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Payable\Contracts\Billable;
use Payable\Contracts\Services\BillableResolver;

/**
 * A request recording the checkout a customer has just completed.
 */
class PendingCheckoutRequest extends FormRequest
{
    protected ?Billable $billable = null;

    public function billable(): Billable
    {
        return $this->billable ??= $this->container
            ->make(BillableResolver::class)
            ->resolve($this);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'checkout_id' => ['required', 'string'],
        ];
    }

    public function checkoutId(): string
    {
        return $this->string('checkout_id')->toString();
    }
}
