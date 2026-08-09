<?php

namespace Liberu\Ecommerce\Pricing\Livewire\Components;

use Illuminate\Contracts\View\View;
use Liberu\Ecommerce\Pricing\Livewire\Concerns\PricesForShopper;
use Liberu\Ecommerce\Pricing\Values\ResolvedPrice;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * What one product costs this shopper, right now, at the quantity they asked
 * for — and what it costs them in total.
 *
 * The quantity is the only thing on the page the shopper drives. Every other
 * dimension of the price context is locked and resolved server-side; see
 * {@see PricesForShopper} for why that is the whole point of this package.
 *
 * There is no blank state. A product nothing prices renders a sentence saying
 * so, because a price that renders as empty reads as free — and a shopper who
 * reads it that way is right to complain.
 */
class PriceDisplay extends Component
{
    use PricesForShopper;

    /** Locked like every other dimension: the page chose the product, not the browser. */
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

    /**
     * Null when nothing prices this product in this context.
     *
     * An absent price, not a zero one — the distinction the domain's contract
     * makes deliberately, and the reason this is nullable rather than defaulted.
     */
    #[Computed]
    public function price(): ?ResolvedPrice
    {
        return $this->resolver()->resolve($this->contextFor($this->productId));
    }

    /**
     * Say what the new price is, not merely that something happened.
     *
     * A number that swaps in place is invisible to a screen reader, and on a
     * quantity-break product the number changes for a reason the shopper needs
     * to hear: they have just crossed a tier.
     */
    public function updatedQuantity(): void
    {
        $price = $this->price();

        if ($price === null) {
            $this->announce(__('module-ecommerce-pricing::pricing.price.unavailable'));

            return;
        }

        $this->announce(__('module-ecommerce-pricing::pricing.price.updated', [
            'amount' => $this->displayed($price),
            'currency' => $price->amount->currency,
            'quantity' => $this->quantity(),
            'total' => $this->displayedTotal($price),
        ]));
    }

    public function render(): View
    {
        return view('module-ecommerce-pricing::livewire.price-display');
    }
}
