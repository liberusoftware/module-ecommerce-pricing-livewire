<?php

use Liberu\Ecommerce\Pricing\Livewire\Components\QuantityBreaks;
use Liberu\Ecommerce\Pricing\Models\PriceList;
use Livewire\Livewire;

it('lists every tier of the book that prices this shopper', function () {
    $book = priceBook();

    pricePoint($book, 2000, 1);
    pricePoint($book, 1500, 10);
    pricePoint($book, 1200, 50);

    Livewire::test(QuantityBreaks::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-break="1"')
        ->assertSeeHtml('data-pricing-break="10"')
        ->assertSeeHtml('data-pricing-break="50"')
        ->assertSee('20.00')
        ->assertSee('15.00')
        ->assertSee('12.00');
});

it('quotes each rung at the price the resolver would actually give', function () {
    // The reason every rung is resolved rather than read off the row. The base
    // book's tier at 50 charges 12.00, but a contract book with a floor of 25
    // and a higher priority undercuts it — so at 50 the shopper really pays
    // 10.00. A table built from rows alone would quote 12.00 and be wrong in the
    // direction that gets noticed at the checkout.
    $book = priceBook();

    pricePoint($book, 2000, 1);
    pricePoint($book, 1500, 10);
    pricePoint($book, 1200, 50);

    pricePoint(PriceList::factory()->ownedBy(TEAM)->priority(10)->create(), 1000, 25);

    Livewire::test(QuantityBreaks::class, ['productId' => PRODUCT])
        ->assertSee('20.00')
        ->assertSee('15.00')
        ->assertSee('10.00')
        ->assertDontSee('12.00');
});

it('names the first rung for any quantity rather than "from 1"', function () {
    pricePoint(priceBook(), 2000, 1);

    Livewire::test(QuantityBreaks::class, ['productId' => PRODUCT])
        ->assertSee(__('module-ecommerce-pricing::pricing.breaks.single'))
        ->assertDontSee(__('module-ecommerce-pricing::pricing.breaks.from', ['quantity' => 1]));
});

it('says a product has one price rather than rendering an empty table', function () {
    Livewire::test(QuantityBreaks::class, ['productId' => PRODUCT])
        ->assertSeeHtml('data-pricing-empty')
        ->assertSee(__('module-ecommerce-pricing::pricing.breaks.empty'))
        ->assertDontSeeHtml('<table>');
});

it('marks the ladder up as a table with real header cells', function () {
    $book = priceBook();

    pricePoint($book, 2000, 1);
    pricePoint($book, 1500, 10);

    // A grid of divs announces "20.00" with no idea what it is the price of.
    Livewire::test(QuantityBreaks::class, ['productId' => PRODUCT])
        ->assertSeeHtml('<caption>')
        ->assertSeeHtml('<th scope="col">')
        ->assertSeeHtml('<th scope="row">');
});

it('keys every rung so focus survives a re-render', function () {
    $book = priceBook();

    pricePoint($book, 2000, 1);
    pricePoint($book, 1500, 10);

    Livewire::test(QuantityBreaks::class, ['productId' => PRODUCT])
        ->assertSeeHtml('wire:key="pricing-break-10"');
});

it('shows a trade actor their own ladder', function () {
    $retail = priceBook();

    pricePoint($retail, 2000, 1);
    pricePoint($retail, 1500, 10);

    $trade = PriceList::factory()->ownedBy(TEAM)->forGroup('trade')->priority(5)->create();

    pricePoint($trade, 900, 1);
    pricePoint($trade, 700, 10);

    actor('trade');

    Livewire::test(QuantityBreaks::class, ['productId' => PRODUCT])
        ->assertSee('9.00')
        ->assertSee('7.00')
        ->assertDontSee('20.00');
});
