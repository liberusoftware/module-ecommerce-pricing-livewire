<?php

return [

    // Said while a price is being re-resolved. A spinner announces nothing, and
    // a stale number with no explanation announces the wrong thing.
    'loading' => 'Updating price…',

    'pagination' => [
        'previous' => 'Previous page',
        'next' => 'Next page',
    ],

    'price' => [
        'heading' => 'Price',
        'each' => ':amount :currency each',
        'total' => 'Total for :quantity: :amount :currency',
        'updated' => 'Price updated: :amount :currency each, :total :currency for :quantity.',

        // Never a blank. A price that renders as empty reads as free.
        'unavailable' => 'Price unavailable for this product.',
        'unavailable_here' => 'Not priced for this storefront.',

        'tax_inclusive' => 'Includes tax',
        'tax_exclusive' => 'Excludes tax',
        'tax_at' => 'Includes :percent% tax',
        'from_quantity' => 'This price applies from :quantity units.',
    ],

    'quantity' => [
        'label' => 'Quantity',
        'out_of_range' => 'Quantity must be between 1 and :max; priced at :used.',
    ],

    'breaks' => [
        'heading' => 'Quantity breaks',
        'quantity' => 'Quantity',
        'unit_price' => 'Price each',
        'from' => ':quantity or more',
        'single' => 'Any quantity',
        'empty' => 'This product has one price at every quantity.',
        'caption' => 'The price each at every quantity break, for this storefront.',
    ],

    'savings' => [
        'heading' => 'Saving',
        'was' => 'Was :amount :currency',
        'save' => 'Save :amount :currency',
        'percent' => 'Save :percent%',
        'none' => 'Not currently reduced.',
    ],

    'grid' => [
        'heading' => 'Prices',
        'product' => 'Product :id',
        'empty' => 'No products to price.',
    ],

    'book' => [
        'heading' => 'Price books',
        'empty' => 'Your team has no price books yet.',
        'code' => 'Code',
        'kind' => 'Kind',
        'status' => 'Status',
        'currency' => 'Currency',
        'priority' => 'Priority',
        'channel' => 'Channel',
        'customer_group' => 'Customer group',
        'market' => 'Market',
        'window' => 'Effective',
        'any' => 'Any',
        'always' => 'Always',
        'from' => 'From :starts',
        'until' => 'Until :ends',
        'between' => ':starts to :ends',
    ],

];
