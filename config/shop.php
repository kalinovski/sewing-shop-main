<?php

return [

    'name' => env('SHOP_NAME', 'Beginner Sewing Studio'),
    'tagline' => env('SHOP_TAGLINE', 'Sew simple · Create beautiful'),

    'announcement' => env(
        'SHOP_ANNOUNCEMENT',
        'Instant PDF download · Free pattern with every newsletter signup'
    ),

    'footer' => [
        'description' => 'Easy PDF patterns and video tutorials for people learning to sew.',
        'copyright' => '© ' . date('Y') . ' Beginner Sewing Studio. All rights reserved.',
        'tagline' => 'Instant download · Personal & commercial use options',
    ],

    'social' => [
        'instagram' => env('SHOP_SOCIAL_INSTAGRAM'),
        'youtube' => env('SHOP_SOCIAL_YOUTUBE'),
        'pinterest' => env('SHOP_SOCIAL_PINTEREST'),
    ],

    'nav' => [
        ['key' => 'shop', 'label' => 'Shop', 'route' => 'shop.index'],
        ['key' => 'learn', 'label' => 'Learn', 'route' => 'learn.index'],
        ['key' => 'free', 'label' => 'Free Patterns', 'route' => 'free-patterns.index'],
        ['key' => 'blog', 'label' => 'Blog', 'route' => 'blog.index'],
        ['key' => 'reviews', 'label' => 'Reviews', 'route' => 'reviews.index'],
        ['key' => 'about', 'label' => 'About', 'route' => 'pages.show', 'params' => ['code' => 'about']],
    ],

    'per_page' => (int) env('SHOP_PER_PAGE', 12),

];
