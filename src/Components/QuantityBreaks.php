<?php

namespace Liberu\Ecommerce\Pricing\Livewire\Components;

use Illuminate\Contracts\View\View;
use Liberu\Ecommerce\Pricing\Livewire\Concerns\PricesForShopper;
use Liberu\Ecommerce\Pricing\Queries\PriceListQuery;
use Liberu\Ecommerce\Pricing\Values\ResolvedPrice;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The "buy 10, pay £3.50 each" ladder for one product.
 *
 * ## Why each rung is resolved rather than read
 *
 * The obvious implementation lists the tiers of a price list and prints their
 * amounts. It is also wrong, and wrong in the direction that matters: a tier row
 * is what *one list* charges at that quantity, and the list that wins at ten may
 * not be the list that wins at one. A promotional list with a flat price can
 * undercut the base list's tier-10 rung, and a table built from rows alone would
 * quote the shopper a worse price than the checkout will actually give them.
 *
 * So the floors come from the read layer — the tiers of the list that prices
 * this shopper at a single unit — and every rung's *amount* is then resolved
 * through the same contract the price display uses. The table therefore never
 * quotes a number the resolver would not.
 *
 * Its known limit is the other direction: a tier that exists only in a list that
 * does not win at one unit contributes no floor, so a ladder can be shorter than
 * the set of prices actually reachable. Reading every candidate list's floors
 * would need a query the domain does not expose, and a ladder that is short is a
 * ladder that under-promises.
 */
class QuantityBreaks extends Component
{
    use PricesForShopper;

    #[Locked]
    public int $productId;

    public function mount(
        int $productId,
        ?int $channelId = null,
        ?string $currency = null,
        ?string $market = null,
        ?int $taxRateBasisPoints = null,
    ): void {
        $this->productId = $productId;

        $this->bindContext($channelId, $currency, $market, $taxRateBasisPoints, 1);
    }

    /**
     * One resolved price per reachable quantity floor, cheapest floor first.
     *
     * @return list<ResolvedPrice>
     */
    #[Computed]
    public function breaks(): array
    {
        $context = $this->contextFor($this->productId);
        $base = $this->resolver()->resolve($context->forQuantity(1));

        if ($base === null) {
            return [];
        }

        $floors = [];

        foreach (app(PriceListQuery::class)->tiersFor($base->priceListId, $this->productId) as $tier) {
            $floors[$tier->minQuantity] = $tier->minQuantity;
        }

        ksort($floors);

        $breaks = [];

        // ponytail: one resolve per rung. A break table is a handful of rows, and
        // correctness per rung is the point of it; batch through `resolveMany`
        // if a listing page is ever asked to render many of these at once.
        foreach ($floors as $floor) {
            $price = $this->resolver()->resolve($context->forQuantity($floor));

            if ($price !== null) {
                $breaks[] = $price;
            }
        }

        return $breaks;
    }

    public function render(): View
    {
        return view('module-ecommerce-pricing::livewire.quantity-breaks');
    }
}
