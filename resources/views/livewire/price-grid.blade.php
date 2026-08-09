<div>
    <h2>{{ __('module-ecommerce-pricing::pricing.grid.heading') }}</h2>

    <p role="status" aria-live="polite">
        <span wire:loading data-pricing-loading>{{ __('module-ecommerce-pricing::pricing.loading') }}</span>
        <span data-pricing-announcement>{{ $announcement }}</span>
    </p>

    @forelse ($productIds as $productId)
        {{-- Iterating the ids rather than the resolved prices is deliberate. The
             contract omits unpriced products from the result, so walking the
             result would silently drop tiles; walking the ids renders every tile
             and says, in words, which of them has no price. --}}
        <article wire:key="pricing-product-{{ $productId }}" data-pricing-product="{{ $productId }}">
            <h3>{{ __('module-ecommerce-pricing::pricing.grid.product', ['id' => $productId]) }}</h3>

            @if (! isset($this->prices[$productId]))
                <p data-pricing-unavailable>{{ __('module-ecommerce-pricing::pricing.price.unavailable_here') }}</p>
            @else
                @php($price = $this->prices[$productId])

                <p data-pricing-amount="{{ $price->amount->minor }}">
                    {{ __('module-ecommerce-pricing::pricing.price.each', [
                        'amount' => $this->displayed($price),
                        'currency' => $price->amount->currency,
                    ]) }}
                </p>

                @if ($price->isOnSale())
                    <p data-pricing-was>
                        {{ __('module-ecommerce-pricing::pricing.savings.was', [
                            'amount' => $price->compareAt->toDecimal(),
                            'currency' => $price->amount->currency,
                        ]) }}
                    </p>
                @endif
            @endif
        </article>
    @empty
        <p data-pricing-empty>{{ __('module-ecommerce-pricing::pricing.grid.empty') }}</p>
    @endforelse
</div>
