<?php

namespace BillKit\Http\Requests;

/**
 * A request recording the checkout a customer has just completed.
 */
class PendingCheckoutRequest extends BillableRequest
{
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
