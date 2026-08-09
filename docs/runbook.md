# Runbook

What this package looks like when it goes wrong in production, and what the
operator does about it.

Ordered roughly by how often it happens.

## Every product shows "Price unavailable"

The storefront renders, the components render, and nothing has a price.

Almost always one of three things, in this order:

1. **The domain module is not enabled.** `MODULES_ENABLED` names
   `ecommerce-pricing-livewire` but not `ecommerce-pricing`. Components with no
   tables behind them. Check `php artisan module:list`.
2. **The currency does not match any list.** The page passed `currency` (or the
   default `pricing.default_currency`) as something no active price list uses.
   Lists are matched on exact ISO 4217 code and this module holds no exchange
   rates, so `EUR` never falls back to `USD`.
3. **No list is *effective*.** Status and window are separate questions: a list
   is `active` when the merchant intends it to be used, and effective when active
   **and** inside `starts_at`/`ends_at`. A book scheduled for next week prices
   nothing today, correctly.

Confirm from a console, where none of the presentation is involved:

```php
app(Liberu\Ecommerce\Pricing\Contracts\ResolvesPrices::class)->resolve(
    new Liberu\Ecommerce\Pricing\Values\PriceContext(productId: 123, currency: 'GBP'),
);
```

Null there means the domain has no answer and the UI is reporting it faithfully.

## Every shopper is being priced at retail, including trade customers

The customer group is not resolving. It is read off the **authenticated actor**
through `pricing-livewire.customer_group_attribute`, and there is no other route
into it by design.

Check, as the affected user:

```php
data_get(auth()->user(), config('pricing-livewire.customer_group_attribute'));
```

- `null` — the host's user model does not expose the group under that name. Point
  the config at the right attribute; see
  [adoption.md](adoption.md#wire-the-customer-group).
- an empty string — treated as no group on purpose. A blank would otherwise
  narrow every context to lists whose group is literally `''`, which is no list,
  and every price on the site would vanish instead of one customer's discount.
- the right code, but still retail — then no *list* names that group, or the list
  that does is not effective. Back to the section above.

A guest being priced at retail is not a fault. It is the fail-safe direction.

## A shopper reports being priced too cheaply

Take this seriously and check the composition before the package.

The one way this happens without a bug is a **composing page filling a context
parameter from the request**:

```blade
{{-- Wrong. This hands the shopper the dimension back. --}}
<livewire:module-ecommerce-pricing::price-display :channel-id="request('channel')" />
```

Grep the host's Blade for `request(` and `$_GET` near a `module-ecommerce-pricing`
tag. Every context parameter must come from something the *server* resolved.

The package's own side is asserted: `tests/Feature/ContextSecurityTest.php`
proves each dimension is `#[Locked]`, that a tampered payload is refused, and —
by reflection — that the only writable properties in the whole package are
`quantity`, `perPage` and Livewire's `paginators`.

## `Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException` in the logs

This is the defence working, not a fault. Something sent an update for a locked
property.

Two causes worth telling apart:

- **A crafted payload.** Expected on a public storefront; the request was
  refused and the price did not move. Rate-limit the endpoint if the volume is a
  nuisance, but nothing here needs fixing.
- **A host page trying to change a dimension after mount** — for example a
  wire:model on `channelId` when a shopper switches storefront. That is not
  supported and must not be: re-mount the component with the new channel (a
  `wire:key` change is enough) rather than mutating it.

## `Unable to find component: [module-ecommerce-pricing::…]`

The provider did not boot, or the alias is misspelt.

Aliases are explicit and there are exactly six; `PricingLivewireServiceProvider::aliases()`
is the list. If the alias is right, the module is not enabled — this package
ships no `extra.laravel.providers`, so Composer alone registers nothing.

Note that a namespaced alias resolves through `Livewire::resolveMissingComponent()`
rather than Livewire's finder: the finder returns null for `namespace::name`
before consulting the registry, and `addNamespace()` cannot describe a package
holding both `Components\` and `Pages\`. If a fork replaced that registration
with `addNamespace()`, half the aliases stop resolving — the pages first.

## A 403 from the price book

Working as intended, in three cases:

- a guest — put the route behind `auth`;
- an actor with no `current_team_id` — refused deliberately, because the read
  query's null tenant means "every team's books";
- a book belonging to another team — never listed, so a 403 here means the actor
  changed teams under a live component. Re-mount.

Storefront components never 403. If one does, it is not one of ours.

## A listing page got slow

`price-grid` resolves in two queries however many products it holds; a page
mounting one `price-display` per tile resolves twice per tile. If a category page
crawls, check which of the two it is using.

`quantity-breaks` costs one resolve per rung by design — the rung prices are
re-resolved so the table cannot overstate. That is a handful of queries per
product page, and a problem only if a listing page renders many ladders at once,
which it should not.

## A theme upgrade broke accessibility

Published views own their markup, and a redesign drops things. The failure is
silent to sighted users: a live region that no longer wraps the loading text, a
label detached from the quantity field, a price area that goes blank mid-request
and reads as free.

Run the package's own suite against the published views, or diff them against
`resources/views/livewire/` in the tagged release. `tests/Feature/AccessibilityTest.php`
is the specification.

## Prices changed at midnight and nobody expected it

`ends_at` is **exclusive**, and the moment is always the server clock — there is
no property anywhere in this package that supplies a time. A list ending at
midnight and one starting there never both own the handover instant, which is the
intended behaviour and is why a promotion stops precisely when it says it does.

If the change was an hour out, the application timezone is the thing to look at,
not this package.
