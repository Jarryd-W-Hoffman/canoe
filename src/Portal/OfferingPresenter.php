<?php

namespace Payable\Portal;

use Payable\Plans\PlanOffering;

/**
 * Renders a plan offering as the card the portal draws.
 */
class OfferingPresenter
{
    public function __construct(
        protected PricePreviews $prices,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(PlanOffering $offering): array
    {
        $preview = $this->prices->find($offering->priceId);

        return [
            'name' => $offering->name(),
            'interval' => $offering->interval->value,
            'shortDescription' => $offering->shortDescription(),
            'features' => $offering->features()->available()->labels(),
            'unavailableFeatures' => $offering->features()->unavailable()->labels(),
            'incentive' => $offering->incentive(),
            'trial' => $preview?->trial,
            'options' => $offering->options(),
            'price' => $preview?->formattedTotal,
            'rawTotal' => $preview?->rawTotal,
            'currency' => $preview?->currency,
        ];
    }
}
