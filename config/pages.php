<?php

return [

    'free_patterns' => [
        'steps' => [
            ['icon' => 'envelope-simple', 'title' => '1. Enter your email', 'text' => 'Pop your email in the box above — that\'s the only step that\'s asked of you.'],
            ['icon' => 'tray', 'title' => '2. Check your inbox', 'text' => 'We\'ll send your first free pattern and the link to the full library right away.'],
            ['icon' => 'scissors', 'title' => '3. Download & sew', 'text' => 'Print at home, follow the video, and make something you love the same day.'],
        ],
        'library' => [
            ['title' => 'Simple Coaster Set', 'level' => 'Beginner'],
            ['title' => 'Mini Zip Pouch', 'level' => 'Beginner'],
            ['title' => 'Fabric Bookmark', 'level' => 'Beginner'],
            ['title' => 'Drawstring Bag', 'level' => 'Beginner'],
            ['title' => 'Pincushion', 'level' => 'Beginner'],
            ['title' => 'Key Fob', 'level' => 'Beginner'],
        ],
    ],

    'reviews' => [
        'distribution' => [
            5 => 92,
            4 => 6,
            3 => 1,
            2 => 1,
            1 => 0,
        ],
    ],

    'about' => [
        'values' => [
            ['icon' => 'clipboard-text', 'title' => 'Tested patterns', 'text' => 'Every pattern is sewn and re-sewn before it reaches you, so the pieces always fit together.'],
            ['icon' => 'video-camera', 'title' => 'Video for everything', 'text' => 'The steps beginners find hardest are shown in real time — like a patient teacher beside you.'],
            ['icon' => 'heart', 'title' => 'Beginner-first', 'text' => 'No assumed knowledge, no jargon. Just clear, gentle instructions from the very first stitch.'],
        ],
        'quote' => 'If you can sew a straight line, you can make something beautiful. Everything else, we\'ll show you.',
        'founder' => ['name' => 'The Studio', 'role' => 'Founder & pattern maker'],
    ],

    'contact' => [
        'email' => 'hello@beginnersewingstudio.com',
        'response_time' => 'Within 1–2 business days',
        'topics' => [
            'General question',
            'Help with a pattern',
            'Wholesale & stockists',
            'Press & collaborations',
            'Something else',
        ],
        'social' => [
            ['label' => 'Instagram', 'icon' => 'instagram-logo', 'key' => 'instagram'],
            ['label' => 'Pinterest', 'icon' => 'pinterest-logo', 'key' => 'pinterest'],
            ['label' => 'YouTube', 'icon' => 'youtube-logo', 'key' => 'youtube'],
        ],
    ],

    'commercial_license' => [
        'allowed' => [
            'Sell finished items you\'ve sewn yourself from the pattern',
            'Sell at craft fairs, markets, and your own online shop',
            'Make gifts for friends and family',
            'Choose your own fabrics, trims, and colours',
            'Sew as many finished items as your small business needs',
        ],
        'prohibited' => [
            'Share, resell, email, or give away the PDF file',
            'Copy or republish the pattern, instructions, or photos',
            'Claim the pattern or tutorial as your own design',
            'Have items mass-produced by a factory (see Extended)',
            'Use our product photos to sell your own items',
        ],
        'licenses' => [
            [
                'name' => 'Standard',
                'description' => 'Included with every pattern purchase.',
                'items' => [
                    'Sell handmade items you make yourself',
                    'Small-business & craft-fair friendly',
                    'No attribution required',
                ],
            ],
            [
                'name' => 'Extended',
                'description' => 'For larger shops and higher volume.',
                'items' => [
                    'Everything in Standard',
                    'Items made by contractors on your behalf',
                    'Higher-volume & wholesale production',
                ],
                'cta' => true,
            ],
        ],
        'credit_note' => 'A quick @beginnersewingstudio tag on Instagram means the world to us — but it\'s never required.',
    ],

    'blog_categories' => [
        ['key' => 'all', 'label' => 'All'],
        ['key' => 'tutorials', 'label' => 'Tutorials'],
        ['key' => 'guides', 'label' => 'Guides'],
        ['key' => 'fabric', 'label' => 'Fabric'],
        ['key' => 'gifts', 'label' => 'Gifts'],
        ['key' => 'inspiration', 'label' => 'Inspiration'],
    ],

    'blog_posts' => [
        'how-to-sew-first-zip-pouch' => [
            'dek' => 'Zippers scare a lot of beginners — they shouldn\'t. Here\'s the calm, step-by-step way to sew a lined zip pouch you\'ll actually be proud of.',
            'intro' => 'If you can sew a straight line, you can sew a zip pouch. This tutorial walks through the lined-pouch method we use in almost every bag pattern — once you\'ve done it once, the rest feel easy.',
            'materials' => [
                'Two 20 × 15 cm outer fabric pieces',
                'Two 20 × 15 cm lining pieces',
                'One 20 cm nylon zipper',
                'Coordinating thread',
                'A zipper foot (nice, not essential)',
            ],
            'steps' => [
                ['title' => 'Layer the zipper', 'text' => 'Place one outer piece right side up, lay the zipper along the top edge, then add a lining piece right side down. The zipper is sandwiched between the two fabrics.'],
                ['title' => 'Sew the first side', 'text' => 'Sew along the top edge through all layers. Fold both fabrics away from the zipper and press. Topstitch close to the fold for a crisp finish.'],
                ['title' => 'Repeat on the other side', 'text' => 'Do the exact same sandwich with your remaining outer and lining pieces on the free side of the zipper. Press and topstitch again.'],
                ['title' => 'Sew around the outside', 'text' => 'Open the zipper halfway. Match outers to outers and linings to linings, then sew all the way around, leaving a gap in the lining for turning.'],
                ['title' => 'Turn and finish', 'text' => 'Turn the pouch right side out through the lining gap. Press, then close the gap with a neat ladder stitch or machine stitch.'],
            ],
            'pattern_pitch' => 'Want the full pattern with printable pieces and a video for every step? Our Puffy Cosmetic Bag is the perfect next project.',
            'related_product' => 'puffy-cosmetic-bag',
        ],
    ],

];
