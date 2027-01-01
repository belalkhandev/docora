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
SMS_DRIVER=bulksmsbd       # bulksmsbd.net: set BULKSMSBD_KEY and BULKSMSBD_SENDER, and whitelist the server IP there
                           # check with: php artisan sms:check 01XXXXXXXXX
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

### Page speed (Nginx)

Copy `scripts/server/nginx-page-speed.conf` to `/etc/nginx/snippets/docora-page-speed.conf` and include it in the `server` block of the site that listens on 443, above `location /`:

```nginx
include snippets/docora-page-speed.conf;
```

Turn on HTTP/2 in the same block: add `http2 on;` with Nginx 1.25.1 or newer, or write `listen 443 ssl http2;` with an older version (`nginx -v` shows it). Then check and reload:

```bash
sudo nginx -t && sudo systemctl reload nginx
curl -sI --compressed https://your-domain.com/build/manifest.json | grep -iE 'HTTP/|content-encoding|cache-control'
```

The answer must show `HTTP/2`, `gzip` and `max-age`. PHP must be able to write to `storage/app/public`, where it keeps the small copies of the photos.

## 7. Live notifications (VPS or Google Cloud VM)

The bell in the panel header gets new appointments through Laravel Reverb. Reverb and the queue worker must run all the time, which shared hosting does not allow. Without Reverb the bell still works, but checks for news once a minute.

On Google Cloud, use a Compute Engine VM. Cloud Run cuts WebSocket connections when its request timeout ends, and needs Redis (`REVERB_SCALING_ENABLED=true`) to run more than one instance.

Set in `.env`, with your own random key and secret (`openssl rand -hex 16` for each):

```ini
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=docora
REVERB_APP_KEY=...
REVERB_APP_SECRET=...
REVERB_HOST=your-domain.com
REVERB_PORT=443
REVERB_SCHEME=https
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
```

Add to the Nginx site, above `location /`. `/app` carries the browsers' connections and `/apps` carries Laravel's messages to Reverb:

```nginx
location ~ ^/apps?/ {
    proxy_http_version 1.1;
    proxy_set_header Host $http_host;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_read_timeout 120s;
    proxy_pass http://127.0.0.1:8080;
}
```

Keep both processes running with Supervisor, in `/etc/supervisor/conf.d/docora.conf`:

```ini
[program:docora-reverb]
command=php /var/www/docora/artisan reverb:start
user=www-data
autostart=true
autorestart=true
minfds=10000

[program:docora-queue]
command=php /var/www/docora/artisan queue:work --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=90
```

Then run `sudo supervisorctl reread && sudo supervisorctl update`. After every deploy, run `php artisan reverb:restart` and `php artisan queue:restart` so both load the new code. Port 8080 stays closed to the internet.

## 8. Online payments (EPS)

Fill in the `EPS_*` values in `.env` from the EPS credentials document. While any of them is empty the method is hidden.
Test with `EPS_URL=https://sandboxpgapi.eps.com.bd/v1`, then switch to `https://pgapi.eps.com.bd/v1` with the live
credentials. `APP_URL` must be the public address, because EPS sends the customer back to it. Put values that contain `#`
or `$` in single quotes, and run `php artisan config:cache` after a change.

The cron job from step 6 also runs `billing:check-online-payments` every five minutes. It settles payments whose customer
paid but did not come back to the site, so online payments need it.

EPS requires a phone number, email and business address in the website footer. They are in `config/docora.php` under `site`.

## 9. After deploying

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
* Keep `APP_DEBUG=false` and run `php artisan optimize` after every deploy.

## Medicine catalog

`database/seeders/sql/` holds the drug, generic and prescription-term data. Restore it any time with:

    php artisan db:seed --class="App\Modules\Prescriptions\Database\Seeders\DrugSeeder" --force

The files use REPLACE, so re-running is safe.
