<?php

namespace BillKit\Services;

use BillKit\Billables\BillableConfiguration;
use BillKit\BillKit;
use BillKit\Contracts\Services\CatalogService as CatalogServiceContract;
use BillKit\Enums\BillingInterval;
use BillKit\Paddle\PaddleGateway;
use BillKit\Plans\CatalogFinding;
use BillKit\Plans\PlanOffering;
use Illuminate\Support\Arr;
use Laravel\Paddle\Cashier;
use Throwable;

/**
 * Checks the plans BillKit sells against how their prices are set up in
 * Paddle.
 *
 * BillKit relies on each price being what the configuration says it is,
 * and Paddle is where it is set up, by hand, out of BillKit's sight. A
 * regular price carrying a trial gives every customer one; a price that
 * lets the quantity change sells seats that are not billed per seat. This
 * finds those before a customer does.
 */
class CatalogService implements CatalogServiceContract
{
    /**
     * Paddle's answer for each price, fetched once however many plans use it.
     *
     * @var array<string, array<string, mixed>|Throwable>
     */
    protected array $prices = [];

    public function __construct(
        protected PaddleGateway $paddle,
    ) {}

    /**
     * @return array{prices: int, findings: array<int, CatalogFinding>}
     */
    public function audit(): array
    {
        $this->prices = [];

        $findings = [];

        foreach (BillKit::registry()->billables() as $configuration) {
            foreach ($configuration->plans()->offerings() as $offering) {
                array_push($findings, ...$this->checkOffering($configuration, $offering));
            }
        }

        return ['prices' => count($this->prices), 'findings' => $findings];
    }

    /**
     * @return array<int, CatalogFinding>
     */
    protected function checkOffering(BillableConfiguration $configuration, PlanOffering $offering): array
    {
        $findings = $this->checkPrice($configuration, $offering, $offering->priceId, trial: false);

        if ($offering->trialPriceId !== null) {
            array_push($findings, ...$this->checkPrice($configuration, $offering, $offering->trialPriceId, trial: true));
        }

        return $findings;
    }

    /**
     * @return array<int, CatalogFinding>
     */
    protected function checkPrice(BillableConfiguration $configuration, PlanOffering $offering, string $priceId, bool $trial): array
    {
        $key = $offering->interval->value.($trial ? '_trial_id' : '_id');

        $found = function (string $severity, string $message) use ($configuration, $offering, $key, $priceId) {
            return new CatalogFinding($severity, $configuration->type(), $offering->name(), $key, $priceId, $message);
        };

        $price = $this->fetch($priceId);

        if ($price instanceof Throwable) {
            return [$found(CatalogFinding::ERROR, 'could not be read from Paddle: '.$price->getMessage())];
        }

        if (($price['status'] ?? null) !== 'active') {
            return [$found(CatalogFinding::ERROR, 'is archived in Paddle, so it cannot be sold.')];
        }

        $cycle = $price['billing_cycle'] ?? null;

        if (! is_array($cycle)) {
            return [$found(CatalogFinding::ERROR, 'is a one-time price, not a recurring one, so it cannot be a subscription.')];
        }

        $findings = [];

        if (! $this->billsEvery($offering->interval, $cycle)) {
            $findings[] = $found(CatalogFinding::ERROR, sprintf(
                'bills every %s, but it is configured as the %s price.',
                $this->describeCycle($cycle),
                $offering->interval->value,
            ));
        }

        $period = $price['trial_period'] ?? null;

        if (! $trial && is_array($period)) {
            $findings[] = $found(CatalogFinding::ERROR, sprintf(
                'carries a %s trial, so every customer gets one, returning customers included. Remove it, and put the trial on a separate price as %s_trial_id.',
                $this->describeTrial($period),
                $offering->interval->value,
            ));
        }

        if ($trial && ! is_array($period)) {
            $findings[] = $found(CatalogFinding::ERROR, 'has no trial period, so first-time customers get no trial from it.');
        }

        array_push($findings, ...$this->checkQuantity($configuration, $offering, $price, $found));

        if ($trial) {
            $findings = [...$findings, ...$this->checkTrialMatchesRegular($offering, $price, $found)];
        }

        return $findings;
    }

    /**
     * @param  array<string, mixed>  $price
     * @return array<int, CatalogFinding>
     */
    protected function checkQuantity(BillableConfiguration $configuration, PlanOffering $offering, array $price, callable $found): array
    {
        $minimum = (int) Arr::get($price, 'quantity.minimum', 1);
        $maximum = (int) Arr::get($price, 'quantity.maximum', 100);

        if (! $configuration->chargesPerSeat($offering)) {
            return $maximum > 1 ? [$found(CatalogFinding::WARNING, sprintf(
                'lets the customer change the quantity at checkout, up to %d, though the plan is not billed per seat. Set its maximum quantity to 1 in Paddle.',
                $maximum,
            ))] : [];
        }

        $findings = [];

        if ($maximum < $configuration->maxSeats()) {
            $findings[] = $found(CatalogFinding::ERROR, sprintf(
                'allows at most %d, below the %d seats max_seats offers, so larger checkouts fail. Raise its maximum quantity in Paddle, or lower max_seats.',
                $maximum,
                $configuration->maxSeats(),
            ));
        }

        if ($minimum > 1) {
            $findings[] = $found(CatalogFinding::WARNING, sprintf(
                'requires at least %d, so a customer cannot buy a single seat.',
                $minimum,
            ));
        }

        return $findings;
    }

    /**
     * A trial price should be the regular price with a trial on it.
     *
     * @param  array<string, mixed>  $trialPrice
     * @return array<int, CatalogFinding>
     */
    protected function checkTrialMatchesRegular(PlanOffering $offering, array $trialPrice, callable $found): array
    {
        $regular = $this->fetch($offering->priceId);

        if ($regular instanceof Throwable) {
            return [];
        }

        $amount = fn (array $price) => [Arr::get($price, 'unit_price.amount'), Arr::get($price, 'unit_price.currency_code')];

        if ($amount($trialPrice) === $amount($regular)) {
            return [];
        }

        return [$found(CatalogFinding::WARNING, sprintf(
            'costs %s, but the regular %s price costs %s, so customers pay a different amount after their trial.',
            $this->describeAmount($trialPrice),
            $offering->interval->value,
            $this->describeAmount($regular),
        ))];
    }

    /**
     * @return array<string, mixed>|Throwable
     */
    protected function fetch(string $priceId): array|Throwable
    {
        if (! array_key_exists($priceId, $this->prices)) {
            try {
                $this->prices[$priceId] = $this->paddle->price($priceId);
            } catch (Throwable $e) {
                $this->prices[$priceId] = $e;
            }
        }

        return $this->prices[$priceId];
    }

    /**
     * @param  array<string, mixed>  $cycle
     */
    protected function billsEvery(BillingInterval $interval, array $cycle): bool
    {
        $every = [$cycle['interval'] ?? null, (int) ($cycle['frequency'] ?? 0)];

        return match ($interval) {
            BillingInterval::Monthly => $every === ['month', 1],
            BillingInterval::Yearly => $every === ['year', 1] || $every === ['month', 12],
        };
    }

    /**
     * @param  array<string, mixed>  $cycle
     */
    protected function describeCycle(array $cycle): string
    {
        $frequency = (int) ($cycle['frequency'] ?? 1);
        $unit = (string) ($cycle['interval'] ?? 'period');

        return $frequency === 1 ? $unit : "{$frequency} {$unit}s";
    }

    /**
     * @param  array<string, mixed>  $period
     */
    protected function describeTrial(array $period): string
    {
        return (int) ($period['frequency'] ?? 1).'-'.($period['interval'] ?? 'day');
    }

    /**
     * @param  array<string, mixed>  $price
     */
    protected function describeAmount(array $price): string
    {
        $currency = (string) Arr::get($price, 'unit_price.currency_code', 'USD');

        return Cashier::formatAmount((int) Arr::get($price, 'unit_price.amount', 0), $currency);
    }
}
