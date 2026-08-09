<?php

use Liberu\Ecommerce\Pricing\Models\PriceList;
use Liberu\Ecommerce\Pricing\Models\PricePoint;
use Liberu\PackageTestbench\PackageTestCase;
use Liberu\PackageTestbench\TestUser;
use Liberu\PackageTestbench\UsesTestUser;

uses(PackageTestCase::class, UsesTestUser::class)->in(__DIR__);

/** The team every merchant fixture belongs to unless a test says otherwise. */
const TEAM = 7;

/**
 * A product id.
 *
 * A bare integer, and it stays one: `liberusoftware/ecommerce-catalog` owns
 * products, is not a dependency of the domain module and is certainly not a
 * dependency of its presentation layer. A fixture that needed a Product model
 * would prove this package could not be installed without one.
 */
const PRODUCT = 4242;

/**
 * An authenticated shopper, optionally belonging to a customer group.
 *
 * Both `current_team_id` and `customer_group` are set in memory rather than
 * persisted: they belong to the host's users table, which a package under test
 * does not own, and both are read through `data_get` for exactly that reason.
 */
function actor(?string $customerGroup = null, ?int $teamId = TEAM): TestUser
{
    $user = TestUser::factory()->create();
    $user->current_team_id = $teamId;
    $user->customer_group = $customerGroup;

    test()->actingAs($user);

    return $user;
}

/**
 * An actor whose account is attached to no team.
 *
 * Not `actor(null, 0)`: zero is a team identifier, and the policy reads the
 * property's absence rather than its falsiness.
 */
function teamlessActor(): TestUser
{
    return actor(teamId: null);
}

/** A price book owned by a team, active and unnarrowed unless a test narrows it. */
function priceBook(int $teamId = TEAM, int $priority = 0): PriceList
{
    return PriceList::factory()->ownedBy($teamId)->priority($priority)->create();
}

/** One price point on a book: `$minor` from `$minQuantity` up. */
function pricePoint(PriceList $book, int $minor, int $minQuantity = 1, int $productId = PRODUCT): PricePoint
{
    return PricePoint::factory()
        ->forProduct($productId)
        ->tier($minQuantity, $minor)
        ->create(['price_list_id' => $book->getKey()]);
}

/**
 * Every field a component renders has a real label pointing at it.
 *
 * A placeholder is not a label: it disappears on the first keystroke and screen
 * readers are not obliged to read it. This walks the rendered markup rather than
 * trusting a per-view assertion, so a field added later without a label fails
 * here.
 */
function expectEveryFieldToBeLabelled(string $html): void
{
    preg_match_all('/<input\b[^>]*>/i', $html, $inputs);

    expect($inputs[0])->not->toBeEmpty();

    foreach ($inputs[0] as $input) {
        expect($input)->toMatch('/\sid="[^"]+"/');

        preg_match('/\sid="([^"]+)"/', $input, $id);

        expect($html)->toContain('for="'.$id[1].'"');
    }
}
