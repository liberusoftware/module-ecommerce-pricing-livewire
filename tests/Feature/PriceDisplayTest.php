<?php

use Liberu\Ecommerce\Pricing\Livewire\Components\PriceDisplay;
use Liberu\Ecommerce\Pricing\Models\PriceList;
use Livewire\Livewire;

it('shows the unit price and the line total', function () {
    pricePoint(priceBook(), 1999);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSee('19.99')
        ->assertSeeHtml('data-pricing-amount="1999"')
        ->assertSeeHtml('data-pricing-total');
});

it('re-prices when the shopper changes the quantity', function () {
    $book = priceBook();

    pricePoint($book, 2000, 1);
    pricePoint($book, 1500, 10);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSee('20.00')
        ->set('quantity', 10)
        ->assertSee('15.00')
        // The line, not the unit: 10 × 15.00.
        ->assertSee('150.00');
});

it('says which tier a price came from once it is not the first', function () {
    $book = priceBook();

    pricePoint($book, 2000, 1);
    pricePoint($book, 1500, 10);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertDontSeeHtml('data-pricing-tier')
        ->set('quantity', 25)
        ->assertSeeHtml('data-pricing-tier="10"')
        ->assertSee(__('module-ecommerce-pricing::pricing.price.from_quantity', ['quantity' => 10]));
});

it('renders a sentence rather than a blank when nothing prices the product', function () {
    // The whole point: an empty price area reads as free.
    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-unavailable')
        ->assertSee(__('module-ecommerce-pricing::pricing.price.unavailable'))
        ->assertDontSeeHtml('data-pricing-amount');
});

it('shows the compare-at price when the product is reduced', function () {
    $book = priceBook();

    pricePoint($book, 1500)->update(['compare_at_minor' => 2000]);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-was')
        ->assertSee('20.00')
        ->assertSee('15.00');
});

it('clamps a quantity below one and says so', function () {
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->set('quantity', 0)
        // A price still renders. A shopper who typed a bad number gets an answer
        // and an explanation, not an empty page.
        ->assertSee('20.00')
        ->assertSeeHtml('data-pricing-error="quantity"')
        ->assertSeeHtml('aria-invalid="true"');
});

it('clamps a quantity above the configured ceiling', function () {
    pricePoint(priceBook(), 2000);

    config(['pricing-livewire.max_quantity' => 50]);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->set('quantity', 999_999)
        ->assertSee(__('module-ecommerce-pricing::pricing.quantity.out_of_range', ['max' => 50, 'used' => 50]))
        // 50 × 20.00, not two billion × 20.00 overflowing into a negative price.
        ->assertSee('1000.00');
});

it('leaves a quantity inside the range unmarked', function () {
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->set('quantity', 3)
        ->assertDontSeeHtml('aria-invalid')
        ->assertDontSeeHtml('data-pricing-error');
});

it('splits the price with a rate the composition supplied', function () {
    // 20.00 stored net, 20% supplied by whatever owns tax. This module never
    // chooses a rate; it only does the arithmetic without losing a penny.
    pricePoint(priceBook(), 2000);

    config(['pricing.display_inclusive' => true]);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT, 'taxRateBasisPoints' => 2000])
        ->assertSee('24.00')
        ->assertSee(__('module-ecommerce-pricing::pricing.price.tax_at', ['percent' => '20']));
});

it('says whether tax is in the number when no rate was supplied', function () {
    pricePoint(PriceList::factory()->ownedBy(TEAM)->taxInclusive()->create(), 2400);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSee(__('module-ecommerce-pricing::pricing.price.tax_inclusive'));

    pricePoint(priceBook(), 2000, 1, 99);

    Livewire::test(PriceDisplay::class, ['productId' => 99])
        ->assertSee(__('module-ecommerce-pricing::pricing.price.tax_exclusive'));
});

it('prices in the currency the page asked for and not another', function () {
    pricePoint(priceBook(), 2000);
    pricePoint(PriceList::factory()->ownedBy(TEAM)->inCurrency('EUR')->priority(9)->create(), 100);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT, 'currency' => 'USD'])
        ->assertSee('20.00')
        ->assertDontSee('1.00');
});

it('accepts a lower-case currency from a careless page rather than throwing at a shopper', function () {
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT, 'currency' => 'usd'])
        ->assertSee('20.00')
        ->assertSet('currency', 'USD');
});
