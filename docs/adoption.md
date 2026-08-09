# Adoption

What a host application does to install, enable and compose this package, and
what it has to own itself.

## Install

The domain module this package presents is not on Packagist. Composer honours
`repositories` only from the **root** manifest, so the composition adds it —
this package declaring the repository does not help its consumer:

```jsonc
"repositories": [
    { "type": "vcs", "url": "https://github.com/liberusoftware/module-ecommerce-pricing" },
    { "type": "vcs", "url": "https://github.com/liberusoftware/module-ecommerce-pricing-livewire" }
]
```

```bash
composer require liberusoftware/ecommerce-pricing-livewire:^0.1
```

Both entries come out once the packages are published to a registry the host
already reads.

### Why the domain package is in `require-dev` too

`Liberu\PackageTestbench\PackageTestCase` boots a sibling module's manifest
provider only when it is a **dev** requirement. A runtime `require` is a
statement about what the package needs; a dev requirement is a statement about
what it is tested against, and only the second may imply boot — otherwise
installing a module would enable one, which the fleet's enablement rule forbids.

Without the dev entry the domain provider never boots under test, the migrations
never run, and every component fails on a missing table.

## Enable

Installing is not enabling. This package ships no `extra.laravel.providers`, so
Composer boots nothing. The module registry does:

```dotenv
MODULES_ENABLED=ecommerce-pricing,ecommerce-pricing-livewire
```

Enable the domain module too. `ecommerce-pricing-livewire` alone gives you
components with no tables behind them.

## Wire the customer group

This is the one integration step that matters, and getting it wrong is a
discount rather than an error.

The components read the shopper's customer group off the authenticated actor,
through the attribute named in `pricing-livewire.customer_group_attribute`
(default `customer_group`). If the host's user model exposes the group under a
different name — an accessor, a relation flattened onto the model, a column —
point the config at it:

```php
// config/pricing-livewire.php
'customer_group_attribute' => 'trade_group_code',
```

Anything `data_get()` can reach works, including a dotted path such as
`customer.group.code`.

**Do not** pass the group in from a page. There is no mount parameter for it,
deliberately: see [presentation.md](presentation.md#why-customergroup-is-not-a-mount-parameter).

If the host cannot express the group as an attribute at all, leave the default.
Every shopper resolves to `null` and everybody sees retail pricing, which is
correct-but-limited rather than wrong.

## Compose the storefront

The host owns routes, layouts, navigation and the storefront's own notion of
which channel a request is on. It passes what it resolved:

```blade
<livewire:module-ecommerce-pricing::price-display
    :product-id="$product->id"
    :channel-id="$channel?->id"
    :currency="$channel?->currency"
    :market="$market"
/>
```

```php
Route::get('/products/{product}/pricing', ProductPricing::class)->name('pricing.product');
Route::get('/admin/price-books', PriceBook::class)->middleware(['auth'])->name('pricing.books');
```

Two rules for the composing page:

1. **Never fill a context parameter from the request.** `:channel-id="request('channel')"`
   hands the shopper back the dimension this package spent its design budget
   taking away from them. Pass the channel your storefront *resolved*.
2. The storefront components authorize nothing, because a storefront shows
   prices to guests. `price-book` is the exception; put it behind `auth`.

## Tax

Pass `tax-rate-basis-points` if the storefront stores net and displays gross, or
vice versa. The rate comes from whatever owns tax in the composition — in the
Ecommerce host, `App\Services\TaxCalculator`. This package never looks a rate up,
never knows a jurisdiction, and never compounds two.

`pricing.display_inclusive` (the domain module's config) decides which of net and
gross is the number on the page.

## What the host still owns

- Products. `product_id` is a bare integer here and is never dereferenced;
  `liberusoftware/ecommerce-catalog` owns the product.
- Channels, and resolving which one a request is on.
- Customers, and which group a customer belongs to.
- Tax rates.
- Layouts, routes, navigation, middleware and styling.
- Writing prices. This package is read-only; the domain module's actions are the
  write surface.

## Upgrading

`0.1.0` is the first release; there is nothing to upgrade from. The aliases,
their mount parameters and the locked-property set are the public interface, and
changing any of them will be a breaking release with a note here.
