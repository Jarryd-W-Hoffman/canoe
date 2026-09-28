<?php

namespace BillKit\Billables;

use BillKit\Contracts\Billable;
use BillKit\Plans\PlanInventory;
use BillKit\Plans\PlanOffering;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * How one type of model is billed: the plans it may buy, how a request
 * finds it, and who is allowed to reach it.
 *
 * The configuration file supplies the defaults; an application refines
 * them at runtime from its own service provider.
 */
class BillableConfiguration
{
    /**
     * Resolves the billable a request is acting on.
     *
     * @var (callable(Request): ?Billable)|null
     */
    protected $resolver;

    /**
     * Determines whether a request may reach a given billable.
     *
     * @var (callable(Request, Billable): bool)|null
     */
    protected $authorize;

    /**
     * Vetoes a plan the billable should not be allowed onto.
     *
     * @var (callable(Billable, PlanOffering): void)|null
     */
    protected $planEligibility;

    /**
     * The label used when billing per seat.
     */
    protected string $seatName;

    /**
     * Whether plans are billed per seat.
     */
    protected bool $chargePerSeat;

    /**
     * The most seats a subscription may be billed for.
     */
    protected int $maxSeats;

    /**
     * Whether the plans' free trials are offered at all.
     */
    protected bool $allowTrials;

    /**
     * Where the portal sends a customer when they are done.
     */
    protected ?string $dashboardUrl;

    /**
     * @param  string  $type  The billable type key, such as "user" or "team".
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $configuration
     */
    public function __construct(
        protected string $type,
        protected string $model,
        protected PlanInventory $plans,
        array $configuration = [],
    ) {
        $this->resolver = $configuration['resolver'] ?? null;
        $this->authorize = $configuration['authorize'] ?? null;
        $this->planEligibility = $configuration['check_plan_eligibility'] ?? null;
        $this->seatName = $configuration['seat_name'] ?? 'seat';
        $this->chargePerSeat = (bool) ($configuration['charge_per_seat'] ?? false);
        $this->maxSeats = max(1, (int) ($configuration['max_seats'] ?? 100));
        $this->allowTrials = (bool) ($configuration['allow_trials'] ?? true);
        $this->dashboardUrl = $configuration['dashboard_url'] ?? null;
    }

    /**
     * The billable type key, such as "user" or "team".
     */
    public function type(): string
    {
        return $this->type;
    }

    /**
     * The Eloquent model this configuration bills.
     *
     * @return class-string<Model>
     */
    public function model(): string
    {
        return $this->model;
    }

    /**
     * The plans this billable may subscribe to.
     */
    public function plans(): PlanInventory
    {
        return $this->plans;
    }

    /**
     * The label used when billing per seat.
     */
    public function seatName(): string
    {
        return $this->seatName;
    }

    /**
     * Determine if plans are billed per seat.
     */
    public function chargePerSeat(): bool
    {
        return $this->chargePerSeat;
    }

    /**
     * Determine if the given offering is billed per seat.
     *
     * A plan may say so itself, with per_seat, so one billable can sell a
     * flat plan beside per-seat ones; a plan that does not say follows the
     * billable's charge_per_seat. Without an offering, that default.
     */
    public function chargesPerSeat(?PlanOffering $offering = null): bool
    {
        return $offering?->plan->perSeat ?? $this->chargePerSeat;
    }

    /**
     * The most seats a subscription may be billed for.
     *
     * Paddle caps the quantity of each price too, at 100 unless the price
     * says otherwise, so raising this means raising it there as well.
     */
    public function maxSeats(): int
    {
        return $this->maxSeats;
    }

    /**
     * Determine if the plans' free trials are offered to this billable.
     *
     * Switching them off withholds every trial price, so each checkout
     * bills from the first day whatever trial prices the plans name.
     */
    public function allowsTrials(): bool
    {
        return $this->allowTrials;
    }

    /**
     * Where the portal sends a customer when they are done with billing.
     */
    public function dashboardUrl(): string
    {
        return $this->dashboardUrl ?? config('billkit.dashboard_url') ?? '/dashboard';
    }

    /**
     * Resolve the billable from a request using the given callback.
     */
    public function resolveUsing(callable $resolver): static
    {
        $this->resolver = $resolver;

        return $this;
    }

    /**
     * The billable the given request is acting on.
     *
     * Without a configured resolver the billable is the authenticated user,
     * which is what an application billing its users wants — but only when
     * the user is this billable's model. A Team configured without a
     * resolver must resolve to nothing, not to the user acting for it.
     */
    public function resolve(Request $request): ?Billable
    {
        if ($this->resolver) {
            return ($this->resolver)($request);
        }

        $user = $request->user();

        return $user instanceof Billable && $user instanceof $this->model ? $user : null;
    }

    /**
     * Authorize access to a billable using the given callback.
     */
    public function authorizeUsing(callable $authorize): static
    {
        $this->authorize = $authorize;

        return $this;
    }

    /**
     * Determine if the given request may reach the given billable.
     *
     * Without an explicit callback a request may only reach the billable
     * its own resolver returns, so a billable configured without one never
     * exposes another customer's billing details.
     */
    public function canAccess(Request $request, Billable $billable): bool
    {
        if ($this->authorize) {
            return (bool) ($this->authorize)($request, $billable);
        }

        $resolved = $this->resolve($request);

        return $resolved
            && $resolved::class === $billable::class
            && $resolved->getKey() === $billable->getKey();
    }

    /**
     * Veto plans the billable should not be allowed onto.
     */
    public function checkPlanEligibility(callable $callback): static
    {
        $this->planEligibility = $callback;

        return $this;
    }

    /**
     * Assert that the billable may move onto the given offering.
     *
     * @throws ValidationException
     */
    public function validatePlanEligibility(Billable $billable, PlanOffering $offering): void
    {
        if ($this->planEligibility) {
            ($this->planEligibility)($billable, $offering);
        }
    }
}
