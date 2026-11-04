# Deploying Docora to Hostinger (shared hosting, no VPS)

Docora is one Laravel application: server-rendered Blade pages for the public site and admin panel, a React (Inertia) dashboard for doctors and assistants, and a REST API at `/api/v1` for mobile apps. It needs **PHP 8.3+**, **MySQL/MariaDB**, and no Node.js on the server — assets are built on your machine.

## 1. Build locally

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

`public/build` now contains the compiled CSS/JS. Upload it together with the rest of the project (everything except `node_modules`, `.git`, `tests`, and your local `.env`).

## 2. Create the database

In hPanel → **Databases → MySQL Databases**, create a database, a user and a strong password, then note the host (usually `localhost`).

## 3. Upload the project

Recommended layout (keeps source code out of the web root):

```
/home/<user>/domains/<domain>/docora/        ← the whole Laravel project
/home/<user>/domains/<domain>/public_html/   ← web root
```

Copy the contents of `docora/public/` into `public_html/` and edit `public_html/index.php` so the two paths point at the project:

```php
require __DIR__.'/../docora/vendor/autoload.php';
$app = require_once __DIR__.'/../docora/bootstrap/app.php';
```

(If your plan lets you change the document root, point it at `docora/public` instead and skip this step.)

## 4. Configure `.env`

Copy `.env.example` to `docora/.env` and set at least:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_KEY=              # php artisan key:generate --show (run locally, paste here)

DB_HOST=localhost
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database       # file also works; Redis is not available on shared hosting
FILESYSTEM_DISK=public

ADMIN_EMAIL=you@your-domain.com
ADMIN_PASSWORD=choose-a-long-password
SMS_DRIVER=http            # or log until a provider is chosen; also SMS_URL / SMS_KEY / SMS_SENDER
ANTHROPIC_API_KEY=         # optional: enables the AI symptom checker (falls back to rules without it)
```

## 5. Initialise (SSH, or a one-off cron job if SSH is unavailable)

```bash
cd ~/domains/<domain>/docora
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force   # specialties, areas, drug catalogue, admin account
php artisan storage:link
php artisan optimize          # config, route, view and event caches
```

`storage:link` needs symlink support. If it is disabled on your plan, copy `storage/app/public` to `public_html/storage` after each upload instead, or set `FILESYSTEM_DISK=public` and add a cron job that rsyncs the folder.

Make `storage/` and `bootstrap/cache/` writable (`chmod -R 775`).

## 6. Cron (hPanel → Advanced → Cron Jobs), every minute

```
* * * * * /usr/bin/php /home/<user>/domains/<domain>/docora/artisan schedule:run >> /dev/null 2>&1
```

The scheduler runs the queue worker for up to 55 seconds each minute (SMS, notifications) and prunes old tokens and failed jobs. No long-running process is needed.

## 7. After deploying

* Open `/admin`, sign in with `ADMIN_EMAIL`, and review pending doctors.
* Submit `https://your-domain.com/sitemap.xml` in Google Search Console.
* Check `https://your-domain.com/robots.txt` and one doctor page's source for the canonical, `hreflang` and JSON-LD tags.
* Test the mobile API: `GET /api/v1/doctors` and the spec at `/api/v1/openapi.yaml`.

## Updating

```bash
php artisan down
# upload new code and public/build
php artisan migrate --force
php artisan optimize
php artisan up
```

## Performance notes

* All public lists use indexed filters and constant-size eager loading (covered by a query-count test).
* Specialty/area lists are cached for an hour and flushed on every change; sitemaps are cached for an hour and flushed when doctors, hospitals or articles change.
* `SEARCH_FULLTEXT=true` uses MySQL FULLTEXT for doctor search; set it to `false` to fall back to `LIKE` matching if your host's MySQL build lacks it.
* Keep `APP_DEBUG=false` and run `php artisan optimize` after every deploy.

## Medicine catalog

`database/seeders/sql/` holds the drug, generic and prescription-term data. Restore it any time with:

    php artisan db:seed --class="App\Modules\Prescriptions\Database\Seeders\DrugSeeder" --force

The files use REPLACE, so re-running is safe.
