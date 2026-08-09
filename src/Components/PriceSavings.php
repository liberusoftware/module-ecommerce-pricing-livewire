<?php

namespace Liberu\Ecommerce\Pricing\Livewire\Components;

use Illuminate\Contracts\View\View;
use Liberu\Ecommerce\Pricing\Livewire\Concerns\PricesForShopper;
use Liberu\Ecommerce\Pricing\Values\Money;
use Liberu\Ecommerce\Pricing\Values\ResolvedPrice;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The compare-at half of a price, on its own: what it was, what is saved, and by
 * how much.
 *
 * Separate from {@see PriceDisplay} because a listing tile wants the badge
 * without the quantity control, and because a saving is the claim in this
 * package most likely to be regulated. It is derived only from the resolved
 * price's own `compare_at` — this component never subtracts one list's price
 * from another's to manufacture a discount.
 *
 * A price that is not on sale renders an explicit "no offer" marker rather than
 * nothing, so a theme can tell "there is no discount" from "the component failed
 * to render".
 *
 * **Cost, margin and MAP are not here and must not be.** `compare_at` is a
 * public claim; cost is the merchant's most sensitive number and a MAP is a
 * supplier's contractual floor. Neither belongs on a storefront, and the domain
 * keeps both out of its read models for the same reason.
 */
class PriceSavings extends Component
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
        int $quantity = 1,
    ): void {
        $this->productId = $productId;

        $this->bindContext($channelId, $currency, $market, $taxRateBasisPoints, $quantity);
    }

    #[Computed]
    public function price(): ?ResolvedPrice
    {
        return $this->resolver()->resolve($this->contextFor($this->productId));
    }

    /** Null unless there is a genuine compare-at above the price being charged. */
    #[Computed]
    public function saving(): ?Money
    {
        $price = $this->price();

        if ($price === null || ! $price->isOnSale()) {
            return null;
        }

        return $price->compareAt?->minus($price->amount);
    }

    /**
     * The saving as whole percent, rounded down.
     *
     * Down, deliberately: "save 19%" when the true figure is 19.6% understates
     * the offer, and an overstated discount is the one a regulator reads.
     */
    #[Computed]
    public function savingPercent(): ?int
    {
        $basisPoints = $this->price()?->discountBasisPoints();

        return $basisPoints === null || $basisPoints <= 0 ? null : intdiv($basisPoints, 100);
    }

    public function render(): View
    {
        return view('module-ecommerce-pricing::livewire.price-savings');
    }
}
