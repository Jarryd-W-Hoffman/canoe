<?php

namespace BillKit\Portal;

use BillKit\Plans\PlanOffering;

/**
 * Renders a plan offering as the card the portal draws.
 *
 * A card advertises the trial the customer would actually get at checkout:
 * the trial price's trial for a customer entitled to one, and otherwise
 * whatever the regular price carries — which is nothing, unless the price
 * in Paddle has a trial of its own that it should not.
 */
class OfferingPresenter
{
    public function __construct(
        protected PricePreviews $prices,
        protected bool $withTrial = false,
        protected bool $perSeatByDefault = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(PlanOffering $offering): array
    {
        $preview = $this->prices->find($offering->priceId);

        $checkout = $this->prices->find($offering->checkoutPriceId($this->withTrial)) ?? $preview;

        return [
            'name' => $offering->name(),
            'interval' => $offering->interval->value,
            'shortDescription' => $offering->shortDescription(),
            'features' => $offering->features()->available()->labels(),
            'unavailableFeatures' => $offering->features()->unavailable()->labels(),
            'incentive' => $offering->incentive(),
            'trial' => $checkout?->trial,
            'options' => $offering->options(),
            'perSeat' => $offering->plan->perSeat ?? $this->perSeatByDefault,
            'price' => $preview?->formattedTotal,
            'rawTotal' => $preview?->rawTotal,
            'currency' => $preview?->currency,
        ];
    }
}
