<?php

use Liberu\Ecommerce\Pricing\Livewire\Components\PriceBook;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceDisplay;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceGrid;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceSavings;
use Liberu\Ecommerce\Pricing\Livewire\Components\QuantityBreaks;
use Liberu\Ecommerce\Pricing\Livewire\Pages\ProductPricing;
use Livewire\Livewire;

/**
 * Accessibility that is assertable from rendered output.
 *
 * These are the parts a theme can break by accident — a label detached from its
 * field, an error nobody is told about, a price that changes in silence. A
 * published view that drops them fails here rather than in production.
 */
it('gives every field it renders a label of its own', function (string $component, array $parameters) {
    pricePoint(priceBook(), 2000);

    expectEveryFieldToBeLabelled(Livewire::test($component, $parameters)->html());
})->with([
    [PriceDisplay::class, ['productId' => PRODUCT]],
    [ProductPricing::class, ['productId' => PRODUCT]],
]);

it('puts the loading state inside a live region rather than beside it', function (string $component, array $parameters) {
    actor();

    // A `wire:loading` that only dims a control announces nothing. On a page
    // about money, "still working" has to be said out loud.
    expect(Livewire::test($component, $parameters)->html())
        ->toMatch('/<p role="status" aria-live="polite">\s*<span wire:loading/');
})->with([
    [PriceDisplay::class, ['productId' => PRODUCT]],
    [PriceGrid::class, ['productIds' => [PRODUCT]]],
    [QuantityBreaks::class, ['productId' => PRODUCT]],
    [PriceSavings::class, ['productId' => PRODUCT]],
    [PriceBook::class, []],
]);

it('marks an out-of-range quantity invalid and points it at its own message', function () {
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->set('quantity', 0)
        ->assertSeeHtml('aria-invalid="true"')
        ->assertSeeHtml('aria-describedby="pricing-quantity-'.PRODUCT.'-error"')
        ->assertSeeHtml('id="pricing-quantity-'.PRODUCT.'-error"')
        ->assertSeeHtml('role="alert"');
});

it('leaves a quantity that is not invalid unmarked', function () {
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])->assertDontSeeHtml('aria-invalid');
});

it('says what the new price is, not merely that something happened', function () {
    $book = priceBook();

    pricePoint($book, 2000, 1);
    pricePoint($book, 1500, 10);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->set('quantity', 10)
        ->assertSeeHtml('data-pricing-announcement')
        ->assertSee('15.00')
        ->assertSee('150.00');
});

it('never renders a price area that is empty', function (string $component, array $parameters) {
    // Nothing prices this product. Every one of these must say so in words: an
    // empty price reads as free, and a shopper who reads it that way is right to
    // complain.
    $html = Livewire::test($component, $parameters)->html();

    expect($html)->toContain('data-pricing-unavailable');
})->with([
    [PriceDisplay::class, ['productId' => PRODUCT]],
    [PriceSavings::class, ['productId' => PRODUCT]],
]);

it('gives each price display a field id of its own so two on a page do not collide', function () {
    pricePoint(priceBook(), 2000, 1, 1);
    pricePoint(priceBook(), 3000, 1, 2);

    // Two components rendering `id="pricing-quantity"` would leave one label
    // pointing at the other's field.
    $first = Livewire::test(PriceDisplay::class, ['productId' => 1])->html();
    $second = Livewire::test(PriceDisplay::class, ['productId' => 2])->html();

    expect($first)->toContain('id="pricing-quantity-1"')
        ->and($second)->toContain('id="pricing-quantity-2"');
});

it('states the tax position in words rather than leaving it to be assumed', function () {
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-tax')
        ->assertSee(__('module-ecommerce-pricing::pricing.price.tax_exclusive'));
});
