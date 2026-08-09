<?php

use Liberu\Ecommerce\Pricing\Livewire\Pages\ProductPricing;
use Liberu\Ecommerce\Pricing\Models\PriceList;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Livewire;

it('composes the price, the saving and the ladder on one page', function () {
    $book = priceBook();

    pricePoint($book, 1500, 1)->update(['compare_at_minor' => 2000]);
    pricePoint($book, 1200, 10);

    Livewire::test(ProductPricing::class, ['productId' => PRODUCT])
        ->assertSee('15.00')
        ->assertSeeHtml('data-pricing-saving-percent="25"')
        ->assertSeeHtml('data-pricing-break="10"');
});

it('starts the page at h1 and its components at h2', function () {
    pricePoint(priceBook(), 2000);

    // A screen reader's heading list is the page outline, and an outline that
    // starts at h2 has no top.
    expect(Livewire::test(ProductPricing::class, ['productId' => PRODUCT])->html())
        ->toContain('<h1>')
        ->toContain('<h2>');
});

it('declares a title and no layout', function () {
    $page = new ReflectionClass(ProductPricing::class);
    $render = $page->getMethod('render');

    // The application composing this package owns layouts, routes and
    // navigation. A package naming a layout view would only install into an
    // application that happens to have one by that name — so there is no
    // `#[Layout]` and no `layout()` call to name one with.
    expect($render->getAttributes(Title::class))->not->toBeEmpty()
        ->and($render->getAttributes(Layout::class))->toBeEmpty()
        ->and($page->hasMethod('layout'))->toBeFalse();
});

it('serves prices to a shopper who has not signed in', function () {
    pricePoint(priceBook(), 2000);

    // Deliberately unauthenticated. A storefront shows prices to guests, and a
    // guest resolves to no customer group — which the resolver answers with
    // group-agnostic lists only.
    Livewire::test(ProductPricing::class, ['productId' => PRODUCT])
        ->assertHasNoErrors()
        ->assertSee('20.00');
});

it('hands its children the context rather than letting them guess', function () {
    pricePoint(PriceList::factory()->ownedBy(TEAM)->forChannel(3)->priority(9)->create(), 500);
    pricePoint(priceBook(), 2000);

    // The page was mounted for channel 3, so every component it composes prices
    // for channel 3 — including the ladder, which is a separate component and a
    // separate resolution.
    Livewire::test(ProductPricing::class, ['productId' => PRODUCT, 'channelId' => 3])
        ->assertSee('5.00')
        ->assertDontSee('20.00');
});
