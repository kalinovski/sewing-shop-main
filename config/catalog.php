<?php

return [

    'sql_path' => base_path('docs/data/catalog.sql'),
    'images_path' => base_path('docs/data/images'),
    'storage_prefix' => 'products',

    // Legacy IDs with the same Etsy listing — skip on import.
    'skip_legacy_ids' => [7, 14],

    // Mark as free patterns (empty until configured).
    'free_legacy_ids' => [],

    // Optional per-product category overrides (legacy_id => [category codes]).
    'category_overrides' => [
        1 => ['pouches'],
        2 => ['bags', 'pouches'],
        3 => ['pouches'],
        4 => ['home-accessories'],
        5 => ['pouches'],
        6 => ['bundles', 'pouches'],
        8 => ['pouches', 'bags'],
        9 => ['bundles', 'pouches'],
        10 => ['pouches', 'home-accessories'],
        11 => ['organizers'],
        12 => ['organizers'],
        13 => ['bundles', 'organizers'],
        15 => ['bundles', 'pouches'],
        16 => ['bundles', 'home-accessories'],
    ],

];
