<?php

use Liberu\Ecommerce\Pricing\Livewire\Components\PriceSavings;
use Livewire\Livewire;

it('states the saving as money and as a percentage', function () {
    pricePoint(priceBook(), 1500)->update(['compare_at_minor' => 2000]);

    Livewire::test(PriceSavings::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-saving="500"')
        ->assertSee('5.00')
        ->assertSeeHtml('data-pricing-saving-percent="25"');
});

it('rounds a saving down rather than up', function () {
    // 19.6% off. "Save 20%" overstates the offer, and an overstated discount is
    // the one a regulator reads.
    pricePoint(priceBook(), 2010)->update(['compare_at_minor' => 2500]);

    Livewire::test(PriceSavings::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-saving-percent="19"')
        ->assertDontSeeHtml('data-pricing-saving-percent="20"');
});

it('says a product is not reduced rather than rendering nothing', function () {
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceSavings::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-no-offer')
        ->assertSee(__('module-ecommerce-pricing::pricing.savings.none'))
        ->assertDontSeeHtml('data-pricing-saving=');
});

it('ignores a compare-at that is not above the price', function () {
    // A compare-at at or below the price is not a saving, and advertising one
    // is a false claim rather than a rounding question.
    pricePoint(priceBook(), 2000)->update(['compare_at_minor' => 1800]);

    Livewire::test(PriceSavings::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-no-offer');
});

it('says the price is unavailable when nothing prices the product', function () {
    Livewire::test(PriceSavings::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-unavailable')
        ->assertDontSeeHtml('data-pricing-no-offer');
});
