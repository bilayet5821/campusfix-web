# CampusFix V2.0 on alwaysdata FREE

This runbook deploys Laravel with the repository outside the public web root and
prebuilt Vite assets. Replace every `YOUR-*` value locally; never paste real
credentials into Git, chat, tickets, or shell command arguments.

## Compatibility and resource profile

CampusFix is compatible with the supplied alwaysdata stack:

- PHP 8.5 satisfies the project's PHP `^8.2` constraint. The locked runtime is
  Laravel 12.76 with patched Symfony 7.4 components and has no PHP 8.5 upper
  bound.
- Required extensions are `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`,
  `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, and
  `xml`. `json`, `phar`, and `zip` are also needed by normal Composer operation.
  `opcache` is strongly recommended. alwaysdata's standard PHP configuration
  normally loads these extensions, but the deployment must verify them.
- MariaDB 11.8 is supported through Laravel's `mariadb` driver and `pdo_mysql`.
- Node is not required on the server. Vite assets are built locally and copied
  as an artifact, avoiding npm's RAM and disk overhead on the FREE plan.
- The production template uses synchronous queues and database cache/sessions,
  so no Redis, queue daemon, Docker, or paid service is required.

The compatibility conclusion is based on Composer's locked constraints and the
application test/build checks documented below. Because the development machine
uses PHP 8.3, the final `composer check-platform-reqs` command must also pass on
alwaysdata's actual PHP 8.5 CLI before traffic is enabled.

References: [Laravel 12 server requirements](https://laravel.com/docs/12.x/deployment),
[alwaysdata PHP configuration](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/),
and [alwaysdata MariaDB](https://help.alwaysdata.com/en/docs/web-hosting/databases/mariadb/).

## 1. Prepare alwaysdata in the control panel

1. In **Environment > PHP**, select PHP `8.5` at account level. Using one
   account-level version saves RAM. Confirm `memory_limit` is no higher than the
   account's 256 MB allocation.
2. In **Databases > MySQL**, create a MariaDB 11.8 database and a dedicated user
   with a unique password and full access only to that database. Record the
   displayed database, user, and host names in a password manager.
3. In **Remote access > SSH/SFTP**, add an SSH public key. Verify the displayed
   server fingerprint before the first connection.
4. After the files exist, create a **PHP** site in **Web > Sites**. Set its root
   directory to exactly `/home/YOUR-ACCOUNT/campusfix/public`; never use
   `/home/YOUR-ACCOUNT/campusfix`.
5. Add every intended hostname to the site, enable **Redirect HTTP requests to
   HTTPS**, and wait for the automatic certificate to become valid. Do not
   enable alwaysdata's full-page HTTP cache for this authenticated application.
   Static Vite files are already fingerprinted and can be cached by browsers.

alwaysdata terminates TLS at its reverse proxy, removes client-supplied forward
headers, and supplies `X-Forwarded-Proto` and `X-Forwarded-For`. CampusFix trusts
only those forwarded values. See [alwaysdata's HTTP stack](https://help.alwaysdata.com/en/docs/web-hosting/sites/http-stack/)
and [automatic TLS certificates](https://help.alwaysdata.com/en/docs/web-hosting/sites/ssl-tls/lets-encrypt/).

## 2. Build the Vite artifact locally

Run these commands from a clean checkout of
`feature/campusfix-free-deployment`. `npm ci` uses the lockfile and `vite build`
creates hashed production assets and `public/build/manifest.json`.

```powershell
git switch feature/campusfix-free-deployment
git status --short
npm ci
npm audit
npm run build
Test-Path public/build/manifest.json
tar -czf campusfix-vite-build.tar.gz -C public build
scp .\campusfix-vite-build.tar.gz YOUR-ACCOUNT@ssh-YOUR-ACCOUNT.alwaysdata.net:/home/YOUR-ACCOUNT/
```

The `Test-Path` command must print `True`. The archive is deliberately not
committed. Rebuild and upload it for every release that changes frontend code.

## 3. First deployment over SSH

Connect using the hostname and fingerprint shown by alwaysdata:

```bash
ssh YOUR-ACCOUNT@ssh-YOUR-ACCOUNT.alwaysdata.net
php -v
composer --version
git --version
cd /home/YOUR-ACCOUNT
git clone --branch feature/campusfix-free-deployment --single-branch YOUR-REPOSITORY-SSH-URL campusfix
cd /home/YOUR-ACCOUNT/campusfix
cp .env.alwaysdata.example .env
chmod 600 .env
nano .env
```

In `.env`, replace every placeholder. Use the exact values from **Databases >
MySQL**, use the final `https://` site URL, list every accepted hostname in
`APP_TRUSTED_HOSTS` (comma-separated, without schemes), and leave `APP_KEY`
empty for now. Do not reuse a local or demo password. Save the file, then
continue:

```bash
cd /home/YOUR-ACCOUNT/campusfix
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php artisan key:generate --force
composer check-platform-reqs --no-dev
composer audit --no-dev
tar -xzf /home/YOUR-ACCOUNT/campusfix-vite-build.tar.gz -C public
test -f public/build/manifest.json
chmod -R u+rwX storage bootstrap/cache
php artisan about --only=environment
```

`composer check-platform-reqs --no-dev` must report success for PHP and every
extension. If an extension is missing, enable the bundled extension in
**Environment > PHP**; do not compile an alternative unless alwaysdata does not
provide it. The `.user.ini` in `public/` applies conservative request, memory,
and upload limits. PHP may take several minutes to reload it.

Keep `APP_KEY` unchanged for the lifetime of this installation. Regenerating it
would invalidate encrypted sessions and any other encrypted application data.

## 4. Back up and apply migrations safely

For an existing database, first request/download a current alwaysdata database
backup or create this access-controlled SSH dump. `-p` prompts securely; never
append the password to that option or put it elsewhere on the command line.

```bash
mkdir -p /home/YOUR-ACCOUNT/private-backups
chmod 700 /home/YOUR-ACCOUNT/private-backups
umask 077
set -o pipefail
mysqldump --single-transaction --quick --skip-lock-tables -h mysql-YOUR-ACCOUNT.alwaysdata.net -u YOUR-DATABASE-USER -p YOUR-ACCOUNT_campusfix | gzip > /home/YOUR-ACCOUNT/private-backups/campusfix-predeploy-$(date +%Y%m%d-%H%M%S).sql.gz
```

Confirm the new dump is nonempty and copy it to encrypted off-account storage
because it contains sensitive data. Then inspect pending work before applying
it:

```bash
cd /home/YOUR-ACCOUNT/campusfix
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate --force
```

These commands apply only pending `up()` methods. Do not use `migrate:fresh`,
`migrate:reset`, `migrate:refresh`, `db:wipe`, or an automatic rollback in
production. The V2.0 migration is additive: it adds the indexed `is_public`
boolean with a safe default. A failed migration should be investigated and
restored from the verified backup rather than guessed at with rollback commands.

For a new empty CampusFix database, load the idempotent reference records after
migration. In production, `DatabaseSeeder` does not invoke demo users or demo
issues:

```bash
php artisan db:seed --force
```

On an existing populated installation, review the reference seeders and current
rows before deciding whether to rerun them.

## 5. Create the initial administrator securely

Run the one-time interactive command after migrations:

```bash
php artisan campusfix:create-admin
```

Enter the name, email, and a unique password of at least 12 characters with
upper- and lowercase letters, a number, and a symbol. Password entry is hidden;
the password is never accepted as an option, printed, or logged. The command
refuses to run after any administrator exists. Later accounts must be created
through the protected administrator account-management screen.

Never run the demo seeders or change `APP_ENV` to `local` in production.

## 6. Optimize and activate

```bash
cd /home/YOUR-ACCOUNT/campusfix
php artisan optimize
php artisan route:list --except-vendor
```

Now configure/restart the PHP site in **Web > Sites** with root
`/home/YOUR-ACCOUNT/campusfix/public`. Verify:

```bash
curl -I https://YOUR-SITE.example/up
curl -I https://YOUR-SITE.example
```

Expected results are HTTP 200, HTTPS URLs, HSTS, `X-Content-Type-Options`, and
`X-Frame-Options`. Then log in with the initial administrator and confirm that a
Vite CSS/JS request returns 200. Upload one permitted test image, verify its URL
is an authenticated `/attachments/...` route, and confirm it returns 403 to an
unrelated user and after logout. There must be no public `storage` symlink.

Application logs rotate daily for seven days under `storage/logs`. Platform PHP,
HTTP, site, and scheduled-task logs are under `/home/YOUR-ACCOUNT/admin/logs/`.
With synchronous queues, no worker or scheduled task is needed for current
CampusFix functionality.

## 7. Subsequent releases

Take a database backup and a separate copy of `storage/app/private` before each
release. Build and upload a fresh Vite archive locally, then run:

```bash
cd /home/YOUR-ACCOUNT/campusfix
php artisan down
git status --short
git pull --ff-only origin feature/campusfix-free-deployment
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
composer audit --no-dev
tar -xzf /home/YOUR-ACCOUNT/campusfix-vite-build.tar.gz -C public
test -f public/build/manifest.json
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate --force
php artisan optimize
php artisan up
```

If any command fails, stop before `artisan up`, inspect `storage/logs` and the
alwaysdata logs, and restore from the verified backup if data was affected. Do
not overwrite `.env`, regenerate `APP_KEY`, delete private attachment storage,
or use destructive migration commands during an update.

## FREE-plan operational checklist

- Keep only production dependencies on the server (`--no-dev`); do not upload
  `node_modules`, local databases, test artifacts, or repository secrets.
- Monitor disk use with `du -sh /home/YOUR-ACCOUNT/campusfix/*` and retain
  database plus `storage/app/private` backups outside the 1 GB hosting account.
- Daily log retention is seven days. Review growth before changing that value.
- Five image uploads of up to 5 MB each are permitted by validation; PHP accepts
  6 MB per file and a 27 MB total request. Private files consume the account's
  disk quota, so define a retention policy before real usage grows.
- alwaysdata FREE provides only two PHP process slots. Avoid long requests,
  daemons, server-side npm builds, and unnecessary scheduled jobs.
