<div>
    <h2>{{ __('module-ecommerce-pricing::pricing.book.heading') }}</h2>

    <p role="status" aria-live="polite">
        <span wire:loading data-pricing-loading>{{ __('module-ecommerce-pricing::pricing.loading') }}</span>
    </p>

    @forelse ($this->lists as $list)
        <article wire:key="pricing-list-{{ $list->id }}" data-pricing-list="{{ $list->id }}">
            <h3>{{ $list->name }}</h3>

            {{-- Status and kind are words, not colours or icons. A book that is
                 paused looks exactly like one that is active to anybody reading
                 a badge by hue. --}}
            <dl>
                <dt>{{ __('module-ecommerce-pricing::pricing.book.code') }}</dt>
                <dd>{{ $list->code }}</dd>

                <dt>{{ __('module-ecommerce-pricing::pricing.book.status') }}</dt>
                <dd data-pricing-status="{{ $list->status->value }}">{{ $list->status->label() }}</dd>

                <dt>{{ __('module-ecommerce-pricing::pricing.book.kind') }}</dt>
                <dd>{{ $list->kind->label() }}</dd>

                <dt>{{ __('module-ecommerce-pricing::pricing.book.currency') }}</dt>
                <dd>{{ $list->currency }}</dd>

                <dt>{{ __('module-ecommerce-pricing::pricing.book.priority') }}</dt>
                <dd>{{ $list->priority }}</dd>

                <dt>{{ __('module-ecommerce-pricing::pricing.book.channel') }}</dt>
                <dd>{{ $list->channelId ?? __('module-ecommerce-pricing::pricing.book.any') }}</dd>

                <dt>{{ __('module-ecommerce-pricing::pricing.book.customer_group') }}</dt>
                <dd>{{ $list->customerGroup ?? __('module-ecommerce-pricing::pricing.book.any') }}</dd>

                <dt>{{ __('module-ecommerce-pricing::pricing.book.market') }}</dt>
                <dd>{{ $list->market ?? __('module-ecommerce-pricing::pricing.book.any') }}</dd>

                <dt>{{ __('module-ecommerce-pricing::pricing.book.window') }}</dt>
                <dd>
                    @if ($list->startsAt !== null && $list->endsAt !== null)
                        {{ __('module-ecommerce-pricing::pricing.book.between', ['starts' => $list->startsAt, 'ends' => $list->endsAt]) }}
                    @elseif ($list->startsAt !== null)
                        {{ __('module-ecommerce-pricing::pricing.book.from', ['starts' => $list->startsAt]) }}
                    @elseif ($list->endsAt !== null)
                        {{ __('module-ecommerce-pricing::pricing.book.until', ['ends' => $list->endsAt]) }}
                    @else
                        {{ __('module-ecommerce-pricing::pricing.book.always') }}
                    @endif
                </dd>
            </dl>
        </article>
    @empty
        <p data-pricing-empty>{{ __('module-ecommerce-pricing::pricing.book.empty') }}</p>
    @endforelse

    {{-- A hand-rolled pager rather than $paginator->links(): the package ships no
         styling, and the two controls it needs are two buttons. They are buttons
         so they are tab-reachable and Enter/Space-operable, and each carries a
         name of its own because "«" is not one. --}}
    @if ($this->lists->hasPages())
        <nav aria-label="{{ __('module-ecommerce-pricing::pricing.book.heading') }}">
            <button
                type="button"
                wire:click="previousPage"
                aria-label="{{ __('module-ecommerce-pricing::pricing.pagination.previous') }}"
                @disabled($this->lists->onFirstPage())
            >
                <span aria-hidden="true">&laquo;</span>
            </button>

            <button
                type="button"
                wire:click="nextPage"
                aria-label="{{ __('module-ecommerce-pricing::pricing.pagination.next') }}"
                @disabled(! $this->lists->hasMorePages())
            >
                <span aria-hidden="true">&raquo;</span>
            </button>
        </nav>
    @endif
</div>
