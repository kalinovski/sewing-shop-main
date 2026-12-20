<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <x-favicon />
    <title>Coming soon — {{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@300;400;500&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;1,8..60,400&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            font-family: 'Source Sans 3', system-ui, sans-serif;
            color: #2f2a35;
            background:
                radial-gradient(60rem 40rem at 15% 10%, #f6ecfb 0%, transparent 60%),
                radial-gradient(50rem 36rem at 90% 95%, #e9f7f1 0%, transparent 60%),
                #fbfaf8;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 1.5rem;
            -webkit-font-smoothing: antialiased;
        }
        main { width: 100%; max-width: 38rem; text-align: center; }
        .stitch {
            width: 7rem; height: 1px; margin: 0 auto 2.25rem;
            background: repeating-linear-gradient(90deg, #b9a8c4 0 7px, transparent 7px 13px);
        }
        .eyebrow {
            font-size: .75rem; letter-spacing: .32em; text-transform: uppercase;
            color: #8a7f93; margin: 0 0 1.25rem;
        }
        h1 {
            font-family: 'Source Serif 4', Georgia, serif;
            font-weight: 400; font-size: clamp(2.75rem, 9vw, 4.5rem);
            line-height: 1.02; letter-spacing: -.02em; margin: 0;
        }
        h1 em { font-style: italic; color: #7b5e8c; }
        .lead {
            font-weight: 300; font-size: 1.0625rem; line-height: 1.65;
            color: #5e5666; margin: 1.5rem auto 0; max-width: 28rem;
        }
        .shops { margin-top: 3rem; display: grid; gap: .875rem; }
        @media (min-width: 560px) { .shops { grid-template-columns: 1fr 1fr; } }
        .shop {
            display: block; text-decoration: none; color: inherit; text-align: left;
            padding: 1.25rem 1.375rem; border-radius: 1rem;
            background: rgba(255, 255, 255, .72);
            border: 1px solid rgba(47, 42, 53, .08);
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
            position: relative; overflow: hidden;
        }
        .shop::before {
            content: ''; position: absolute; inset: 0 auto 0 0; width: 4px; background: color-mix(in srgb, var(--c), #6b5a78 35%);
        }
        .shop:hover, .shop:focus-visible {
            transform: translateY(-2px); border-color: rgba(47, 42, 53, .18);
            box-shadow: 0 10px 30px -18px rgba(47, 42, 53, .45); outline: none;
        }
        .shop-name { font-family: 'Source Serif 4', Georgia, serif; font-size: 1.1875rem; }
        .shop-tag { margin-top: .25rem; font-size: .8125rem; font-weight: 300; color: #7a7181; }
        .shop-go {
            margin-top: .875rem; display: inline-flex; align-items: center; gap: .375rem;
            font-size: .75rem; letter-spacing: .14em; text-transform: uppercase; color: #5e5666;
        }
        .shop-go svg { transition: transform .2s ease; }
        .shop:hover .shop-go svg { transform: translateX(3px); }
        footer { margin-top: 3.25rem; font-size: .75rem; color: #a198a8; letter-spacing: .04em; }
    </style>
</head>
<body>
    <main>
        <div class="stitch" aria-hidden="true"></div>
        <p class="eyebrow">{{ config('shop.name') }}</p>
        <h1>Coming <em>soon</em></h1>
        <p class="lead">Our new pattern shop is almost ready. Until it opens, you can find all our sewing patterns on Etsy.</p>

        @if($shops->isNotEmpty())
            <nav class="shops" aria-label="Our shops on Etsy">
                @foreach($shops as $shop)
                    <a class="shop" href="{{ $shop->homepage_url }}" rel="noopener" style="--c: {{ $shop->color ?: '#e7dff0' }}">
                        <div class="shop-name">{{ $shop->name }}</div>
                        @if($shop->tagline)
                            <div class="shop-tag">{{ $shop->tagline }}</div>
                        @endif
                        <span class="shop-go">
                            Visit on Etsy
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </span>
                    </a>
                @endforeach
            </nav>
        @endif

        <footer>&copy; {{ date('Y') }} {{ config('shop.name') }}</footer>
    </main>
</body>
</html>
