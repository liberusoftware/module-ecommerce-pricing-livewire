<div>
    {{-- A routable page starts at h1; the components it composes start at h2, so
         a screen reader's heading list is the page's outline. --}}
    <h1>{{ __('module-ecommerce-pricing::pricing.price.heading') }}</h1>

    {{-- The context travels down as mount parameters — server-side values, from
         a page that resolved them server-side. Note what is *not* passed:
         `customerGroup` is never a parameter anywhere in this package, so each
         child resolves it from the actor for itself and no page can hand a child
         a group it read off a query string. --}}
    <livewire:module-ecommerce-pricing::price-display
        :product-id="$productId"
        :channel-id="$channelId"
        :currency="$currency"
        :market="$market"
        :tax-rate-basis-points="$taxRateBasisPoints"
    />

    <livewire:module-ecommerce-pricing::price-savings
        :product-id="$productId"
        :channel-id="$channelId"
        :currency="$currency"
        :market="$market"
        :tax-rate-basis-points="$taxRateBasisPoints"
    />

    <livewire:module-ecommerce-pricing::quantity-breaks
        :product-id="$productId"
        :channel-id="$channelId"
        :currency="$currency"
        :market="$market"
        :tax-rate-basis-points="$taxRateBasisPoints"
    />
</div>
