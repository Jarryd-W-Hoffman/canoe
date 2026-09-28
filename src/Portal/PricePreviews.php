<?php

namespace BillKit\Portal;

use BillKit\Contracts\Billable;
use BillKit\Paddle\PaddleGateway;
use BillKit\Plans\PlanInventory;
use Illuminate\Support\Collection;

/**
 * The localized prices for every plan a billable may subscribe to, looked
 * up in one round trip and then read by price ID.
 *
 * @extends Collection<string, PricePreview>
 */
final class PricePreviews extends Collection
{
    /**
     * Preview every price in the inventory for the given billable.
     */
    public static function fetch(
        PaddleGateway $paddle,
        Billable $billable,
        PlanInventory $inventory,
        ?string $ip = null,
    ): self {
        return new self(
            $paddle->previewPrices($billable, $inventory->priceIds(), $ip)
                ->map(PricePreview::fromPaddle(...))
                ->keyBy(fn (PricePreview $preview) => $preview->priceId)
        );
    }

    public function find(?string $priceId): ?PricePreview
    {
        return $priceId === null ? null : $this->get($priceId);
    }
}
