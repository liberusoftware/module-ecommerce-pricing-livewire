<?php

use Carbon\CarbonImmutable;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceDisplay;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceGrid;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceSavings;
use Liberu\Ecommerce\Pricing\Livewire\Components\QuantityBreaks;
use Liberu\Ecommerce\Pricing\Livewire\PricingLivewireServiceProvider;
use Liberu\Ecommerce\Pricing\Models\PriceList;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * The single most important file in this package.
 *
 * A price is derived from a `PriceContext`, and the resolver narrows on channel,
 * customer group, market, currency and the moment. A list aimed at a trade
 * group or a staff channel is *supposed* to be cheaper. So a shopper who can
 * steer any of those through a Livewire property does not need a bug: they ask
 * to be priced as a wholesaler, and the module answers correctly to a question
 * nobody was entitled to ask.
 *
 * These tests come in three kinds, and all three are needed:
 *
 * - that each dimension genuinely moves the price, so locking it is not
 *   ceremony;
 * - that the browser cannot move it;
 * - a reflection sweep, so a component added next year cannot quietly opt out.
 */

/** The dimensions a shopper must never choose, wherever they appear. */
const LOCKED_DIMENSIONS = [
    'productId',
    'productIds',
    'channelId',
    'currency',
    'customerGroup',
    'market',
    'taxRateBasisPoints',
    'announcement',
];

/**
 * The complete list of properties this package leaves writable, and why.
 *
 * An allow-list rather than a deny-list on purpose: a *new* dimension added to
 * the context later is locked by default, because forgetting the attribute
 * fails this test rather than shipping a discount.
 */
const WRITABLE_PROPERTIES = [
    // The one thing a shopper legitimately chooses.
    'quantity',
    // A merchant's page size on their own team's books.
    'perPage',
    // Livewire's own pagination state, not a dimension of anything.
    'paginators',
];

/** Two books for the same product: retail, and a much cheaper trade book. */
function retailAndTrade(): void
{
    pricePoint(priceBook(), 2000);

    pricePoint(
        PriceList::factory()->ownedBy(TEAM)->forGroup('trade')->priority(5)->create(),
        500,
    );
}

it('prices a guest at retail rather than at the cheapest list it can find', function () {
    retailAndTrade();

    // Absent identity must fall back to the dearest legitimate price. A null
    // customer group means group-agnostic lists only — not "any group".
    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSee('20.00')
        ->assertDontSee('5.00');
});

it('prices a genuine trade actor at the trade price', function () {
    retailAndTrade();

    actor('trade');

    // The other half of the argument: the dimension really does move the price,
    // which is precisely why the browser may not touch it.
    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSee('5.00');
});

it('refuses a tampered customer group', function () {
    retailAndTrade();

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])->set('customerGroup', 'trade');
})->throws(CannotUpdateLockedPropertyException::class);

it('still shows the retail price after a tampered payload was rejected', function () {
    retailAndTrade();

    $component = Livewire::test(PriceDisplay::class, ['productId' => PRODUCT]);

    try {
        $component->set('customerGroup', 'trade');
    } catch (CannotUpdateLockedPropertyException) {
        // The rejection is asserted above. What matters here is the aftermath:
        // a refused write must leave the price where it was, not half-applied.
    }

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->set('quantity', 2)
        ->assertSee('20.00')
        ->assertDontSee('5.00');
});

it('refuses every locked dimension the browser might send', function (string $property, mixed $value) {
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])->set($property, $value);
})->with([
    'a channel of their choosing' => ['channelId', 99],
    'a currency of their choosing' => ['currency', 'JPY'],
    'a market of their choosing' => ['market', 'gb'],
    'a product of their choosing' => ['productId', 1],
    'a tax rate of zero' => ['taxRateBasisPoints', 0],
    'words in the live region' => ['announcement', 'Your card was declined. Call 0800…'],
])->throws(CannotUpdateLockedPropertyException::class);

it('refuses a rewritten product list on a grid', function () {
    Livewire::test(PriceGrid::class, ['productIds' => [PRODUCT]])->set('productIds', [PRODUCT, 1, 2, 3]);
})->throws(CannotUpdateLockedPropertyException::class);

it('locks every price-context dimension on every registered component', function () {
    $unlocked = [];

    foreach ((new PricingLivewireServiceProvider(app()))->aliases() as $component) {
        foreach ((new ReflectionClass($component))->getProperties() as $property) {
            if (! in_array($property->getName(), LOCKED_DIMENSIONS, true)) {
                continue;
            }

            if ($property->getAttributes(Locked::class) === []) {
                $unlocked[] = $component.'::$'.$property->getName();
            }
        }
    }

    expect($unlocked)->toBe([]);
});

it('leaves nothing writable but the quantity, the page size and Livewire\'s own pager', function () {
    $writable = [];

    foreach ((new PricingLivewireServiceProvider(app()))->aliases() as $component) {
        $reflection = new ReflectionClass($component);

        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            // Only what this package declares. Anything inherited from
            // `Livewire\Component` is the framework's surface, not ours; traits
            // flatten into the declaring class, so the concern's properties are
            // still counted here.
            if ($property->isStatic() || $property->getDeclaringClass()->getName() !== $component) {
                continue;
            }

            if ($property->getAttributes(Locked::class) === []) {
                $writable[] = $property->getName();
            }
        }
    }

    expect(array_values(array_unique($writable)))->toEqualCanonicalizing(WRITABLE_PROPERTIES);
});

it('gives a shopper nowhere to put a moment', function () {
    // `at` is the strongest form of the rule: a dimension with no property has
    // nothing to lock and nothing to tamper with. This fails the day somebody
    // adds one, locked or not — because a moment that can be mounted is a moment
    // a careless page can fill from a query string.
    $moments = [];

    foreach ((new PricingLivewireServiceProvider(app()))->aliases() as $component) {
        foreach ((new ReflectionClass($component))->getProperties() as $property) {
            if (in_array($property->getName(), ['at', 'asOf', 'moment', 'now', 'timestamp', 'effectiveAt', 'pricedAt'], true)) {
                $moments[] = $component.'::$'.$property->getName();
            }
        }
    }

    expect($moments)->toBe([]);
});

it('prices at the server clock, so a closed promotion stays closed', function () {
    $book = priceBook();

    $book->update([
        'starts_at' => CarbonImmutable::now()->subDays(10),
        'ends_at' => CarbonImmutable::now()->subDay(),
    ]);

    pricePoint($book, 500);
    pricePoint(priceBook(), 2000);

    // The payload a shopper sends is identical whatever moment they wish it
    // were. Last week's sale is unreachable because there is no dial for it.
    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSee('20.00')
        ->assertDontSee('5.00');
});

it('does not let a channel-agnostic context pick up a channel-specific list', function () {
    // The `where('channel_id', null)` trap, from the presentation side: a
    // context naming no channel must match only channel-agnostic lists, not
    // every channel's. A storefront that resolved no channel must not be handed
    // the staff channel's prices.
    pricePoint(PriceList::factory()->ownedBy(TEAM)->forChannel(3)->priority(9)->create(), 100);
    pricePoint(priceBook(), 2000);

    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSee('20.00')
        ->assertDontSee('1.00');
});

it('never lets cost or margin reach the browser', function () {
    $book = priceBook();

    pricePoint($book, 2000)->update(['cost_minor' => 12345, 'map_minor' => 54321]);

    actor('trade');

    // Cost is the most commercially sensitive number a merchant holds, and the
    // domain keeps it out of its read models precisely because a presentation
    // package is the thing that serialises one without thinking. Neither the
    // figure nor its minor-unit form may appear anywhere in the markup.
    foreach ([PriceDisplay::class, PriceSavings::class, QuantityBreaks::class] as $component) {
        $html = Livewire::test($component, ['productId' => PRODUCT])->html();

        expect($html)
            ->not->toContain('12345')
            ->not->toContain('123.45')
            ->not->toContain('54321')
            ->not->toContain('543.21');
    }
});
