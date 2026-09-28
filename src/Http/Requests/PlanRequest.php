<?php

namespace BillKit\Http\Requests;

use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Enums\BillingInterval;
use BillKit\Exceptions\BillingException;
use BillKit\Plans\PlanOffering;
use BillKit\Plans\ValidPlan;
use LogicException;

/**
 * A request naming the plan, interval and seat count a customer wants.
 *
 * Resolving the billable is part of validating the request: the plan rule
 * can only tell whether a plan exists once it knows whose inventory to
 * look in.
 */
abstract class PlanRequest extends BillableRequest
{
    protected ?ValidPlan $rule = null;

    /**
     * The interval to assume when the request does not name a valid one.
     */
    protected function defaultInterval(): BillingInterval
    {
        return BillingInterval::Monthly;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $this->rule = new ValidPlan($this->billable(), $this->billingInterval());

        return [
            'plan' => ['required', 'string', $this->rule],
            'interval' => ['required', BillingInterval::rule()],
            'seats' => $this->billedPerSeat()
                ? ['nullable', 'integer', 'min:1', 'max:'.$this->maxSeats()]
                // Not billed per seat: every subscription is for one.
                : ['nullable', 'integer', 'in:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'seats.in' => BillingException::seatsNotOffered()->getMessage(),
        ];
    }

    /**
     * Determine if the plan the request asks for is billed per seat.
     *
     * The rules are built before the plan is validated, so it is looked up
     * here; an unknown plan falls back to the billable's default, and fails
     * validation on its own account.
     */
    protected function billedPerSeat(): bool
    {
        $configuration = BillKit::configurationFor($this->billable());

        $name = $this->input('plan');

        $offering = is_string($name) ? $configuration?->plans()->find($this->billingInterval(), $name) : null;

        return (bool) $configuration?->chargesPerSeat($offering);
    }

    /**
     * The most seats the billable may be billed for.
     */
    protected function maxSeats(): int
    {
        return BillKit::configurationFor($this->billable())?->maxSeats() ?? 100;
    }

    /**
     * The interval the request asks for.
     */
    public function billingInterval(): BillingInterval
    {
        return BillingInterval::parse($this->input('interval'), $this->defaultInterval());
    }

    /**
     * The offering the validated plan name resolved to.
     */
    public function offering(): PlanOffering
    {
        return $this->rule?->offering()
            ?? throw new LogicException('The plan is only known once the request has been validated.');
    }

    /**
     * The requested seat count, or null when the request does not set one.
     */
    public function seats(): ?int
    {
        return $this->filled('seats') ? max(1, (int) $this->input('seats')) : null;
    }
}
