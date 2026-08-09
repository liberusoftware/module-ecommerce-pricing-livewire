<?php

namespace Liberu\Ecommerce\Pricing\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Liberu\Ecommerce\Pricing\Livewire\Concerns\PricesForShopper;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The routable page for one product's pricing: the price, the saving, and the
 * ladder.
 *
 * It declares no layout. The application composing this package owns layouts,
 * routes and navigation (LIVEWIRE.md §10), and a package naming a layout view
 * would only install into an application that happens to have one by that name.
 *
 * It is deliberately **not** authenticated. A storefront shows prices to
 * shoppers who have not signed in, and a guest resolves to no customer group,
 * which the resolver answers with group-agnostic lists only — the retail price.
 * Absent identity gets the dearest legitimate price rather than the cheapest,
 * which is the fail-safe direction.
 *
 * It carries the context dimensions only to hand them to its children, and every
 * one of them is locked here for the same reason it is locked there: a page that
 * relaxed the rule on the way through would undo it for everything it composes.
 */
class ProductPricing extends Component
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

    #[Title('Pricing')]
    public function render(): View
    {
        return view('module-ecommerce-pricing::livewire.pages.product-pricing');
    }
}
