<?php

use Liberu\Ecommerce\Pricing\Livewire\PricingLivewireServiceProvider;
use Livewire\Livewire;

/**
 * The aliases are the package's public interface, so they are asserted by name.
 * Renaming one is a breaking change, and this is where it stops being a silent
 * one.
 */
it('registers every documented component alias', function (string $alias, array $parameters) {
    // Every storefront component works for a guest; the one merchant component
    // does not, so the sweep acts as somebody.
    actor();

    Livewire::test('module-ecommerce-pricing::'.$alias, $parameters)->assertHasNoErrors();
})->with([
    ['price-display', ['productId' => PRODUCT]],
    ['price-grid', ['productIds' => [PRODUCT]]],
    ['quantity-breaks', ['productId' => PRODUCT]],
    ['price-savings', ['productId' => PRODUCT]],
    ['price-book', []],
    ['product-pricing', ['productId' => PRODUCT]],
]);

it('resolves a namespaced alias that Livewire\'s finder would answer null for', function () {
    // The registration trap this package exists downstream of: Livewire 4's
    // `Finder::resolveClassComponentClassName()` returns null for a
    // `namespace::name` before it ever consults the explicit registry, and
    // `addNamespace()` maps one namespace onto exactly one class namespace —
    // which cannot describe a package holding both `Components\` and `Pages\`.
    // `resolveMissingComponent()` is what makes both halves resolvable.
    pricePoint(priceBook(), 2000);

    Livewire::test('module-ecommerce-pricing::price-display', ['productId' => PRODUCT])
        ->assertSee('20.00');

    Livewire::test('module-ecommerce-pricing::product-pricing', ['productId' => PRODUCT])
        ->assertSee('20.00');
});

it('serves its views and translations from its own namespace', function () {
    expect(view()->exists('module-ecommerce-pricing::livewire.price-display'))->toBeTrue()
        ->and(view()->exists('module-ecommerce-pricing::livewire.pages.product-pricing'))->toBeTrue()
        ->and(__('module-ecommerce-pricing::pricing.price.heading'))->toBe('Price')
        ->and(__('module-ecommerce-pricing::pricing.price.unavailable'))->toBe('Price unavailable for this product.');
});

it('ships a view for every alias it registers', function () {
    // A missing view is an alias that resolves and then dies on render, which no
    // registration assertion catches.
    foreach ((new PricingLivewireServiceProvider(app()))->aliases() as $alias => $component) {
        $name = str_replace('module-ecommerce-pricing::', '', $alias);
        $page = 'module-ecommerce-pricing::livewire.pages.'.$name;
        $component = 'module-ecommerce-pricing::livewire.'.$name;

        expect(view()->exists($component) || view()->exists($page))->toBeTrue($alias.' has no view.');
    }
});

it('merges its configuration without a published file', function () {
    expect(config('pricing-livewire.customer_group_attribute'))->toBe('customer_group')
        ->and(config('pricing-livewire.max_quantity'))->toBeInt()
        ->and(config('pricing-livewire.max_per_page'))->toBeInt();
});
