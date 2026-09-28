<?php

namespace BillKit\Http\Requests;

use BillKit\BillKit;
use BillKit\Enums\CancellationTiming;
use Illuminate\Validation\Rule;

/**
 * A request to cancel a subscription, and when it should take effect.
 *
 * The timing is validated against the configured policy here as well as
 * in the service, so a customer asking for an option the portal does not
 * offer is turned away as a bad request rather than a billing failure.
 */
class CancelSubscriptionRequest extends BillableRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'timing' => ['nullable', Rule::in(BillKit::cancellationPolicy()->values())],
        ];
    }

    /**
     * When the customer wants the cancellation to take effect.
     */
    public function timing(): CancellationTiming
    {
        return CancellationTiming::parse(
            $this->input('timing'),
            BillKit::cancellationPolicy()->default(),
        );
    }
}
