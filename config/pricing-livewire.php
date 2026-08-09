<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Where a customer group comes from
    |--------------------------------------------------------------------------
    |
    | The single most valuable lever a shopper could pull. A trade or wholesale
    | group prices lower than retail, so a group that arrived from the browser
    | is a discount anybody can type.
    |
    | It is therefore never a mount parameter and never a bindable property. It
    | is read off the *authenticated actor*, server-side, on every mount, and the
    | property that holds it is `#[Locked]`. This key names the attribute to read
    | it from, because who belongs to a group is a customer question owned by
    | whichever module owns customers — `liberusoftware/ecommerce-pricing` holds
    | no customer-groups table and this package holds no opinion either.
    |
    | A guest resolves to `null`, which the resolver treats as "group-agnostic
    | lists only": the retail price. Absent identity must fall back to the
    | dearest legitimate price, never the cheapest.
    |
    */

    'customer_group_attribute' => env('PRICING_LIVEWIRE_CUSTOMER_GROUP_ATTRIBUTE', 'customer_group'),

    /*
    |--------------------------------------------------------------------------
    | The one dimension the shopper does choose
    |--------------------------------------------------------------------------
    |
    | Quantity is a legitimate input — a quantity break table that does not react
    | to quantity is a picture. It is bounded rather than trusted: a crafted
    | payload asking for two billion units is an integer overflow in a line total
    | and a denial of service in a break table, and neither is a price question.
    |
    | Out-of-range quantities are clamped and reported, not rejected: a shopper
    | who typed one too many zeroes still gets a price on the page.
    |
    */

    'max_quantity' => (int) env('PRICING_LIVEWIRE_MAX_QUANTITY', 100_000),

    /*
    |--------------------------------------------------------------------------
    | Rows a merchant's price book lists at once
    |--------------------------------------------------------------------------
    |
    | The ceiling on the URL-bound page size, not the default. A shareable link
    | asking for a hundred thousand rows is a denial of service with a bookmark.
    |
    */

    'max_per_page' => (int) env('PRICING_LIVEWIRE_MAX_PER_PAGE', 100),

];
