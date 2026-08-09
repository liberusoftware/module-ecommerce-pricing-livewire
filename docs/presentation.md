# Presentation

The component inventory, the state each one carries, who is allowed to change
it, and how a theme takes the markup over.

## The context rules

Everything in this package prices through
`Liberu\Ecommerce\Pricing\Values\PriceContext`, built in one place —
`Concerns\PricesForShopper::contextFor()` — and nowhere else. That is the whole
security design: one constructor, and a rule per argument.

| Dimension | Source | Writable by the browser? |
| --- | --- | --- |
| `productId` / `productIds` | mount parameter | no — `#[Locked]` |
| `currency` | mount parameter, else `pricing.default_currency` | no — `#[Locked]` |
| `quantity` | **the shopper** | yes, clamped to `[1, pricing-livewire.max_quantity]` |
| `channelId` | mount parameter | no — `#[Locked]` |
| `customerGroup` | the authenticated actor, via `pricing-livewire.customer_group_attribute` | no — `#[Locked]`, and not a mount parameter either |
| `market` | mount parameter | no — `#[Locked]` |
| `at` | never supplied; the resolver uses the server clock | there is no property |

Two more locked properties are not context dimensions but would be just as
damaging loose:

- `taxRateBasisPoints` — zeroing it takes the VAT off the number on the page.
- `announcement` — it is read out verbatim by a screen reader, so a browser that
  could set it could put "your card was declined, call this number" in a
  shopper's ear. It is cleared on every hydration, so it announces once.

### Why `customerGroup` is not a mount parameter

Every other dimension is passed in by the composing page, which is server-side
and trustworthy. A customer group is different only in how attractive it is: it
is the lever that turns retail into wholesale. A mount parameter for it is the
thing a page eventually fills from `request()->query('group')` in a hurry, and
that mistake is invisible in review because the property is still locked.

So there is no parameter. Each component resolves the group from the actor for
itself, which also means a page cannot hand its children a group it did not get
from the actor either.

A guest resolves to `null`. The resolver's null guard makes a null group match
only group-agnostic lists — the retail price — so an unauthenticated shopper
gets the dearest legitimate price rather than the pick of every group's.

## Components

### `module-ecommerce-pricing::price-display`

One product's unit price and line total, with a quantity control.

| State | Locked | URL | Notes |
| --- | --- | --- | --- |
| `productId` | yes | no | |
| `quantity` | **no** | no | clamped; out of range is reported and still priced |
| context dimensions | yes | no | see above |

Renders the tier note (`This price applies from N units`) when the winning point
is not the first rung, the compare-at when the product is reduced, and the tax
position in words. When nothing prices the product it renders a sentence saying
so — never an empty element.

Announces the new price on every quantity change, including the total, because
the number a shopper cares about changes for a reason (a tier boundary) they
cannot see.

### `module-ecommerce-pricing::price-grid`

Prices for a whole listing page.

`productIds` is locked and cast to integers at mount. Resolution goes through
`ResolvesPrices::resolveMany()`, which answers in two queries however long the
page is; there is a test asserting the query count does not grow with the row
count.

The view iterates the **ids**, not the resolved prices. The domain's contract
omits unpriced products from the result rather than returning null for them, so
a view walking the result would silently drop tiles.

### `module-ecommerce-pricing::quantity-breaks`

The quantity-break ladder for one product.

The floors come from `PriceListQuery::tiersFor()` on the list that prices this
shopper at a single unit. Each rung's **amount** is then re-resolved through
`ResolvesPrices`, so the table never quotes a number the resolver would not — a
promotional list can undercut the base list's own tier, and a table built from
rows alone would quote the worse price.

Its known limit runs the other way: a tier that exists only in a list which does
not win at one unit contributes no floor, so a ladder can be shorter than the set
of reachable prices. Reading every candidate list's floors needs a query the
domain does not expose, and a short ladder under-promises rather than over-.

Marked up as a real `<table>` with `<caption>`, `<th scope="col">` and
`<th scope="row">`: a grid of divs announces "3.50" with no idea what it is the
price of.

### `module-ecommerce-pricing::price-savings`

The compare-at claim on its own, for a listing tile that wants the badge without
the quantity control.

Derived only from the resolved price's own `compare_at`. Nothing here subtracts
one list's price from another's to manufacture a discount. The percentage is
rounded **down**: "save 20%" when the true figure is 19.6% overstates the offer,
and an overstated discount is the one a regulator reads.

A price that is not reduced renders an explicit "not currently reduced" marker,
so a theme can tell that from a component that failed to render.

### `module-ecommerce-pricing::price-book`

The price books the actor's team owns — the one merchant-facing surface, and the
one that authorizes.

| State | Locked | URL | Notes |
| --- | --- | --- | --- |
| `perPage` | no | **yes** | clamped to `[1, pricing-livewire.max_per_page]` |

It denies a guest and an actor with no team. The null team is refused explicitly
rather than passed along: `PriceListQuery::paginate(null)` deliberately means
"every team's books", for a console command that wants them, and handing it an
actor's *missing* team would turn a teamless account into an administrator of all
pricing.

It shows books, not the prices in them, so cost and margin have no route to this
surface either.

### `module-ecommerce-pricing::product-pricing`

Full page: the price, the saving and the ladder for one product.

Declares no layout — the application composing this package owns layouts, routes
and navigation, and a package naming a layout view would only install into an
application that happens to have one by that name. Starts at `<h1>` so a screen
reader's heading list is the page outline.

Deliberately unauthenticated. It passes the context down to its children as
mount parameters, and — note — does not pass a customer group, because there is
no parameter to pass one through.

## Events

None. Every component in this package is read-only: there is no write surface, so
there is nothing to tell anybody about. A composition that needs to react to a
price changing subscribes to the domain module's own events
(`PricePointSet`, `PriceListStatusChanged`, …), which fire wherever the change
came from rather than only when it came from this UI.

## Themes and translations

```bash
php artisan vendor:publish --tag=module-ecommerce-pricing-views
php artisan vendor:publish --tag=module-ecommerce-pricing-translations
php artisan vendor:publish --tag=module-ecommerce-pricing-config
```

A published view owns every class, token and element in the file. It must keep:

- the `for`/`id` association on the quantity field, and
  `aria-invalid`/`aria-describedby` when it is out of range;
- one `role="status" aria-live="polite"` region per component, with the
  `wire:loading` text **inside** it;
- the `wire:key` on every repeated row;
- an accessible name on any control whose visible content is a glyph;
- a rendered sentence for every state — unpriced, not reduced, empty, loading.

`tests/Feature/AccessibilityTest.php` asserts all of these from rendered markup,
so a theme that drops one fails a test rather than a shopper.
