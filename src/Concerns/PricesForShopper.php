<?php

namespace Liberu\Ecommerce\Pricing\Livewire\Concerns;

use Liberu\Ecommerce\Pricing\Contracts\ResolvesPrices;
use Liberu\Ecommerce\Pricing\Services\PricePresenter;
use Liberu\Ecommerce\Pricing\Values\PresentedPrice;
use Liberu\Ecommerce\Pricing\Values\PriceContext;
use Liberu\Ecommerce\Pricing\Values\ResolvedPrice;
use Livewire\Attributes\Locked;

/**
 * The price context every storefront component in this package prices against,
 * and the rule about who is allowed to choose each part of it.
 *
 * ## The threat
 *
 * A price shown to a shopper is derived from a {@see PriceContext}, and the
 * resolver narrows on `channelId`, `customerGroup`, `market`, `currency` and the
 * moment. A price list aimed at a trade group, a staff channel or a closed
 * promotion is cheaper than the retail one *by design*. So a shopper who can
 * steer any of those dimensions through a Livewire property does not need to
 * find a bug: they ask, politely, to be priced as a wholesaler, and the module
 * answers correctly to the wrong question.
 *
 * Livewire makes this easy to get wrong, because every public property is an
 * input. It travels to the browser, and it comes back from whatever the browser
 * felt like sending.
 *
 * ## The rule
 *
 * **Quantity is the only dimension the shopper chooses.** It is a legitimate
 * input — a break table that does not react to quantity is a picture — and it is
 * bounded rather than trusted.
 *
 * Everything else is `#[Locked]`, so Livewire refuses an update from the
 * browser, *and* resolved server-side:
 *
 * | Dimension | Where it comes from |
 * | --- | --- |
 * | `productId` / `productIds` | the composing page, at mount |
 * | `channelId` | the composing page, from the storefront it already resolved |
 * | `market` | the composing page |
 * | `currency` | the channel's currency, or `pricing.default_currency` |
 * | `customerGroup` | **the authenticated actor only** — never a parameter |
 * | `taxRateBasisPoints` | whatever owns tax in the composition |
 * | `at` | **not a property at all** — always the server clock |
 *
 * `customerGroup` is the one that cannot be passed in even by the host, because
 * a mount parameter is the thing a careless page fills from `request()`. It is
 * read off the actor through the attribute named in
 * `pricing-livewire.customer_group_attribute`. A guest resolves to `null`, and
 * the resolver treats a null group as *group-agnostic lists only* — the retail
 * price. Absent identity falls back to the dearest legitimate price, never the
 * cheapest.
 *
 * `at` is the strongest form of the same rule: a dimension with no property has
 * nothing to lock and nothing to tamper with. A shopper cannot ask to be priced
 * during last month's sale because there is nowhere to put the date.
 */
trait PricesForShopper
{
    /**
     * The storefront channel, chosen by the page, never by the browser.
     *
     * Null means a channel-agnostic price. It does *not* mean "any channel":
     * the resolver's null guard makes a context without a channel match only
     * channel-agnostic lists, so an unset channel is the general price rather
     * than the pick of every channel's.
     */
    #[Locked]
    public ?int $channelId = null;

    /** ISO 4217. Locked: a currency the browser picks is a price list the browser picks. */
    #[Locked]
    public string $currency = '';

    /**
     * The trade / wholesale / staff group this actor belongs to.
     *
     * Never a mount parameter — see the class docblock. Resolved from the actor
     * and locked, so neither the browser nor a careless host page can set it.
     */
    #[Locked]
    public ?string $customerGroup = null;

    #[Locked]
    public ?string $market = null;

    /**
     * The tax rate to split the displayed price with, in basis points.
     *
     * Null leaves the stored amount alone, which is right for a storefront whose
     * lists already store what it shows. This package never *chooses* a rate:
     * `liberusoftware/ecommerce-pricing` is explicit that it is not a tax engine,
     * and neither is its presentation layer. The composition passes the rate its
     * own tax engine calculated.
     *
     * Locked, and this is not a formality: a shopper who sets the rate to zero
     * on a net-stored, gross-displayed storefront takes the VAT off the price
     * on the page.
     */
    #[Locked]
    public ?int $taxRateBasisPoints = null;

    /**
     * The quantity being priced — the one thing here the shopper is allowed to
     * choose, and therefore the one thing that is validated rather than locked.
     */
    public int $quantity = 1;

    /**
     * What just changed, in words, for the component's live region.
     *
     * A price that changes silently is a price a screen-reader user never learns
     * about: `wire:loading` that dims a button announces nothing, and a number
     * swapped in place announces nothing either.
     *
     * Locked because it is read out verbatim. A string the browser can set is a
     * string an attacker can put in the shopper's ear — and on a page about
     * money, "your card was declined, call this number" is the obvious payload.
     */
    #[Locked]
    public string $announcement = '';

    /**
     * Announcements last exactly one render.
     *
     * A live region announces *changes*, so carrying the last sentence into the
     * next request would either say nothing new or say it again at the wrong
     * moment. Cleared on hydration, which is every request after the one that
     * set it.
     */
    public function hydratePricesForShopper(): void
    {
        $this->announcement = '';
    }

    /**
     * Fix the context, once, at mount.
     *
     * Every argument here is server-side by construction: it comes from the
     * Blade template or route that composed the component. `customerGroup` is
     * absent on purpose and resolved below instead.
     */
    protected function bindContext(
        ?int $channelId = null,
        ?string $currency = null,
        ?string $market = null,
        ?int $taxRateBasisPoints = null,
        int $quantity = 1,
    ): void {
        $this->channelId = $channelId;
        $this->market = $market;
        $this->currency = $this->normaliseCurrency($currency);
        $this->taxRateBasisPoints = $taxRateBasisPoints === null ? null : max(0, $taxRateBasisPoints);
        $this->quantity = $quantity;
        $this->customerGroup = $this->resolveCustomerGroup();
    }

    /**
     * The question, for one product, at the quantity currently asked for.
     *
     * `at` is left null, which {@see PriceContext::moment()} answers with the
     * server clock. Nothing in this package ever supplies a moment, because a
     * moment a caller supplies here could only have come from the browser.
     */
    protected function contextFor(int $productId): PriceContext
    {
        return new PriceContext(
            productId: $productId,
            currency: $this->currency,
            quantity: $this->quantity(),
            channelId: $this->channelId,
            customerGroup: $this->customerGroup,
            market: $this->market,
            at: null,
        );
    }

    protected function resolver(): ResolvesPrices
    {
        return app(ResolvesPrices::class);
    }

    /**
     * The quantity, clamped into something that can be a price.
     *
     * {@see PriceContext} throws below one, and a line total at two billion
     * overflows into a negative price. Both are answered here rather than by
     * rejecting the request, because a shopper who typed one zero too many
     * should still see a price on the page — {@see quantityIsOutOfRange()} is
     * what tells them the number they typed was not the number priced.
     */
    public function quantity(): int
    {
        return max(1, min($this->maxQuantity(), $this->quantity));
    }

    public function quantityIsOutOfRange(): bool
    {
        return $this->quantity !== $this->quantity();
    }

    public function maxQuantity(): int
    {
        return max(1, (int) config('pricing-livewire.max_quantity', 100_000));
    }

    /**
     * The price split into net, tax and gross — or null when the composition
     * passed no rate, which is the common storefront case.
     */
    protected function present(ResolvedPrice $price): ?PresentedPrice
    {
        if ($this->taxRateBasisPoints === null) {
            return null;
        }

        return app(PricePresenter::class)->presentResolved($price, $this->taxRateBasisPoints);
    }

    /** The number that goes on the page, tax split applied when the host supplied a rate. */
    public function displayed(ResolvedPrice $price): string
    {
        return ($this->present($price)?->displayed() ?? $price->amount)->toDecimal();
    }

    /**
     * The same for the whole line rather than the unit.
     *
     * Split after multiplying, not before: the tax on a line is the tax on its
     * total, and rounding the unit first then multiplying is how a basket adds
     * up to a different number than the one printed at the bottom of it.
     */
    public function displayedTotal(ResolvedPrice $price): string
    {
        if ($this->taxRateBasisPoints === null) {
            return $price->total()->toDecimal();
        }

        return app(PricePresenter::class)
            ->presentLine($price, $this->taxRateBasisPoints)
            ->displayed()
            ->toDecimal();
    }

    protected function announce(string $message): void
    {
        $this->announcement = $message;
    }

    /**
     * The actor's customer group, or null for a guest.
     *
     * `data_get` rather than `->customer_group` because the actor is only ever
     * an `Authenticatable` here: the user model belongs to the host, and naming
     * it would tie this package to one application. The attribute is configured
     * rather than assumed for the same reason.
     *
     * An empty string collapses to null. A host storing `''` for "no group"
     * would otherwise narrow every context to lists whose `customer_group` is
     * literally empty, which is no list at all, and every price would vanish.
     */
    private function resolveCustomerGroup(): ?string
    {
        $actor = auth()->user();

        if ($actor === null) {
            return null;
        }

        $group = data_get($actor, (string) config('pricing-livewire.customer_group_attribute', 'customer_group'));

        return is_string($group) && trim($group) !== '' ? trim($group) : null;
    }

    /**
     * The currency to price in.
     *
     * Falls back to the module's configured default rather than guessing, and
     * upper-cases so a page passing `gbp` does not silently price nothing —
     * {@see PriceContext} demands three upper-case letters and a lower-case code
     * would throw on the way to a shopper rather than fail a review.
     */
    private function normaliseCurrency(?string $currency): string
    {
        $currency = strtoupper(trim((string) ($currency ?? config('pricing.default_currency', 'USD'))));

        return preg_match('/^[A-Z]{3}$/', $currency) === 1 ? $currency : 'USD';
    }
}
