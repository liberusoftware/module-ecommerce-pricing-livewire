<?php

namespace Liberu\Ecommerce\Pricing\Livewire\Components;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Liberu\Ecommerce\Pricing\Data\PriceListData;
use Liberu\Ecommerce\Pricing\Models\PriceList;
use Liberu\Ecommerce\Pricing\Queries\PriceListQuery;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The price books the actor's team owns — the one merchant-facing surface in an
 * otherwise storefront package.
 *
 * It is here because the storefront components are read-only and unauthenticated
 * by design, and a package with no authenticated surface has nowhere to prove
 * its tenancy behaviour. This is that surface: an actor sees their own team's
 * books and nobody else's.
 *
 * The team comes from the actor and never from a property. A tenant identifier
 * that arrives over the wire is a tenant identifier the browser chose.
 *
 * It shows the *books*, not the prices in them. Cost and margin live on a price
 * point and are the numbers a merchant least wants shared; the domain keeps them
 * out of `PricePointData` for that reason, and this package does not go looking
 * for a way around it.
 */
class PriceBook extends Component
{
    use WithPagination;

    /**
     * Page size, bound to the URL so a link can be shared.
     *
     * Untrusted like any other public property — `int` stops the obvious abuse
     * and {@see perPage()} stops the rest, because a shared link asking for a
     * hundred thousand rows is a denial of service with a bookmark.
     */
    #[Url]
    public int $perPage = 25;

    public function mount(): void
    {
        $this->guard();
    }

    /** @return LengthAwarePaginator<int, PriceListData> */
    #[Computed]
    public function lists(): LengthAwarePaginator
    {
        // Re-asked per render rather than only at mount: a team can change under
        // a long-lived component, and a check that ran once is a check that
        // stopped being true.
        $teamId = $this->guard();

        return app(PriceListQuery::class)->paginate($teamId, $this->perPage());
    }

    public function render(): View
    {
        return view('module-ecommerce-pricing::livewire.price-book');
    }

    /**
     * The team this actor may read, or a denial.
     *
     * The null team is refused explicitly rather than passed along.
     * `PriceListQuery::paginate(null)` deliberately means "every team's books",
     * for a console command that wants them — handing it an actor's *missing*
     * team would turn a teamless account into an administrator of the whole
     * fleet's pricing. The policy already says no; this makes the answer
     * impossible to get wrong if the policy ever changes.
     */
    private function guard(): int
    {
        $actor = $this->actor();
        $teamId = data_get($actor, 'current_team_id');

        if (! is_numeric($teamId) || ! Gate::forUser($actor)->allows('viewAny', PriceList::class)) {
            abort(403);
        }

        return (int) $teamId;
    }

    /**
     * Fails closed rather than returning null. A merchant surface reached
     * without an actor is a composition mistake in the host, and rendering
     * something harmless-looking would hide it until it was in production.
     */
    private function actor(): Authenticatable
    {
        $actor = auth()->user();

        if ($actor === null) {
            abort(403);
        }

        return $actor;
    }

    private function perPage(): int
    {
        return max(1, min((int) config('pricing-livewire.max_per_page', 100), $this->perPage));
    }
}
