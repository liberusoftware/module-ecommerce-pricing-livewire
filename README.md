# Ecommerce: Pricing Livewire

> This optional Livewire 4 presentation package provides interactive server-driven components for exactly one independent domain module. Components coordinate public queries/actions and presentation state; they do not own persistence, authorization decisions, tenancy, business rules, or theme identity. The package has no dependency on application `App\` classes.

[Software](https://liberusoftware.com) ·
[Hosting](https://liberuhosting.com) ·
[Services](https://liberuservices.com) ·
[Liberu Group](https://liberugroup.com)

![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white) ![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white) ![Livewire](https://img.shields.io/badge/Livewire-4-FB70A9)
[![Latest release](https://img.shields.io/github/v/release/liberusoftware/module-ecommerce-pricing-livewire?sort=semver)](https://github.com/liberusoftware/module-ecommerce-pricing-livewire/releases/latest) [![Tests](https://github.com/liberusoftware/module-ecommerce-pricing-livewire/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/liberusoftware/module-ecommerce-pricing-livewire/actions/workflows/tests.yml)

## Features

- Fully compatible with **Laravel 13**, **PHP 8.5**, and **Pest 5**.
- Built following the domain-driven design guidelines of the Liberu architecture.
- Reusable, presenting a clean public contract and boundaries.
- Adheres to the strict database, security, and authorization standards of Liberu.

## Requirements

- **PHP 8.5**
- **Composer 2**
- A supported database (e.g. MySQL, PostgreSQL, SQLite)

## The one thing to read before using this

These components are storefront-facing, which changes the threat model.

A price shown to a shopper is derived from a `PriceContext`, and
`liberusoftware/ecommerce-pricing` narrows on channel, customer group, market,
currency and the moment. A price list aimed at a trade group, a staff channel or
a closed promotion is cheaper than the retail one **by design**. Livewire makes
every public property an input: it travels to the browser and comes back as
whatever the browser felt like sending.

So a shopper who can steer any of those dimensions does not need to find a bug.
They ask, politely, to be priced as a wholesaler — and the module answers
correctly to a question nobody was entitled to ask.

**Quantity is the only dimension a shopper chooses here.** It is validated and
bounded rather than trusted. Everything else is `#[Locked]` *and* resolved
server-side:

| Dimension | Where it comes from | Protection |
| --- | --- | --- |
| `productId` / `productIds` | the composing page, at mount | `#[Locked]` |
| `channelId` | the composing page, from the storefront it already resolved | `#[Locked]` |
| `market` | the composing page | `#[Locked]` |
| `currency` | the page, or `pricing.default_currency` | `#[Locked]` |
| `customerGroup` | **the authenticated actor only** — never a parameter | `#[Locked]` |
| `taxRateBasisPoints` | whatever owns tax in the composition | `#[Locked]` |
| `announcement` | this package, and read out verbatim | `#[Locked]` |
| `at` | **not a property at all** — always the server clock | no dial exists |
| `quantity` | the shopper | clamped to `[1, pricing-livewire.max_quantity]` |

`customerGroup` cannot be passed in even by the host, because a mount parameter
is the thing a careless page fills from `request()`. It is read off the actor
through the attribute named in `pricing-livewire.customer_group_attribute`. A
guest resolves to `null`, which the resolver answers with group-agnostic lists
only: **absent identity gets the dearest legitimate price, never the cheapest.**

`at` is the strongest form of the same rule. A dimension with no property has
nothing to lock and nothing to tamper with, so a shopper cannot ask to be priced
during last month's sale.

All of this is asserted in `tests/Feature/ContextSecurityTest.php`, including a
reflection sweep over every registered component that fails if a *new* property
is added without a lock — the allow-list of writable properties is three names
long and the test names them.

## Quick start

The domain module this package presents is not published on Packagist, so a
composition adds its repository before requiring either:

```jsonc
"repositories": [
    { "type": "vcs", "url": "https://github.com/liberusoftware/module-ecommerce-pricing" }
]
```

```bash
composer require liberusoftware/ecommerce-pricing-livewire
```

Installing is not enabling. Both this package and the domain module it presents
are enabled by the module registry, which reads:

```dotenv
MODULES_ENABLED=ecommerce-pricing,ecommerce-pricing-livewire
```

Enabling only `ecommerce-pricing-livewire` installs components with no domain
behind them; enabling only `ecommerce-pricing` is a perfectly good headless
composition.

## Components

Every component is registered under one bounded namespace,
`module-ecommerce-pricing::`. The aliases are the package's public interface —
they are stable, and changing one is a breaking release.

| Alias | Props | What it is for |
| --- | --- | --- |
| `module-ecommerce-pricing::price-display` | `product-id`, and the optional context | One product's price and line total, reacting to a quantity the shopper controls. |
| `module-ecommerce-pricing::price-grid` | `product-ids`, and the optional context | Prices for a whole listing page in two queries, through `resolveMany()`. |
| `module-ecommerce-pricing::quantity-breaks` | `product-id`, and the optional context | The "buy 10, pay £3.50 each" ladder, with every rung re-resolved. |
| `module-ecommerce-pricing::price-savings` | `product-id`, and the optional context | The compare-at claim on its own: was, saved, and by what percent. |
| `module-ecommerce-pricing::price-book` | — | The price books the actor's team owns. The one merchant-facing surface. |
| `module-ecommerce-pricing::product-pricing` | `product-id`, and the optional context | Full page: the price, the saving and the ladder for one product. |

The optional context is `channel-id`, `currency`, `market` and
`tax-rate-basis-points`. There is deliberately no `customer-group` parameter and
no `at` parameter anywhere.

Used from a Blade view or an application route:

```blade
<livewire:module-ecommerce-pricing::price-display :product-id="$product->id" :channel-id="$channel?->id" />
<livewire:module-ecommerce-pricing::price-grid :product-ids="$products->pluck('id')->all()" />
```

```php
Route::get('/products/{product}/pricing', ProductPricing::class)->name('pricing.product');
```

Routes, layouts, navigation and middleware belong to the application composing
this package; the full-page component declares no layout of its own.

The storefront components are **not** authenticated, on purpose: a storefront
shows prices to shoppers who have not signed in. `price-book` is the exception
and denies a guest, a teamless actor and another team's books.

### Tax

This package never chooses a tax rate. `liberusoftware/ecommerce-pricing` is
explicit that it is not a tax engine, and neither is its presentation layer.
Pass `tax-rate-basis-points` — the rate the composition's own tax engine
calculated — and the components split net, tax and gross through the domain's
`PricePresenter`, which keeps `gross = net + tax` exactly. Pass nothing and the
stored amount is shown as stored, labelled with whether tax is in it.

### What never reaches the browser

Cost, margin and MAP. Cost is the most commercially sensitive number a merchant
holds; a MAP is a supplier's contractual floor. The domain keeps all three out of
its read models because a presentation package is the thing that serialises one
without thinking, and this package does not go looking for a way around it —
there is a test asserting the figures appear nowhere in the rendered markup.

## Overriding a view

The package ships functional, unstyled markup; a theme owns the final
presentation. Publish the views and edit the copy:

```bash
php artisan vendor:publish --tag=module-ecommerce-pricing-views
php artisan vendor:publish --tag=module-ecommerce-pricing-translations
php artisan vendor:publish --tag=module-ecommerce-pricing-config
```

A published view may own every class, token and element in the file. What it
must not drop is the accessible plumbing — the label association, the error
wiring, the live region, and above all the fact that **every state renders
words**. A price area that goes blank while a request is in flight reads as
free.

## Documentation

- [Presentation documentation](docs/presentation.md) — component inventory and
  aliases, per-component state and what is URL-bound, the context rules, theme
  overrides and translations.
- [Runbook](docs/runbook.md) — what this package looks like when it goes wrong in
  production, and what the operator does about it.
- [Adoption and upgrade guidance](docs/adoption.md) — installing, enabling,
  routing, dependency pinning and what a host must do to adopt it.
- [Changelog](CHANGELOG.md) — release notes.
- [Liberu Main Documentation](https://github.com/liberusoftware/documentation)
- [Architecture & Standards Index](https://github.com/liberusoftware/documentation/tree/main/architecture)

## Related Liberu Projects

| Project | Repository | Purpose |
| --- | --- | --- |
| **Boilerplate** | [liberusoftware/boilerplate-laravel](https://github.com/liberusoftware/boilerplate-laravel) | Shared Laravel application foundation and reference composition |
| **CMS** | [liberu-cms/cms-laravel](https://github.com/liberu-cms/cms-laravel) | Structured content, publishing, media, multisite, and headless delivery |
| **CRM** | [liberu-crm/crm-laravel](https://github.com/liberu-crm/crm-laravel) | Customer data, sales, marketing, service, and customer success |
| **Billing** | [liberu-billing/billing-laravel](https://github.com/liberu-billing/billing-laravel) | Products, subscriptions, invoicing, payments, and provisioning |
| **Accounting** | [liberu-accounting/accounting-laravel](https://github.com/liberu-accounting/accounting-laravel) | Ledgers, banking, tax, expenses, close, and financial reporting |
| **Ecommerce** | [liberu-ecommerce/ecommerce-laravel](https://github.com/liberu-ecommerce/ecommerce-laravel) | Catalog, checkout, orders, fulfillment, returns, B2B, and omnichannel commerce |
| **Control Panel** | [liberu-control-panel/control-panel-laravel](https://github.com/liberu-control-panel/control-panel-laravel) | Hosting, infrastructure, DNS, mail, databases, backups, and security operations |
| **Automation** | [liberu-automation/automation-laravel](https://github.com/liberu-automation/automation-laravel) | Governed workflows, provider-neutral AI, approvals, and connectors |

## Security

Please do not report security vulnerabilities through public GitHub issues.
Follow our [Security Policy](https://github.com/liberusoftware/documentation/blob/main/architecture/SECURITY.md) for private reporting and supported versions.

## License

This project is open-source software. You may use, modify, and distribute it
under the terms described in [LICENSE.md](LICENSE.md).

The linked license text is authoritative; this summary is not legal advice.

## Feedback and contributing

Feedback and contributions are welcome. You can help by reporting reproducible
bugs, proposing focused enhancements, improving documentation or translations,
and submitting tested code changes.

Before contributing, please read [CONTRIBUTING.md](https://github.com/liberusoftware/documentation/blob/main/standards/CONTRIBUTING.md) and our
[Code of Conduct](https://github.com/liberusoftware/documentation/blob/main/architecture/CODE_OF_CONDUCT.md). Search existing issues first, then use
the appropriate issue template. Pull requests should explain the problem and
approach, remain focused, include or update tests, pass the required workflows,
and document user-visible or breaking changes.

## Contributors

Thank you to everyone who helps improve Liberu.

<a href="https://github.com/liberusoftware/module-ecommerce-pricing-livewire/graphs/contributors">
  <img src="https://contrib.rocks/image?repo=liberusoftware/module-ecommerce-pricing-livewire" alt="Contributors to liberusoftware/module-ecommerce-pricing-livewire">
</a>

[View the full contributors graph](https://github.com/liberusoftware/module-ecommerce-pricing-livewire/graphs/contributors).
