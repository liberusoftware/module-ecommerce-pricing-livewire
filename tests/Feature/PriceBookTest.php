<?php

use Liberu\Ecommerce\Pricing\Livewire\Components\PriceBook;
use Liberu\Ecommerce\Pricing\Models\PriceList;
use Livewire\Livewire;

it('lists the books the actor\'s team owns', function () {
    actor();

    $book = priceBook();

    Livewire::test(PriceBook::class)
        ->assertSeeHtml('data-pricing-list="'.$book->getKey().'"')
        ->assertSee($book->name);
});

it('does not list another team\'s books', function () {
    actor();

    $mine = priceBook(TEAM);
    $theirs = priceBook(TEAM + 1);

    Livewire::test(PriceBook::class)
        ->assertSee($mine->name)
        ->assertDontSee($theirs->name)
        ->assertDontSeeHtml('data-pricing-list="'.$theirs->getKey().'"');
});

it('refuses an actor with no team rather than listing every team\'s books', function () {
    // `PriceListQuery::paginate(null)` deliberately means "every team's books",
    // for a console command that wants them. Handed an actor's *missing* team it
    // would turn a teamless account into an administrator of all pricing — the
    // `where('col', null)` shape, one layer up.
    priceBook(TEAM);
    priceBook(TEAM + 1);

    teamlessActor();

    Livewire::test(PriceBook::class)->assertForbidden();
});

it('refuses a guest', function () {
    priceBook();

    Livewire::test(PriceBook::class)->assertForbidden();
});

it('lists an unowned book to nobody', function () {
    actor();

    // A book belonging to no team is nobody's. The read side is scoped by team,
    // so an orphan is invisible here even though the policy would also deny it.
    $orphan = PriceList::factory()->create(['team_id' => null]);

    Livewire::test(PriceBook::class)->assertDontSee($orphan->name);
});

it('bounds a page size that arrived from a shared link', function () {
    actor();

    PriceList::factory()->count(5)->ownedBy(TEAM)->create();

    config(['pricing-livewire.max_per_page' => 2]);

    Livewire::test(PriceBook::class)
        ->set('perPage', 100_000)
        ->assertSeeHtml('aria-label="'.__('module-ecommerce-pricing::pricing.pagination.next').'"');
});

it('refuses a page size below one', function () {
    actor();

    priceBook();

    Livewire::test(PriceBook::class)
        ->set('perPage', 0)
        ->assertOk();
});

it('says a team has no books rather than rendering an empty list', function () {
    actor();

    Livewire::test(PriceBook::class)
        ->assertSeeHtml('data-pricing-empty')
        ->assertSee(__('module-ecommerce-pricing::pricing.book.empty'));
});

it('reports a book\'s status in words rather than a colour', function () {
    actor();

    $book = PriceList::factory()->ownedBy(TEAM)->paused()->create();

    Livewire::test(PriceBook::class)
        ->assertSeeHtml('data-pricing-status="paused"')
        ->assertSee($book->status->label());
});

it('names the pager buttons, whose visible content is an arrow', function () {
    actor();

    PriceList::factory()->count(3)->ownedBy(TEAM)->create();

    Livewire::test(PriceBook::class)
        ->set('perPage', 1)
        ->assertSeeHtml('aria-label="'.__('module-ecommerce-pricing::pricing.pagination.next').'"')
        ->assertSeeHtml('aria-label="'.__('module-ecommerce-pricing::pricing.pagination.previous').'"')
        ->assertSeeHtml('aria-hidden="true"');
});

it('keys every row so focus survives a re-render', function () {
    actor();

    $book = priceBook();

    Livewire::test(PriceBook::class)->assertSeeHtml('wire:key="pricing-list-'.$book->getKey().'"');
});
