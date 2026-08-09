<?php

use Liberu\Ecommerce\Pricing\Livewire\Components\PriceBook;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceDisplay;
use Liberu\Ecommerce\Pricing\Livewire\PricingLivewireServiceProvider;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Livewire;

/**
 * What a component carries between requests, who may change it, and whether it
 * can still be mounted at all.
 *
 * Asserted by reflection rather than by rendering: a component that quietly
 * stops being mountable, or grows a required constructor argument, fails no
 * rendering test — it fails in the host, at the one call site nobody ran.
 */
it('keeps every registered component a mountable Livewire component', function () {
    foreach ((new PricingLivewireServiceProvider(app()))->aliases() as $alias => $component) {
        $reflection = new ReflectionClass($component);

        expect($reflection->isSubclassOf(Component::class))->toBeTrue($alias.' is not a Livewire component.')
            ->and($reflection->isAbstract())->toBeFalse($alias.' is abstract.')
            ->and($reflection->hasMethod('mount'))->toBeTrue($alias.' has no mount().')
            ->and($reflection->getMethod('mount')->isPublic())->toBeTrue($alias.' cannot be mounted.')
            ->and($reflection->getMethod('render')->isPublic())->toBeTrue($alias.' cannot be rendered.');
    }
});

it('asks a host for nothing at mount but the subject', function () {
    foreach ((new PricingLivewireServiceProvider(app()))->aliases() as $alias => $component) {
        $required = array_filter(
            (new ReflectionClass($component))->getMethod('mount')->getParameters(),
            static fn (ReflectionParameter $parameter): bool => ! $parameter->isOptional(),
        );

        // Every dimension beyond the subject is optional, so adding one is not a
        // breaking change and a host that knows only the product id can still
        // mount. More than one required parameter means the surface moved.
        expect(count($required))->toBeLessThanOrEqual(1, $alias.' requires more than a subject at mount.');
    }
});

it('binds exactly one property to the URL, and bounds it', function () {
    $bound = [];

    foreach ((new PricingLivewireServiceProvider(app()))->aliases() as $component) {
        foreach ((new ReflectionClass($component))->getProperties() as $property) {
            if ($property->getAttributes(Url::class) !== []) {
                $bound[] = $component.'::$'.$property->getName();
            }
        }
    }

    // A URL-bound property is the most exposed input a component has: it arrives
    // from a link somebody else wrote. There is one, and PriceBookTest holds it
    // to the configured ceiling. `WithPagination`'s own page state is Livewire's
    // URL surface, not this package's.
    $bound = array_values(array_filter($bound, static fn (string $property): bool => ! str_ends_with($property, '::$paginators')));

    expect($bound)->toBe([PriceBook::class.'::$perPage']);
});

it('announces a price change for exactly one render and then stops', function () {
    $book = priceBook();

    pricePoint($book, 2000, 1);
    pricePoint($book, 1500, 10);

    // A live region announces *changes*. Carrying the sentence into the next
    // request would re-announce a price that moved two clicks ago.
    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSet('announcement', '')
        ->set('quantity', 10)
        ->assertSee(__('module-ecommerce-pricing::pricing.price.updated', [
            'amount' => '15.00',
            'currency' => 'USD',
            'quantity' => 10,
            'total' => '150.00',
        ]))
        ->call('$refresh')
        ->assertSet('announcement', '');
});

it('announces that a product became unpriced rather than falling silent', function () {
    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->set('quantity', 5)
        ->assertSet('announcement', __('module-ecommerce-pricing::pricing.price.unavailable'));
});

it('resolves the customer group once, at mount, and not from the payload', function () {
    pricePoint(priceBook(), 2000);

    $user = actor('trade');

    $component = Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSet('customerGroup', 'trade');

    // Changing the actor's group underneath a mounted component does not move
    // the price: the dimension was fixed server-side when the component was
    // built, and nothing in the round trip re-reads it.
    $user->customer_group = 'wholesale';

    $component->set('quantity', 2)->assertSet('customerGroup', 'trade');
});

it('treats an actor with a blank customer group as a retail shopper', function () {
    pricePoint(priceBook(), 2000);

    actor('   ');

    // A host storing an empty string for "no group" would otherwise narrow every
    // context to lists whose group is literally blank — which is no list at all,
    // and every price on the storefront would vanish.
    Livewire::test(PriceDisplay::class, ['productId' => PRODUCT])
        ->assertSet('customerGroup', null)
        ->assertSee('20.00');
});
