# Docora

Doctor directory, online booking, doctor dashboard, prescriptions and mobile API — one Laravel 13 application.

| Area | Technology | Where |
| --- | --- | --- |
| Public site (SEO) | Blade + Alpine, server rendered | `app/Modules/*/Resources/views`, `resources/views` |
| Admin panel | Blade | `app/Modules/Admin` |
| Doctor / assistant dashboard | React 19 + Inertia, Tailwind 4 | `src/` |
| Mobile / integrations | REST, Sanctum bearer tokens | `/api/v1`, spec in `docs/openapi.yaml` |

## Architecture

Every feature is a module under `app/Modules/<Name>` with its own service provider (listed in `config/modules.php`):

```
Actions/      single-purpose business operations (transactions, locking)
Services/     orchestration used by web, Inertia and API controllers alike
Queries/      optimised read queries
Data/         spatie/laravel-data objects: validation + JSON shape, shared by Blade, Inertia and the API
Http/         thin controllers (Web, Api/V1), middleware
Routes/       web.php (localized with Route::localized) and api.php (prefixed /api/v1)
Resources/    views and en/bn translations
Database/     migrations, factories, seeders
```

Modules: Locale · Seo · Auth · Catalog · Hospitals · Doctors · Chambers · Assistants · Sms · Appointments · Prescriptions · Reviews · Blogs · Ai · Admin · Site · Dashboard.

Rules followed throughout: no code comments, strict types, controllers only call services, one Data class serves both the website and the API, and every list query selects explicit columns with constant-size eager loading.

## Local setup

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # set DB_* in .env
php artisan migrate --seed                          # demo data from the original Next.js mocks
npm run build            # or: npm run dev
php artisan serve
```

Demo accounts (all with password `password`): `admin@docora.test` (admin panel at `/admin`), `doctor@docora.test` (dashboard at `/dashboard`).

## Tests and quality

```bash
php artisan test                      # Pest, needs a MySQL database named docora_test
vendor/bin/pint                       # code style
vendor/bin/phpstan analyse            # Larastan
npx tsc --noEmit                      # TypeScript
```

## SEO

Server-rendered pages with canonical URLs, `hreflang` (English at `/…`, Bangla at `/bn/…`), Open Graph/Twitter tags, JSON-LD (`Physician`, `Hospital`, `Article`, `BreadcrumbList`, `AggregateRating`), split sitemaps (`/sitemap.xml`), `robots.txt`, 301 redirects (`php artisan seo:redirect /old /new`), and `noindex` on private or filtered pages.

## Deployment

See [DEPLOY.md](DEPLOY.md) for Hostinger shared hosting.
