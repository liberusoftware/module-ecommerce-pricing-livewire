<div>
    <h2>{{ __('module-ecommerce-pricing::pricing.breaks.heading') }}</h2>

    <p role="status" aria-live="polite">
        <span wire:loading data-pricing-loading>{{ __('module-ecommerce-pricing::pricing.loading') }}</span>
        <span data-pricing-announcement>{{ $announcement }}</span>
    </p>

    @if ($this->breaks === [])
        {{-- Two different nothings, and the shopper is told which: a product with
             one price at every quantity, versus a product with no price at all. --}}
        <p data-pricing-empty>{{ __('module-ecommerce-pricing::pricing.breaks.empty') }}</p>
    @else
        {{-- A real table, because this is tabular data: a screen reader announces
             "Quantity 10, price each 3.50" only when the header cells are header
             cells. A caption rather than a bare heading for the same reason. --}}
        <table>
            <caption>{{ __('module-ecommerce-pricing::pricing.breaks.caption') }}</caption>

            <thead>
                <tr>
                    <th scope="col">{{ __('module-ecommerce-pricing::pricing.breaks.quantity') }}</th>
                    <th scope="col">{{ __('module-ecommerce-pricing::pricing.breaks.unit_price') }}</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($this->breaks as $break)
                    <tr wire:key="pricing-break-{{ $break->minQuantity }}" data-pricing-break="{{ $break->minQuantity }}">
                        <th scope="row">
                            @if ($break->minQuantity > 1)
                                {{ __('module-ecommerce-pricing::pricing.breaks.from', ['quantity' => $break->minQuantity]) }}
                            @else
                                {{ __('module-ecommerce-pricing::pricing.breaks.single') }}
                            @endif
                        </th>
                        <td>
                            {{ __('module-ecommerce-pricing::pricing.price.each', [
                                'amount' => $this->displayed($break),
                                'currency' => $break->amount->currency,
                            ]) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
