# Phase 12 — Deployment (cPanel-first, VPS-ready)

This document is the operational runbook for shipping School Sphere
Ecosystem to either a **shared cPanel host** (the primary deployment
target) or a **VPS / cloud VM** (recommended once a tenant exceeds
~3,000 students or 1M API calls/month).

> The codebase is identical for both deployments. The only differences
> are the queue worker strategy, cache driver and TLS termination.

---

## 1. Server Requirements

| Component        | Minimum                | Recommended                |
| ---------------- | ---------------------- | -------------------------- |
| PHP              | 8.2.0                  | 8.2.x (latest patch)       |
| MySQL / MariaDB  | MySQL 8.0 / MariaDB 10.6 | MySQL 8.0 / MariaDB 10.11 |
| Apache / Nginx   | Apache 2.4 + mod_rewrite | Nginx 1.24 + PHP-FPM     |
| Memory           | 1 GB                   | 4 GB                       |
| Disk             | 5 GB                   | 20 GB SSD                  |
| Composer         | 2.6+                   | 2.7+                       |
| Node (for assets) | 18 LTS                 | 20 LTS                     |

### Required PHP extensions

```
bcmath, ctype, curl, dom, fileinfo, gd, intl, mbstring, mysqli, openssl,
pdo_mysql, pcntl (CLI), tokenizer, xml, zip
```

`pcntl` is only required for the CLI worker; cPanel hosts that disable it
still run fine because `queue:work --stop-when-empty` is short-lived.

---

## 2. File Layout on cPanel

cPanel exposes `public_html/` as the document root. Laravel expects
`public/` as the document root. The clean way to handle this:

```
/home/<cpuser>/
├── school-sphere/          # full Laravel app (NOT under public_html)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── routes/
│   ├── resources/
│   ├── storage/
│   ├── vendor/
│   └── .env
└── public_html/             # cPanel default document root
    ├── index.php            # rewritten to load ../school-sphere/public/index.php
    ├── .htaccess            # rewrites + security headers
    └── favicon.ico
```

### `public_html/index.php`

```php
<?php

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__ . '/../school-sphere/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__ . '/../school-sphere/vendor/autoload.php';

$app = require_once __DIR__ . '/../school-sphere/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
)->send();

$kernel->terminate($request, $response);
```

### `public_html/.htaccess`

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Forward HTTP to HTTPS once an SSL cert is installed.
    RewriteCond %{HTTPS} !=on
    RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]

    # Send all real files / directories straight through.
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]

    # Otherwise hand off to Laravel's front controller.
    RewriteRule ^ index.php [L]
</IfModule>

<IfModule mod_headers.c>
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-Content-Type-Options "nosniff"
    Header set Referrer-Policy "strict-origin-when-cross-origin"
    Header set Strict-Transport-Security "max-age=31536000; includeSubDomains"
</IfModule>
```

The Laravel `public/` directory is not inside the document root, but its
`storage` symlink (`public/storage` → `storage/app/public`) still works
because the Apache rewrite resolves files relative to the application
folder. Run `php artisan storage:link` after the first deploy.

---

## 3. Subdomain & Custom Domain Setup

In WHM / cPanel:

1. Park the **central** domain on the document root above (e.g.
   `schoolsphere.example.com` → `public_html`).
2. Create a wildcard subdomain `*.schoolsphere.example.com` pointing at
   the same document root. This lets every tenant use
   `<subdomain>.schoolsphere.example.com` without per-tenant cPanel
   work.
3. Tenants who buy the "custom domain" feature add a CNAME at their DNS
   pointing at `<their-subdomain>.schoolsphere.example.com`. The
   `ResolveTenant` middleware looks the host up in `tenants.custom_domain`
   first and falls back to the subdomain.

For wildcard SSL, install Let's Encrypt's wildcard cert via the AutoSSL
plugin, or buy a wildcard from your provider.

---

## 4. .env Template

Copy `.env.example` to `.env` and fill in:

```env
APP_NAME="School Sphere"
APP_ENV=production
APP_KEY=                 # php artisan key:generate --force
APP_DEBUG=false
APP_URL=https://schoolsphere.example.com
APP_FORCE_HTTPS=true

CENTRAL_DOMAIN=schoolsphere.example.com
APP_TIMEZONE=Asia/Dhaka
APP_LOCALE=bn
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cpuser_school_sphere
DB_USERNAME=cpuser_school
DB_PASSWORD=                  # set in cPanel → MySQL Databases

CACHE_DRIVER=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database

BROADCAST_DRIVER=log
FILESYSTEM_DISK=local

# Mail — use the host's SMTP relay (or Resend / Mailgun for tenants).
MAIL_MAILER=smtp
MAIL_HOST=mail.schoolsphere.example.com
MAIL_PORT=587
MAIL_USERNAME=no-reply@schoolsphere.example.com
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@schoolsphere.example.com
MAIL_FROM_NAME="${APP_NAME}"

# SMS gateways
SMS_DRIVER=sslwireless
SSL_SMS_API_TOKEN=
SSL_SMS_SID=
BULKSMSBD_API_KEY=
BULKSMSBD_SENDER_ID=

# Payment gateways (live or sandbox keys)
BKASH_BASE_URL=https://tokenized.sandbox.bka.sh/v1.2.0-beta
BKASH_USERNAME=
BKASH_PASSWORD=
BKASH_APP_KEY=
BKASH_APP_SECRET=

NAGAD_BASE_URL=https://api.mynagad.com:20002
NAGAD_MERCHANT_ID=
NAGAD_MERCHANT_NUMBER=
NAGAD_PG_PUBLIC_KEY=
NAGAD_MERCHANT_PRIVATE_KEY=

SSLCOMMERZ_SANDBOX=true
SSLCOMMERZ_STORE_ID=
SSLCOMMERZ_STORE_PASSWORD=

STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=

# Sanctum trusts the same domain set as APP_URL by default.
SANCTUM_STATEFUL_DOMAINS=schoolsphere.example.com,*.schoolsphere.example.com
SESSION_DOMAIN=.schoolsphere.example.com
```

Once `.env` is in place, run:

```bash
php artisan key:generate --force
php artisan storage:link
php artisan migrate --force --seed
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 5. cPanel Cron Entries

cPanel → Advanced → Cron Jobs. Add one entry, run every minute:

```
* * * * * cd /home/<cpuser>/school-sphere && /usr/local/bin/php82 artisan schedule:run >> /home/<cpuser>/school-sphere/storage/logs/cron.log 2>&1
```

This single cron line drives the queue worker (`queue:work
--stop-when-empty` runs every minute), monthly fee-bill generation,
daily housekeeping, etc. — everything is registered in
`app/Console/Kernel.php`.

If your cPanel offers multiple PHP versions, double-check the binary
path with `which php82` or use `php-cli` selector.

---

## 6. Deploy Workflow (cPanel)

```bash
ssh <cpuser>@schoolsphere.example.com

cd ~/school-sphere
git pull origin main          # or unzip the deployment artifact
composer install --no-dev --optimize-autoloader
npm ci && npm run build       # if assets changed
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart     # tells the next worker tick to reload code
```

For non-shell cPanel hosts: zip the project, upload via File Manager,
unzip into `~/school-sphere`, then trigger the cron once manually.

---

## 7. VPS / Cloud Deployment

Once you outgrow shared hosting, migrate to a VPS. The same code base
runs unchanged; we only flip three knobs.

### `nginx.conf` snippet

```nginx
server {
    listen 443 ssl http2;
    server_name schoolsphere.example.com *.schoolsphere.example.com;

    root /var/www/school-sphere/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/schoolsphere.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/schoolsphere.example.com/privkey.pem;

    add_header X-Frame-Options SAMEORIGIN always;
    add_header X-Content-Type-Options nosniff always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;

    client_max_body_size 50M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Systemd worker (replaces cron-based queue)

`/etc/systemd/system/school-sphere-worker@.service`:

```ini
[Unit]
Description=School Sphere queue worker (slot %i)
After=network.target

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/school-sphere
ExecStart=/usr/bin/php artisan queue:work database --sleep=3 --tries=5 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Run two workers:

```bash
sudo systemctl enable --now school-sphere-worker@1.service
sudo systemctl enable --now school-sphere-worker@2.service
```

### Scheduler (cron, identical to cPanel)

```
* * * * * cd /var/www/school-sphere && php artisan schedule:run >/dev/null 2>&1
```

### Optional: Redis cache & sessions

If Redis is available, switch:

```env
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

No code changes required.

---

## 8. Backup Strategy

| Layer       | Frequency  | Retention | Method                                   |
| ----------- | ---------- | --------- | ---------------------------------------- |
| MySQL       | Hourly     | 7 days    | `mysqldump --single-transaction`         |
| MySQL       | Daily      | 30 days   | Off-site (S3, BackBlaze, or cPanel JetBackup) |
| `storage/app` | Daily   | 30 days   | `rsync` to off-site                       |
| Audit log   | Daily      | 7 years   | Append-only export to long-term storage  |

cPanel users can rely on JetBackup (most hosts include it). VPS users
should use `restic` or `duplicacy` against an S3-compatible bucket.

---

## 9. Incident & Rollback

1. `php artisan down --secret=<token>` — puts the app in maintenance
   mode but lets staff in via `?secret=<token>`.
2. `git checkout <previous-tag>` (or restore the previous zip).
3. `php artisan migrate:rollback --step=1` — only if migrations were
   the cause; otherwise, leave them in place.
4. `php artisan config:cache` and `php artisan up`.

Always `pg_dump`/`mysqldump` immediately before applying migrations on
a tenant with > 1k students.
