# SolitNet Billing — cPanel Deployment Guide

## Prerequisites

- cPanel shared hosting with PHP 8.2+ and Composer
- MySQL database created in cPanel → MySQL Databases
- Subdomain pointing to `public/` of this app (e.g. `app.solitnetbilling.putrateknologiindonesia.com`)

---

## Step 1 — Upload files

Upload everything **except** `.git/` and `node_modules/` (there are none).

> ⚠️ **Niagahoster locks the subdomain Document Root inside `public_html`** (the field has a fixed
> `public_html/` prefix and rejects `../`). So the app root must live *inside* `public_html`:
> ```
> /home/cpaneluser/public_html/solitnet-billing-laravel/         ← app root (artisan, .env)
> /home/cpaneluser/public_html/solitnet-billing-laravel/public/  ← subdomain document root
> ```
> Set the subdomain Document Root to `solitnet-billing-laravel/public`.

Because the app sits inside `public_html`, protect sensitive dotfiles (e.g. `.env`) so they
can't be served via the main domain. Add an `.htaccess` in the **app root**:
```bash
cat > ~/public_html/solitnet-billing-laravel/.htaccess << 'EOF'
<FilesMatch "^\.">
    Require all denied
</FilesMatch>
EOF
```
> Do **not** use a blanket `Require all denied` here — Niagahoster runs **LiteSpeed**, which also
> reads the parent `.htaccess`, so a blanket deny would 403 the whole subdomain.

---

## Step 2 — Install PHP dependencies

Via cPanel Terminal or SSH:
```bash
cd ~/public_html/solitnet-billing-laravel
composer install --no-dev --optimize-autoloader
```

---

## Step 3 — Configure .env

```bash
cp .env.production.example .env
nano .env   # fill in DB credentials, APP_URL, gateway keys, BILLING_CRON_KEY
```

Key values to set:
- `APP_URL` — full URL of the subdomain (with https://)
- `APP_DEBUG=false`
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — from cPanel → MySQL
- `BILLING_CRON_KEY` — any random string (used to secure GET /api/check-expiry)

---

## Step 4 — Generate app key

```bash
php artisan key:generate
```

---

## Step 5 — Run migrations and seeders

```bash
php artisan migrate --force
php artisan db:seed --force
```

> ⚠️ Point `DB_DATABASE` at a **fresh** SolitNet database — never at the old MikHMon DB. Running
> `migrate` (or `migrate:fresh`) against the legacy DB causes `table already exists` errors or
> **permanently drops legacy data**. Keep the old DB only as the read-only `LEGACY_DB_*` source.

---

## Step 6 — Import legacy routers

```bash
# Imports routers from the old config.php (reads sibling directory automatically)
php artisan solitnet:import-legacy

# Also copy payment_customers / payment_transactions from the old DB:
php artisan solitnet:import-legacy --with-data
```

> `--with-data` reads from the `legacy` DB connection ([config/database.php](config/database.php)),
> configured via **`LEGACY_DB_*`** in `.env` (note the prefix — `LEGACY_DB_`, not `DB_LEGACY_`):
> ```
> LEGACY_DB_HOST=localhost
> LEGACY_DB_DATABASE=cpanel_username_mikhmon
> LEGACY_DB_USERNAME=cpanel_username_mikhmon
> LEGACY_DB_PASSWORD=old_db_password
> ```
> If these are blank, `--with-data` silently skips the billing-data copy.

---

## Step 7 — Storage symlink

```bash
php artisan storage:link
```

> ⚠️ On Niagahoster `exec()` is disabled, so `storage:link` fails with
> `Call to undefined function ... exec()`. Logo uploads go to `public/uploads/` (no symlink needed),
> so this step is optional. If you do need the symlink, create it manually (no `exec()`):
> ```bash
> ln -s storage/app/public public/storage
> ```

---

## Step 8 — Cache everything for production

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## Step 9 — Verify

```bash
php artisan solitnet:deploy-check
```

All 20 checks should pass. Fix anything that doesn't.

---

## Step 10 — cPanel Cron Jobs

Add **two** cron jobs in cPanel → Cron Jobs:

**Laravel scheduler (every minute):**
```
* * * * * /usr/local/bin/php /home/cpaneluser/public_html/solitnet-billing-laravel/artisan schedule:run >> /dev/null 2>&1
```

**Queue worker (every minute, stops after 50s):**
```
* * * * * /usr/local/bin/php /home/cpaneluser/public_html/solitnet-billing-laravel/artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
```

> Replace `/home/cpaneluser/` with your actual cPanel home path.
> If `php` is not at `/usr/local/bin/php`, find it with: `which php` (on Niagahoster this is
> `/usr/local/bin/php` → PHP 8.2.x).
> Remove any leftover legacy cron (e.g. `curl ... /api/check_expiry.php?cron_key=...`) once
> SolitNet is fully running, so two billing systems don't run at once.

---

## Step 11 — Admin login

Default credentials created by seeder:
- **Email:** `admin@solitnet.local`  (change the email to your own in Users table)
- **Password:** `password`  ← **change immediately after first login**

---

## Ongoing maintenance

| Task | Command |
|---|---|
| Check expiry manually | `php artisan billing:check-expiry` |
| Clear all caches | `php artisan optimize:clear` |
| Re-cache after .env change | `php artisan optimize` |
| View logs | `tail -f storage/logs/laravel.log` |

---

## Cutover from legacy

Once verified on the subdomain:
1. Point the main domain DNS/vhost to `public/` of this app
2. Archive the old `solitnetbilling.putrateknologiindonesia.com/` folder
3. The old app is no longer needed
