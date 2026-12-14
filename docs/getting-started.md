# Getting started

[Documentation](DOCUMENTATION.md) · Next: [five-minute quickstart](quickstart.md)

## Prerequisites

| Requirement | Purpose |
| --- | --- |
| PHP 8.2+ for the checked-in dependency lock | The WebAuthn library requires at least 8.2. The Compose image uses 8.5. |
| Composer | Install `public/composer.lock` dependencies and PSR-4 autoloading |
| PDO plus `pdo_sqlite` or `pdo_mysql` | SQLite files or MySQL/MariaDB connections |
| OpenSSL, sessions, JSON, PCRE, hash | Encryption, authentication, requests, and rendering |
| Fileinfo and GD with JPEG/PNG/GIF/WebP support | Upload inspection and image processing |
| Mbstring | Unicode handling; check your PHP build and dependency requirements |
| Writable private log/cache/session directories | Runtime state; keep these outside the document root |
| Writable `public/global/files/` | Uploaded media |

The framework does not use the separate SQLite3 class extension for its database layer. Curl is useful for the smoke checks below, but the default framework HTTP path does not require PHP's cURL extension. Optional dependency integrations can have additional requirements. Run Composer's platform check in the actual serving runtime as well as on the host.

## Quick local installation

For a new checkout on macOS or Linux, follow the [README commands](../README.md#run-a-new-project-locally). The [local setup script](../private/setup-local.php) derives `public/settings.php` from the sample, generates a random secret and prepares `var/logs/`, `var/cache/` and the upload and asset directories. It uses `var/data.db` and disables Secure cookies for HTTP on `127.0.0.1`. It refuses to replace existing settings or a database. Use [manual setup](#configure-a-local-checkout) for other paths and [Compose](#https-development-with-compose) for HTTPS.

## Configure a local checkout

```sh
git clone https://github.com/fellowgeek/ohcrud.git
cd ohcrud
cp public/settings.sample.php public/settings.php
composer --working-dir=public install
composer --working-dir=public check-platform-reqs
php -m
```

Only copy settings for a new checkout; preserve an existing installation's configuration. Composer autoloads `settings.php` and `routes.php`, so create settings before running framework commands. There is no automatic `.env` support. To use deployment environment variables, read them explicitly in your settings file and validate missing values.

Generate an application secret:

```sh
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Replace `__OHCRUD_SECRET__` with that value. Keep it private and stable: passwords and encrypted tokens depend on it. With debug disabled, the web bootstrap rejects the sample placeholder or a secret shorter than 32 characters with HTTP 503.

### Local SQLite configuration

Create private runtime directories outside the repository and the upload directory:

```sh
mkdir -p "$HOME/.local/share/ohcrud/logs" "$HOME/.local/share/ohcrud/cache"
mkdir -p public/global/files
```

Edit the existing definitions in `public/settings.php` (do not define constants twice). Replace `/absolute/private/ohcrud` below with the absolute directory you just created:

```php
define('__OHCRUD_DB_CONFIG__', [
    'DRIVER' => 'SQLITE',
    'PERSISTENT_CONNECTION' => false,
    'SQLITE_DB' => '/absolute/private/ohcrud/data.db',
    'MYSQL_HOST' => '',
    'MYSQL_DB' => '',
    'USERNAME' => '',
    'PASSWORD' => '',
]);
define('__OHCRUD_LOG_PATH__', '/absolute/private/ohcrud/logs/');
define('__OHCRUD_CACHE_PATH__', '/absolute/private/ohcrud/cache/');
```

Use trailing slashes for log/cache paths. Both the SQLite file and its parent directory must be writable by the PHP process. For local loopback HTTP only, set `__OHCRUD_SESSION_SECURE_COOKIE__` to `false`; use `true` with HTTPS. Debug mode can remain `false` throughout setup.

### MySQL or MariaDB configuration

Select `DRIVER => 'MYSQL'`, then set `MYSQL_HOST`, `MYSQL_DB`, `USERNAME`, and `PASSWORD` in the same array. Keep all array keys. The implementation constructs a host/database DSN; there are no separate port, charset, or SSL configuration keys. If your deployment needs additional connection options, change and test the connection implementation deliberately.

The sample uses Compose host `mysql` and database/user `ohcrud`. It reads `MYSQL_PASSWORD` from the PHP process environment. Native PHP needs that variable in both CLI and web processes, or a password supplied securely in the private settings file. For a database on the same machine, use `127.0.0.1` as the host.

## Initialize the schema

```sh
php private/migrate.php --status
php private/migrate.php
```

This creates the configured database if necessary, framework tables, migration history, and a home page. SQLite's parent directory must already exist. MySQL database creation requires additional privileges when the database is absent. No administrator is seeded. See [migrations](Migrations.md) for privileges, locking, and upgrade behavior.

## Start a local development server

Use the local configuration above and run from the repository root.

```sh
php -S 127.0.0.1:8000 -t public private/dev-router.php
```

In another terminal, check the application.

```sh
curl -i http://127.0.0.1:8000/example/publicEndPoint/
curl -i 'http://127.0.0.1:8000/test/?name=Ada'
```

Expect HTTP 200 with `Hello from ohCRUD!` and a page containing `Welcome, Ada!`. Visit `http://127.0.0.1:8000/login/` to sign in. Use the numeric address shown. The [local router](../private/dev-router.php) accepts only loopback requests, serves theme and component assets and supports raster uploads. Use HTTPS Compose to test passkeys, non-image downloads, proxy rules and image resizing. The local router is for development only.

## HTTPS development with Compose

Start Docker Desktop or Docker Engine before running the Compose commands below. Run the commands from the ohCRUD repository root.

1. For a fresh clone, run the following once. Keep existing settings and database credentials when upgrading. If you already have a `.env` file, add only the missing variables to it. Compose passes `MYSQL_PASSWORD` to PHP and MariaDB, and `MYSQL_ROOT_PASSWORD` only to MariaDB.

   ```sh
   (umask 077; set -C; {
       printf 'MYSQL_ROOT_PASSWORD=%s\n' "$(openssl rand -hex 32)"
       printf 'MYSQL_PASSWORD=%s\n' "$(openssl rand -hex 32)"
   } > .env)
   cp -n public/settings.sample.php public/settings.php
   openssl rand -hex 32
   ```

   Put the final command's output in `__OHCRUD_SECRET__` in the private settings file. Keep `/logs/`, `/ramdisk/` and Secure cookies enabled. For SQLite, [enable its mount](#optional-sqlite-mount) before starting Compose. The stack also starts MariaDB in SQLite mode.
2. Install and trust a local certificate tool such as `mkcert`, then generate the files expected by Nginx:

   ```sh
   mkcert -install
   mkcert -key-file private/key.pem -cert-file private/cert.pem ohcrud.test localhost 127.0.0.1 ::1
   ```

3. Add `127.0.0.1 ohcrud.test` to your hosts file. Ensure loopback ports 443 and 3306 are available, or adjust Compose bindings.
4. Prepare mounts and install dependencies:

   ```sh
   mkdir -p logs public/global/files
   docker compose run --rm composer_installation
   docker compose up -d --build mysql php web
   docker compose ps
   docker compose exec -T php php --ri gd
   docker compose logs mysql
   ```

   Verify GD in the PHP service. The standalone Composer image skips only the GD requirement because it does not serve the application. Wait until MariaDB is ready. `depends_on` does not establish database readiness. Ensure the container PHP user can write `logs/` and `public/global/files/`. Set ownership for your platform instead of granting world-write permissions.

5. For a new database, [create the first administrator](#create-the-first-administrator). The setup script applies pending migrations before creating the account. To apply migrations separately, for example when upgrading an existing database, use the one-off PHP container command below.

   ```sh
   docker compose run --rm -v "$PWD/private:/private:ro" \
       -e OHCRUD_PUBLIC_PATH=/app php php /private/migrate.php
   ```

6. Visit `https://ohcrud.test/`. The supplied Nginx configuration listens on HTTPS only. Same-origin browser calls work; add the exact HTTPS origin to the route allowlist if needed for your deployment/proxy configuration.

Stop with `docker compose down`. Do not add `-v` unless you intend to delete the named database volume. Compose is a development topology with published database ports, development credentials, and Xdebug; adapt it before production.

### Optional SQLite mount

The default Compose setup stores MariaDB data in the `mysqldata` volume and leaves `data.db` alone. After updating an older MariaDB setup, run `docker compose up -d mysql php web` to apply the change. If Docker previously created an empty directory at the repository root, `rmdir data.db` removes it only when empty.

For SQLite, set `DRIVER` to `SQLITE` and `SQLITE_DB` to `/data/data.db` in `public/settings.php`. Keep your existing database file at the repository root. For a new database only, run `touch data.db` and ensure the PHP worker can write the file.

For a persistent SQLite setup, add this line to the repository root's local `.env` file on macOS or Linux. This includes [docker-compose.sqlite.yml](../docker-compose.sqlite.yml) for all Compose commands, including migrations and administrator setup.

```dotenv
COMPOSE_FILE=docker-compose.yml:docker-compose.sqlite.yml
```

The override requires an existing file. Without the override, files written under `/data` stay inside the PHP container and are lost when it is replaced.

## Create the first administrator

The setup script requires Bash and the OpenSSL command. Install Composer dependencies and configure `public/settings.php` before running it.

### Docker Compose

Keep Docker Desktop or Docker Engine running and complete the [HTTPS Compose setup](#https-development-with-compose) through step 4. That step starts the ohCRUD `mysql`, `php`, and `web` services. Wait until MariaDB is ready before creating the account. The script runs PHP in a one-off Compose container on the same network as MariaDB. The running `php` and `web` services serve the site when you sign in.

```sh
./private/create-admin.sh --docker admin admin@example.com
```

### Native PHP on macOS or Linux

Make PHP available on your `PATH`. If your installation uses MySQL or MariaDB, start that database service before running the script.

```sh
./private/create-admin.sh admin admin@example.com
```

### Initial sign-in

In both modes, use a username of 3–32 lowercase letters or digits and a valid email address. The script checks that the database has no users, applies pending migrations, and prints a randomly generated 32-character initial password after creating the administrator.

Sign in at `/login/`, then open **Account security → Password** at `/security/` to replace the initial password. Choose at least eight characters, including an uppercase letter, a lowercase letter, and a number. You can also set up an authenticator app and, when allowed by the site, add a passkey.

### Manual native provisioning

To use a password you supply, export the following variables and run the PHP command after applying the migrations.

| Variable | Constraint |
| --- | --- |
| `OHCRUD_ADMIN_USERNAME` | 3–32 lowercase letters/digits |
| `OHCRUD_ADMIN_EMAIL` | Valid email address |
| `OHCRUD_ADMIN_PASSWORD` | At least 15 characters |

With the variables exported, run:

```sh
php private/create-admin.php
unset OHCRUD_ADMIN_PASSWORD
```

## Configuration reference

Definitions come from [settings.sample.php](../public/settings.sample.php) and [routes.php](../public/routes.php).

| Constant/group | Meaning and default |
| --- | --- |
| `__SELF__` | Absolute public directory with trailing slash |
| `__SITE__`, `__DOMAIN__`, `__SUB_DOMAIN__` | Host-derived values; the domain calculation is a simple label split, not a public-suffix parser |
| `__APP__` | Application name, also used in cache namespacing and TOTP issuer |
| `__OHCRUD_BASE_API_ROUTE__` | `/ohcrud`; coordinate changes with server rules and clients |
| `__OHCRUD_DEBUG_MODE__` | `false`; enables diagnostic output and constructor schema initialization when true |
| `__OHCRUD_DEBUG_MODE_SHOW_SQL__` | `false`; SQL display also requires debug mode |
| `__OHCRUD_DEBUG_EXPANDED_LEVEL__` | `3`; HTML debugger expansion |
| `__OHCRUD_ADMIN_ENABLE_SQL_EXECUTION__` | `false`; controls raw admin SQL execution |
| `__OHCRUD_LOG_ENABLED__`, `__OHCRUD_LOG_PATH__` | Logging enabled, default `/logs/` |
| `__OHCRUD_CACHE_ENABLED__`, `__OHCRUD_CACHE_PATH__` | Cache disabled, default `/ramdisk/` |
| `__OHCRUD_SECRET__` | Unique secret; replace the placeholder before first use |
| `__OHCRUD_SESSION_LIFETIME__` | `3600` seconds, session cookie and authentication lifetime |
| `__OHCRUD_SESSION_SECURE_COOKIE__` | `true`; requires HTTPS for normal browser session use |
| `__OHCRUD_PASSKEY_ENABLED__` | `false` by default. Controls site-wide passkey sign-in and enrollment under **Server → Settings**. |
| `__OHCRUD_PASSKEY_ORIGIN__` | Empty by default. Set the canonical HTTPS origin to make passkey sign-in available in the admin UI. |
| `__X_FRAME_OPTIONS__`, `__X_CONTENT_TYPE_OPTIONS__` | `SAMEORIGIN`, `nosniff` |
| `__OHCRUD_DB_STAMP__` | `true`; creation/modification timestamp and user columns |
| `__OHCRUD_DB_CONFIG__` | Single PDO connection configuration |
| `__OHCRUD_CMS_CACHE_DURATION__` | `3600` seconds for eligible Markdown fragments |
| `__OHCRUD_CMS_ADMIN_THEME__`, `__OHCRUD_CMS_ADMIN_LAYOUT__` | `admin`, `edit`; action-specific layouts can override |
| `__OHCRUD_CMS_DEFAULT_THEME__`, `__OHCRUD_CMS_DEFAULT_LAYOUT__` | `focus`, `index` |
| `__OHCRUD_CMS_LAZY_LOAD_IMAGES__` | `false`; adds lazy loading where absent |
| `__OHCRUD_CMS_MINIFY_CSS__`, `__OHCRUD_CMS_MINIFY_JS__` | `false`; generated bundles require writable `public/global/minified/` |
| `__OHCRUD_CMS_ASSET_VERSION__` | Empty release identifier; change for preserved-metadata deployments |
| `__OHCRUD_ALLOWED_IPS_ENABLED__`, `__OHCRUD_ALLOWED_IPS__` | Optional API source-IP allowlist, disabled by default |
| `__OHCRUD_ALLOWED_ORIGINS_ENABLED__`, `__OHCRUD_ALLOWED_ORIGINS__` | API origin checks, enabled by default |
| `__OHCRUD_ENDPOINTS__`, `__OHCRUD_DEFAULT_PATH_HANDLER__` | Controller map and CMS fallback |

Continue with the [quickstart](quickstart.md). For failures, use the [troubleshooting table](deployment-and-testing.md#troubleshooting).
