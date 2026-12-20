<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Keyword suggestions for products (manager) — the same Gemini setup smm-admin uses.
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
        'fallback_model' => env('GEMINI_FALLBACK_MODEL', 'gemini-2.0-flash-lite'),
        'retry_attempts' => env('GEMINI_RETRY_ATTEMPTS', 5),
        'retry_delay_ms' => env('GEMINI_RETRY_DELAY_MS', 2000),
        'rate_limit_retry_delay_ms' => env('GEMINI_RATE_LIMIT_RETRY_DELAY_MS', 5000),
        'max_output_tokens' => env('GEMINI_MAX_OUTPUT_TOKENS', 16384),
        'image_model' => env('GEMINI_IMAGE_MODEL', 'gemini-2.5-flash-image'),
        'image_model_fallbacks' => [],
        // Product cover restyling (manager → Медиа → «Обложка ИИ»). Pro gives up to 4K, flash ~1K and is cheaper.
        'cover_model' => env('GEMINI_COVER_MODEL', env('GEMINI_IMAGE_MODEL', 'gemini-2.5-flash-image')),
        // Gemini 3 image models only: 1K, 2K or 4K output.
        'cover_image_size' => env('GEMINI_COVER_IMAGE_SIZE', '2K'),
    ],

    // Optional Etsy Open API keys for "Etsy товар"; without them the page HTML is parsed.
    'etsy' => [
        'api_key' => env('ETSY_API_KEY'),
        'api_secret' => env('ETSY_API_SECRET'),
        // Etsy fees for the profit estimate in the sales statistics. Fitted to the shops'
        // 2026 Etsy reports («Краткая статистика»): within ~2–3% of the real fees.
        'fees' => [
            'transaction_pct' => (float) env('ETSY_FEE_TRANSACTION_PCT', 6.5),   // of price after discount, without tax
            'processing_pct' => (float) env('ETSY_FEE_PROCESSING_PCT', 4.0),     // of order total incl. tax
            'processing_fixed' => (float) env('ETSY_FEE_PROCESSING_FIXED', 0.53), // per order
            'listing' => (float) env('ETSY_FEE_LISTING', 0.20),                   // auto-renew per item sold
            'vat_on_fees_pct' => (float) env('ETSY_FEE_VAT_PCT', 20.0),           // VAT Etsy charges on its fees
        ],
        // Sales statistics: timezone for hours / weekdays / days.
        'stats_timezone' => env('ETSY_STATS_TIMEZONE', env('APP_TIMEZONE', 'UTC')),
        // IMAP settings shared by both shop mailboxes (Gmail: App Password).
        'mail' => [
            'host' => env('ETSY_MAIL_HOST', 'imap.gmail.com'),
            'port' => (int) env('ETSY_MAIL_PORT', 993),
            'encryption' => env('ETSY_MAIL_ENCRYPTION', 'ssl'),
            'validate_cert' => (bool) env('ETSY_MAIL_VALIDATE_CERT', true),
            'folder' => env('ETSY_MAIL_FOLDER', 'INBOX'),
            'from' => env('ETSY_MAIL_FROM', 'transaction@etsy.com'),
        ],
        // One mailbox per shop; orders are tagged with the shop of the mailbox they came from.
        'mail_accounts' => [
            'diy' => [
                'shop_code' => env('DIY_ETSY_SHOP_CODE', 'mint'),
                'username' => env('DIY_ETSY_MAIL_USERNAME'),
                'password' => env('DIY_ETSY_MAIL_PASSWORD'),
            ],
            'bss' => [
                'shop_code' => env('BSS_ETSY_SHOP_CODE', 'bss'),
                'username' => env('BSS_ETSY_MAIL_USERNAME'),
                'password' => env('BSS_ETSY_MAIL_PASSWORD'),
            ],
        ],
    ],

];
