<?php

namespace Liberu\Ecommerce\Pricing\Livewire;

use Illuminate\Support\ServiceProvider;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceBook;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceDisplay;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceGrid;
use Liberu\Ecommerce\Pricing\Livewire\Components\PriceSavings;
use Liberu\Ecommerce\Pricing\Livewire\Components\QuantityBreaks;
use Liberu\Ecommerce\Pricing\Livewire\Pages\ProductPricing;
use Livewire\Livewire;

/**
 * Registers this package's bounded Livewire namespace.
 *
 * Aliases are explicit rather than discovered. A directory scan resolves
 * whatever happens to be on disk, so moving a class or adding one silently
 * changes a public interface; this list is the interface, and changing it is a
 * diff somebody reviews.
 *
 * Registered by `ModuleManagerServiceProvider` from `module.json`, never by
 * Composer discovery — the package ships no `extra.laravel.providers`, so an
 * install boots nothing until the deployment names the module in
 * `MODULES_ENABLED`.
 */
class PricingLivewireServiceProvider extends ServiceProvider
{
    /**
     * The one namespace this package owns, for components, views and
     * translations alike. It drops the `-livewire` suffix and keeps the
     * ownership prefix, per LIVEWIRE.md §3.
     */
    public const NAMESPACE = 'module-ecommerce-pricing';

    /**
     * The package's public component surface.
     *
     * @var array<string, class-string>
     */
    private const COMPONENTS = [
        'price-display' => PriceDisplay::class,
        'price-grid' => PriceGrid::class,
        'quantity-breaks' => QuantityBreaks::class,
        'price-savings' => PriceSavings::class,
        'price-book' => PriceBook::class,
        'product-pricing' => ProductPricing::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pricing-livewire.php', 'pricing-livewire');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', self::NAMESPACE);
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', self::NAMESPACE);

        $aliases = $this->aliases();

        // Two halves of the same registration, and both are needed.
        //
        // `component()` is the name a class reports as — it is what a rendered
        // component calls itself and what `Livewire::test(SomeClass::class)`
        // resolves back to, so without it the public name of a component would
        // be derived from wherever its file happens to sit.
        //
        // `resolveMissingComponent()` is the other direction. Livewire 4's
        // `Finder::resolveClassComponentClassName()` returns null for a
        // `namespace::name` *before* it consults the explicit registry, and
        // `addNamespace()` maps one Livewire namespace onto exactly one class
        // namespace — which fails the moment a package has both `Components\`
        // and `Pages\`, as this one deliberately does. So the alias table
        // answers instead, and the map is the public interface rather than a
        // consequence of the directory layout.
        foreach ($aliases as $alias => $component) {
            Livewire::component($alias, $component);
        }

        Livewire::resolveMissingComponent(
            static fn (string $name): ?string => $aliases[$name] ?? null,
        );

        // Publishing views is how a theme overrides one without forking the
        // package. Translations publish separately because a deployment that
        // wants its own wording rarely wants its own markup as well.
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/'.self::NAMESPACE),
        ], self::NAMESPACE.'-views');

        $this->publishes([
            __DIR__.'/../resources/lang' => lang_path('vendor/'.self::NAMESPACE),
        ], self::NAMESPACE.'-translations');

        $this->publishes([
            __DIR__.'/../config/pricing-livewire.php' => config_path('pricing-livewire.php'),
        ], self::NAMESPACE.'-config');
    }

    /**
     * The component table, keyed by the fully qualified alias.
     *
     * @return array<string, class-string>
     */
    public function aliases(): array
    {
        $aliases = [];

        foreach (self::COMPONENTS as $alias => $component) {
            $aliases[self::NAMESPACE.'::'.$alias] = $component;
        }

        return $aliases;
    }
}
