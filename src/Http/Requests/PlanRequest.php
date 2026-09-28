<?php

namespace BillKit\Http\Requests;

use BillKit\BillKit;
use BillKit\Contracts\Billable;
use BillKit\Contracts\Services\BillableResolver;
use BillKit\Enums\BillingInterval;
use BillKit\Plans\PlanOffering;
use BillKit\Plans\ValidPlan;
use Illuminate\Foundation\Http\FormRequest;
use LogicException;

/**
 * A request naming the plan, interval and seat count a customer wants.
 *
 * Resolving the billable is part of validating the request: the plan rule
 * can only tell whether a plan exists once it knows whose inventory to
 * look in.
 */
abstract class PlanRequest extends FormRequest
{
    protected ?Billable $billable = null;

    protected ?ValidPlan $rule = null;

    /**
     * The billable this request is subscribing or changing.
     */
    public function billable(): Billable
    {
        return $this->billable ??= $this->container
            ->make(BillableResolver::class)
            ->resolve($this);
    }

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
            'seats' => ['nullable', 'integer', 'min:1', 'max:'.$this->maxSeats()],
        ];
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
