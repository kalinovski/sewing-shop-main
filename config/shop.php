<?php

return [

    'name' => env('SHOP_NAME', 'Beginner Sewing Studio'),
    'tagline' => env('SHOP_TAGLINE', 'Sew simple · Create beautiful'),

    'announcement' => env(
        'SHOP_ANNOUNCEMENT',
        'Instant PDF download · Free pattern with every newsletter signup'
    ),

    // Rotating messages in the grey top strip (first one is shown without JS).
    'announcements' => [
        'Instant PDF download — start sewing today',
        'Every pattern comes with a step-by-step video tutorial',
        'Instructions in several languages · A4 and US Letter',
        'Prefer Etsy? Every pattern can also be bought there',
    ],

    // Print formats shown on a pattern page when the pattern has none of its own (products.print_formats).
    'print_formats_default' => 'A4, US Letter',

    'footer' => [
        'description' => 'Easy PDF patterns and video tutorials for people learning to sew.',
        'copyright' => '© :year Beginner Sewing Studio. All rights reserved.',
        'tagline' => 'Instant download · Personal & commercial use options',
    ],

    'social' => [
        'instagram' => env('SHOP_SOCIAL_INSTAGRAM'),
        'youtube' => env('SHOP_SOCIAL_YOUTUBE'),
        'pinterest' => env('SHOP_SOCIAL_PINTEREST'),
    ],

    // Top-level menu (left side of the header). Shop sections come from categories.
    'nav' => [
        ['key' => 'shop', 'label' => 'Shop', 'route' => 'shop.index'],
        ['key' => 'learn', 'label' => 'Learn', 'route' => 'learn.index'],
        ['key' => 'blog', 'label' => 'Blog', 'route' => 'blog.index'],
        ['key' => 'reviews', 'label' => 'Reviews', 'route' => 'reviews.index'],
        ['key' => 'about', 'label' => 'About us', 'route' => 'pages.show', 'params' => ['code' => 'about']],
    ],

    // "Bestseller" label: units sold on Etsy (imported with `php artisan catalog:import-sales`).
    'bestseller_min_sales' => (int) env('SHOP_BESTSELLER_MIN_SALES', 20),

    // Home page: how many products each section carousel shows.
    'home_section_limit' => (int) env('SHOP_HOME_SECTION_LIMIT', 9), // cards per home section (CSS shows 9/7/5 for 5/4/3 columns), then a «See all» tile

    'per_page' => (int) env('SHOP_PER_PAGE', 24),


    // Online payment. 'none' = checkout stops at a disabled "Pay" button.
    // 'test' = pretend payment page for development (never in production).
    // The cart itself is switched on/off in the manager (Настройки → Продажа на сайте).
    'payments' => [
        'driver' => env('SHOP_PAYMENT_DRIVER', 'none'),
    ],

    // Gift cards (only while sales on the site are switched on).
    'gift_cards' => [
        'amounts' => [10, 25, 50, 100],
        'min' => 5,
        'max' => 500,
        // null = never expire (simplest, and what most laws prefer).
        'expire_months' => env('GIFT_CARD_EXPIRE_MONTHS') ? (int) env('GIFT_CARD_EXPIRE_MONTHS') : null,
    ],

    // Site search (/search). Words in one group find each other: "purse" also finds "wallet".
    'search' => [
        'synonyms' => [
            ['makeup', 'cosmetic', 'beauty'],
            ['xmas', 'christmas'],
            ['kid', 'child', 'children', 'toddler'],
            ['phone', 'cellphone', 'smartphone', 'mobile'],
            ['purse', 'wallet', 'clutch'],
            ['tote', 'shopper'],
            ['glasses', 'eyeglass', 'sunglass', 'spectacle'],
            ['book', 'reading', 'kindle', 'ebook'],
            ['pencil', 'pen', 'stationery'],
            ['zipper', 'zip'],
            ['vinyl', 'transparent'],
            ['puffy', 'quilted', 'padded', 'puffer'],
            ['gift', 'present'],
            ['easy', 'beginner', 'simple'],
        ],
        // Ignored in the query: they would match every pattern.
        'stopwords' => [
            'a', 'an', 'and', 'or', 'the', 'for', 'with', 'of', 'to', 'in', 'on', 'my', 'me', 'i', 'is', 'how',
            'pattern', 'patterns', 'sewing', 'sew', 'pdf', 'diy',
        ],
        // The same for pages in other languages (accents may be left out: "fur" = "für").
        'stopwords_locale' => [
            'de' => ['der', 'die', 'das', 'den', 'dem', 'ein', 'eine', 'einen', 'und', 'oder', 'fur', 'für', 'mit', 'von', 'zu', 'zum', 'zur', 'im', 'in', 'am', 'an', 'auf', 'aus', 'mein', 'meine', 'ich', 'wie',
                'schnittmuster', 'nahen', 'nähen', 'nahanleitung', 'nähanleitung', 'muster', 'anleitung'],
            'fr' => ['le', 'la', 'les', 'un', 'une', 'des', 'du', 'de', 'et', 'ou', 'pour', 'avec', 'en', 'au', 'aux', 'mon', 'ma', 'mes', 'je', 'comment',
                'patron', 'patrons', 'couture', 'coudre', 'tuto', 'tutoriel'],
            'es' => ['el', 'la', 'los', 'las', 'un', 'una', 'unos', 'unas', 'de', 'del', 'y', 'o', 'para', 'con', 'en', 'al', 'mi', 'mis', 'yo', 'como', 'cómo',
                'patron', 'patrón', 'patrones', 'costura', 'coser', 'tutorial'],
            'pt' => ['o', 'a', 'os', 'as', 'um', 'uma', 'de', 'do', 'da', 'dos', 'das', 'e', 'ou', 'para', 'com', 'em', 'no', 'na', 'meu', 'minha', 'eu', 'como',
                'molde', 'moldes', 'costura', 'coser', 'tutorial'],
        ],
    ],

    /*
    | Spam protection for public forms (registration, password reset).
    | The honeypot and timing check are always on; Cloudflare Turnstile is used
    | only when both keys are set.
    */
    'antispam' => [
        'min_seconds' => (int) env('ANTISPAM_MIN_SECONDS', 2),
        'turnstile' => [
            'site_key' => env('TURNSTILE_SITE_KEY'),
            'secret' => env('TURNSTILE_SECRET'),
        ],
    ],

    // How long the "confirm your email" link stays valid, in minutes.
    'verify_email_expire' => (int) env('VERIFY_EMAIL_EXPIRE', 1440),

    /*
    | Temporary download links to pattern PDFs (product form → PDF → share),
    | for buyers who cannot download from Etsy: valid for so many days and downloads.
    */
    'file_links' => [
        'days' => (int) env('FILE_LINK_DAYS', 10),
        'downloads' => (int) env('FILE_LINK_DOWNLOADS', 3),
    ],
];
