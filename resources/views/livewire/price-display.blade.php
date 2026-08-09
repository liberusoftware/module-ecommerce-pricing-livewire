{{-- Functional and theme-ready: structure and labels only. A theme publishes
     this view and owns the classes, tokens and layout. What it must not drop is
     the accessible plumbing — the label association, the live region, and above
     all the fact that every state renders *words*. A price area that goes blank
     while a request is in flight reads as free. --}}
<div>
    <h2>{{ __('module-ecommerce-pricing::pricing.price.heading') }}</h2>

    <form wire:submit.prevent>
        <label for="pricing-quantity-{{ $productId }}">{{ __('module-ecommerce-pricing::pricing.quantity.label') }}</label>
        <input
            id="pricing-quantity-{{ $productId }}"
            type="number"
            inputmode="numeric"
            min="1"
            max="{{ $this->maxQuantity() }}"
            step="1"
            wire:model.live="quantity"
            autocomplete="off"
            @if ($this->quantityIsOutOfRange()) aria-invalid="true" aria-describedby="pricing-quantity-{{ $productId }}-error" @endif
        >

        @if ($this->quantityIsOutOfRange())
            <p id="pricing-quantity-{{ $productId }}-error" role="alert" data-pricing-error="quantity">
                {{ __('module-ecommerce-pricing::pricing.quantity.out_of_range', [
                    'max' => $this->maxQuantity(),
                    'used' => $this->quantity(),
                ]) }}
            </p>
        @endif
    </form>

    {{-- One live region per component: what it is doing now, and what just
         changed. `wire:loading` inside it rather than beside it, so the "still
         working" state is announced rather than merely drawn. --}}
    <p role="status" aria-live="polite">
        <span wire:loading wire:target="quantity" data-pricing-loading>{{ __('module-ecommerce-pricing::pricing.loading') }}</span>
        <span data-pricing-announcement>{{ $announcement }}</span>
    </p>

    @if ($this->price === null)
        {{-- The unpriced state is a sentence, not an empty element. --}}
        <p data-pricing-unavailable>{{ __('module-ecommerce-pricing::pricing.price.unavailable') }}</p>
    @else
        <p data-pricing-amount="{{ $this->price->amount->minor }}">
            {{ __('module-ecommerce-pricing::pricing.price.each', [
                'amount' => $this->displayed($this->price),
                'currency' => $this->price->amount->currency,
            ]) }}
        </p>

        <p data-pricing-total>
            {{ __('module-ecommerce-pricing::pricing.price.total', [
                'quantity' => $this->quantity(),
                'amount' => $this->displayedTotal($this->price),
                'currency' => $this->price->amount->currency,
            ]) }}
        </p>

        {{-- Whether tax is in the number is a fact about the number, and a
             shopper comparing two storefronts needs it in words. --}}
        <p data-pricing-tax>
            @if ($taxRateBasisPoints !== null)
                {{ __('module-ecommerce-pricing::pricing.price.tax_at', ['percent' => rtrim(rtrim(number_format($taxRateBasisPoints / 100, 2, '.', ''), '0'), '.')]) }}
            @elseif ($this->price->taxInclusive)
                {{ __('module-ecommerce-pricing::pricing.price.tax_inclusive') }}
            @else
                {{ __('module-ecommerce-pricing::pricing.price.tax_exclusive') }}
            @endif
        </p>

        @if ($this->price->minQuantity > 1)
            <p data-pricing-tier="{{ $this->price->minQuantity }}">
                {{ __('module-ecommerce-pricing::pricing.price.from_quantity', ['quantity' => $this->price->minQuantity]) }}
            </p>
        @endif

        @if ($this->price->isOnSale())
            <p data-pricing-was>
                {{ __('module-ecommerce-pricing::pricing.savings.was', [
                    'amount' => $this->price->compareAt->toDecimal(),
                    'currency' => $this->price->amount->currency,
                ]) }}
            </p>
        @endif
    @endif
</div>
