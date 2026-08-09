# Changelog

All notable changes to `liberusoftware/ecommerce-pricing-livewire` are
documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this package adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 0.1.0 — 2026-08-09

### Added

- Five reusable Livewire components and one full-page component over
  `liberusoftware/ecommerce-pricing`: `price-display`, `price-grid`,
  `quantity-breaks`, `price-savings`, `price-book` and `product-pricing`.
- A bounded component namespace, `module-ecommerce-pricing::`, registered through
  explicit aliases via both `Livewire::component()` and
  `Livewire::resolveMissingComponent()` — the second because Livewire 4's finder
  answers null for a namespaced name before consulting the registry, and
  `addNamespace()` cannot describe a package holding both `Components\` and
  `Pages\`.
- A theme-overridable view namespace and an English translation catalogue, both
  published under `module-ecommerce-pricing`.
- `config/pricing-livewire.php`: the actor attribute a customer group is read
  from, and the ceilings on quantity and page size.
- Loading, unpriced, not-reduced and out-of-range states rendered as sentences,
  each inside or beside a `role="status" aria-live="polite"` region, so a price
  never renders as a blank and a price that moves is announced.
- `docs/presentation.md`, `docs/runbook.md` and `docs/adoption.md`.

### Security

- Every dimension of the price context a shopper must not choose is `#[Locked]`
  and resolved server-side: `productId`, `productIds`, `channelId`, `currency`,
  `customerGroup`, `market`, `taxRateBasisPoints` and `announcement`. Quantity is
  the only writable dimension, and it is clamped rather than trusted.
- `customerGroup` is not a mount parameter anywhere in the package. It is read
  off the authenticated actor, because a mount parameter is what a careless page
  fills from `request()`. A guest resolves to `null` — group-agnostic lists only,
  which is the retail price. Absent identity gets the dearest legitimate price.
- The moment is not a property at all. There is no dial for pricing against a
  promotion that has closed.
- `tests/Feature/ContextSecurityTest.php` proves each dimension moves the price,
  that the browser cannot move it, and — by reflection over every registered
  alias — that the set of writable properties is exactly `quantity`, `perPage`
  and Livewire's own `paginators`. A component added later without a lock fails
  this rather than shipping a discount.
- Cost, margin and MAP are asserted absent from rendered markup.
- `price-book` refuses a guest and an actor with no team, rather than passing a
  null tenant to a query whose null means "every team's books".
