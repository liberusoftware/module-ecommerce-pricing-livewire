<div>
    <h2>{{ __('module-ecommerce-pricing::pricing.savings.heading') }}</h2>

    <p role="status" aria-live="polite">
        <span wire:loading data-pricing-loading>{{ __('module-ecommerce-pricing::pricing.loading') }}</span>
        <span data-pricing-announcement>{{ $announcement }}</span>
    </p>

    @if ($this->price === null)
        <p data-pricing-unavailable>{{ __('module-ecommerce-pricing::pricing.price.unavailable') }}</p>
    @elseif ($this->saving === null)
        {{-- Said rather than left blank, so a theme can tell "no discount" from
             "this component failed". A missing badge is ambiguous; a sentence is
             not. --}}
        <p data-pricing-no-offer>{{ __('module-ecommerce-pricing::pricing.savings.none') }}</p>
    @else
        {{-- The saving is stated as money first and percentage second, and both
             are derived from the resolved price's own compare-at. Nothing here
             manufactures a discount by subtracting one list's price from
             another's. --}}
        <p data-pricing-was>
            {{ __('module-ecommerce-pricing::pricing.savings.was', [
                'amount' => $this->price->compareAt->toDecimal(),
                'currency' => $this->price->amount->currency,
            ]) }}
        </p>

        <p data-pricing-saving="{{ $this->saving->minor }}">
            {{ __('module-ecommerce-pricing::pricing.savings.save', [
                'amount' => $this->saving->toDecimal(),
                'currency' => $this->saving->currency,
            ]) }}
        </p>

        @if ($this->savingPercent !== null)
            <p data-pricing-saving-percent="{{ $this->savingPercent }}">
                {{ __('module-ecommerce-pricing::pricing.savings.percent', ['percent' => $this->savingPercent]) }}
            </p>
        @endif
    @endif
</div>
