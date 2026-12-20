<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storefront image variants
    |--------------------------------------------------------------------------
    |
    | Max edge length in pixels. Variants are generated with high-quality
    | Lanczos resampling so text on product photos stays smooth when the
    | browser displays them smaller than the original upload.
    |
    */
    'variants' => [
        // Gallery strip / tiny previews (~2x for ~140–160px UI)
        'thumb' => 320,
        // Catalog cards, brand mosaic (~2x for ~400–450px UI)
        'card' => 900,
        // Product page main gallery
        'display' => 1600,
    ],

    'jpeg_quality' => 88,

];
