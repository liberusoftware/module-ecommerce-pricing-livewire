<?php

namespace Liberu\Ecommerce\Pricing\Livewire\Components;

use Illuminate\Contracts\View\View;
use Liberu\Ecommerce\Pricing\Livewire\Concerns\PricesForShopper;
use Liberu\Ecommerce\Pricing\Values\ResolvedPrice;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Prices for a whole listing page, in two queries.
 *
 * A category page that mounts one {@see PriceDisplay} per tile asks the resolver
 * fifty separate questions and pays fifty round trips for it. The domain built
 * `resolveMany()` precisely to stop that, and this is the component that honours
 * it: one context, many product ids, two queries however long the list is.
 *
 * Products nothing prices are **absent** from the result rather than present
 * with null — the contract's own choice — so the view renders the unpriced
 * sentence per tile by asking whether the key is there, and a row can never come
 * out blank because somebody forgot a null check.
 */
class PriceGrid extends Component
{
    use PricesForShopper;

    /**
     * The products to price, chosen by the page.
     *
     * Locked: an id list that arrived from the browser is a shopper choosing
     * which rows exist, and — worse in this package — a shopper who can grow it
     * unbounded is a shopper who can make one page read every price row.
     *
     * @var list<int>
     */
    #[Locked]
    public array $productIds = [];

    /**
     * @param  array<int|string, mixed>  $productIds
     */
    public function mount(
        array $productIds,
        ?int $channelId = null,
        ?string $currency = null,
        ?string $market = null,
        ?int $taxRateBasisPoints = null,
        int $quantity = 1,
    ): void {
        // Cast rather than trust: the ids reach a `whereIn`, and the domain's
        // own contract is typed `list<int>`. A string that looks like an id is
        // still not one.
        $this->productIds = array_values(array_unique(array_map(intval(...), $productIds)));

        $this->bindContext($channelId, $currency, $market, $taxRateBasisPoints, $quantity);
    }

    /**
     * @return array<int, ResolvedPrice> keyed by product id
     */
    #[Computed]
    public function prices(): array
    {
        return $this->resolver()->resolveMany(
            $this->productIds,
            // The context's own product id is irrelevant to a batch read — the
            // contract answers about the ids in the first argument — so the
            // first of the list stands in, and zero when there is no list. An
            // empty grid needs no guard here: `resolveMany([])` returns an empty
            // array before it looks at the context at all.
            $this->contextFor($this->productIds[0] ?? 0),
        );
    }

    public function render(): View
    {
        return view('module-ecommerce-pricing::livewire.price-grid');
    }
}
