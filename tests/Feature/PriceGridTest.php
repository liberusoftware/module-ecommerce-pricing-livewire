<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceGrid;
use Livewire\Livewire;

it('prices every product on the page', function () {
    $book = priceBook();

    pricePoint($book, 2000, 1, 1);
    pricePoint($book, 3000, 1, 2);

    Livewire::test(PriceGrid::class, ['productIds' => [1, 2]])
        ->assertSeeHtml('data-pricing-product="1"')
        ->assertSeeHtml('data-pricing-product="2"')
        ->assertSee('20.00')
        ->assertSee('30.00');
});

it('renders a tile for a product nothing prices rather than dropping it', function () {
    pricePoint(priceBook(), 2000, 1, 1);

    // The contract omits unpriced products from the result, so a view walking
    // the result would silently lose the tile. This walks the ids instead.
    Livewire::test(PriceGrid::class, ['productIds' => [1, 2]])
        ->assertSeeHtml('data-pricing-product="2"')
        ->assertSee(__('module-ecommerce-pricing::pricing.price.unavailable_here'));
});

it('asks the database the same number of questions however long the page is', function () {
    $book = priceBook();

    foreach (range(1, 20) as $productId) {
        pricePoint($book, 1000 + $productId, 1, $productId);
    }

    // Counted rather than asserted at a fixed number: what matters is that the
    // count does not grow with the row count, which is the N+1 `resolveMany()`
    // exists to prevent. A fixed figure would break on any unrelated query the
    // framework happens to make.
    $count = function (array $productIds): int {
        $queries = 0;

        // A long closure with `use (&$queries)`, not an arrow function: an arrow
        // function captures by value at definition and would report the zero it
        // started as.
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries++;
        });

        Livewire::test(PriceGrid::class, ['productIds' => $productIds])->html();

        return $queries;
    };

    expect($count(range(1, 20)))->toBe($count([1, 2]));
});

it('renders nothing to price as a sentence', function () {
    Livewire::test(PriceGrid::class, ['productIds' => []])
        ->assertSeeHtml('data-pricing-empty')
        ->assertSee(__('module-ecommerce-pricing::pricing.grid.empty'));
});

it('takes only integers as product ids', function () {
    pricePoint(priceBook(), 2000, 1, 7);

    // The ids reach a `whereIn` and the domain's contract is typed `list<int>`.
    // A string that looks like an id is still not one.
    Livewire::test(PriceGrid::class, ['productIds' => ['7', 7, '0007']])
        ->assertSet('productIds', [7])
        ->assertSee('20.00');
});

it('shows the compare-at on a reduced tile', function () {
    pricePoint(priceBook(), 1500, 1, 3)->update(['compare_at_minor' => 2000]);

    Livewire::test(PriceGrid::class, ['productIds' => [3]])
        ->assertSeeHtml('data-pricing-was')
        ->assertSee('20.00');
});

it('keys every tile so focus survives a re-render', function () {
    pricePoint(priceBook(), 2000, 1, 5);

    Livewire::test(PriceGrid::class, ['productIds' => [5]])
        ->assertSeeHtml('wire:key="pricing-product-5"');
});
