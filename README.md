# Beginner Sewing Studio — sewing shop

Laravel + Blade storefront for PDF sewing patterns. Layout and database schema are based on prototypes in `docs/prototype/`.

## Stack

- **Backend:** Laravel 13
- **Frontend:** Blade templates, custom CSS (`public/css/bss.css`, `girly-theme.css`)
- **Database:** MySQL

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure MySQL in `.env`, then:

```bash
php artisan migrate
php artisan serve
```

## Project structure

| Path | Purpose |
|------|---------|
| `resources/views/layouts/app.blade.php` | Main layout |
| `resources/views/components/` | Header, footer, product card, reviews, breadcrumbs |
| `database/migrations/2026_07_08_*` | Shop schema |
| `docs/prototype/` | HTML design reference |
| `config/shop.php` | Site name, nav, announcement bar |

## Prototype pages → future routes

| Prototype | Route |
|-----------|-------|
| Home | `/` |
| Shop - Patterns | `/shop` |
| Pattern - Puffy Cosmetic Bag | `/shop/{code}` |
| Free Patterns | `/free-patterns` |
| Blog | `/blog` |
| Reviews | `/reviews` |
| About, Contact, Commercial License | `/pages/{code}` |
