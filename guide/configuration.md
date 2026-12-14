# Configuration

The application reads `public/settings.php` at startup. This guide covers manual setup. The [local installer](installation.md) generates settings for a new SQLite project.

## Configure a local checkout

```sh
git clone https://github.com/fellowgeek/ohcrud.git
cd ohcrud
cp -n public/settings.sample.php public/settings.php
composer --working-dir=public install
composer --working-dir=public check-platform-reqs
php -m
```

Only copy settings for a new checkout. Preserve an existing installation's configuration. Composer autoloads `settings.php` and `routes.php`, so create settings before running framework commands. There is no automatic `.env` support. To use deployment environment variables, read them explicitly in your settings file and validate missing values.

Generate an application secret.

```sh
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Replace `__OHCRUD_SECRET__` with that value. Keep it private and stable. Passwords and encrypted tokens depend on it. With debug disabled, the web bootstrap rejects the sample placeholder or a secret shorter than 32 characters with HTTP 503.

### Local SQLite configuration

Create private runtime directories outside the repository and the upload directory.

```sh
mkdir -p "$HOME/.local/share/ohcrud/logs" "$HOME/.local/share/ohcrud/cache"
mkdir -p public/global/files
```

Edit the existing definitions in `public/settings.php` (do not define constants twice). Replace `/absolute/private/ohcrud` below with the absolute directory you just created.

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

Use trailing slashes for log/cache paths. Both the SQLite file and its parent directory must be writable by the PHP process. For local loopback HTTP only, set `__OHCRUD_SESSION_SECURE_COOKIE__` to `false`. Use `true` with HTTPS. Debug mode can remain `false` throughout setup.

### MySQL or MariaDB configuration

Select `DRIVER => 'MYSQL'`, then set `MYSQL_HOST`, `MYSQL_DB`, `USERNAME`, and `PASSWORD` in the same array. Keep all array keys. The implementation constructs a host/database DSN. There are no separate port, charset, or SSL configuration keys. If your deployment needs additional connection options, change and test the connection implementation deliberately.

The sample uses Compose host `mysql` and database/user `ohcrud`. It reads `MYSQL_PASSWORD` from the PHP process environment. Native PHP needs that variable in both CLI and web processes, or a password supplied securely in the private settings file. For a database on the same machine, use `127.0.0.1` as the host.

## Check the configuration

Run `php -l public/settings.php` and `php private/migrate.php --status` to check the syntax and target migration state. A fresh database can report that it has not been initialized. Continue with [schema setup](installation.md#initialize-the-schema) and [first login](installation.md#create-the-first-administrator).

## Configuration reference

Definitions come from [settings.sample.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/settings.sample.php) and [routes.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/routes.php).

| Constant/group | Meaning and default |
| --- | --- |
| `__SELF__` | Absolute public directory with trailing slash |
| `__SITE__`, `__DOMAIN__`, `__SUB_DOMAIN__` | Host-derived values. The domain calculation is a simple label split, not a public-suffix parser |
| `__APP__` | Application name, also used in cache namespacing and TOTP issuer |
| `__OHCRUD_BASE_API_ROUTE__` | `/ohcrud`. Coordinate changes with server rules and clients |
| `__OHCRUD_DEBUG_MODE__` | `false`. Enables diagnostic output and constructor schema initialization when true |
| `__OHCRUD_DEBUG_MODE_SHOW_SQL__` | `false`. SQL display also requires debug mode |
| `__OHCRUD_DEBUG_EXPANDED_LEVEL__` | `3`. HTML debugger expansion |
| `__OHCRUD_ADMIN_ENABLE_SQL_EXECUTION__` | `false`. Controls raw admin SQL execution |
| `__OHCRUD_LOG_ENABLED__`, `__OHCRUD_LOG_PATH__` | Logging enabled, default `/logs/` |
| `__OHCRUD_CACHE_ENABLED__`, `__OHCRUD_CACHE_PATH__` | Cache disabled, default `/ramdisk/` |
| `__OHCRUD_SECRET__` | Unique secret. Replace the placeholder before first use |
| `__OHCRUD_SESSION_LIFETIME__` | `3600` seconds, session cookie and authentication lifetime |
| `__OHCRUD_SESSION_SECURE_COOKIE__` | `true`. Requires HTTPS for normal browser session use |
| `__OHCRUD_PASSKEY_ENABLED__` | `false` by default. Controls site-wide passkey sign-in and enrollment under **Server → Settings**. |
| `__OHCRUD_PASSKEY_ORIGIN__` | Empty by default. Set the canonical HTTPS origin to make passkey sign-in available in the admin UI. |
| `__X_FRAME_OPTIONS__`, `__X_CONTENT_TYPE_OPTIONS__` | `SAMEORIGIN`, `nosniff` |
| `__OHCRUD_DB_STAMP__` | `true`. Creation/modification timestamp and user columns |
| `__OHCRUD_DB_CONFIG__` | Single PDO connection configuration |
| `__OHCRUD_CMS_CACHE_DURATION__` | `3600` seconds for eligible Markdown fragments |
| `__OHCRUD_CMS_ADMIN_THEME__`, `__OHCRUD_CMS_ADMIN_LAYOUT__` | `admin`, `edit`. Action-specific layouts can override |
| `__OHCRUD_CMS_DEFAULT_THEME__`, `__OHCRUD_CMS_DEFAULT_LAYOUT__` | `focus`, `index` |
| `__OHCRUD_CMS_LAZY_LOAD_IMAGES__` | `false`. Adds lazy loading where absent |
| `__OHCRUD_CMS_MINIFY_CSS__`, `__OHCRUD_CMS_MINIFY_JS__` | `false`. Generated bundles require writable `public/global/minified/` |
| `__OHCRUD_CMS_ASSET_VERSION__` | Empty release identifier. Change for preserved-metadata deployments |
| `__OHCRUD_ALLOWED_IPS_ENABLED__`, `__OHCRUD_ALLOWED_IPS__` | Optional API source-IP allowlist, disabled by default |
| `__OHCRUD_ALLOWED_ORIGINS_ENABLED__`, `__OHCRUD_ALLOWED_ORIGINS__` | API origin checks, enabled by default |
| `__OHCRUD_ENDPOINTS__`, `__OHCRUD_DEFAULT_PATH_HANDLER__` | Controller map and CMS fallback |

Continue with the [quickstart](quickstart.md). For failures, use the [troubleshooting table](troubleshooting.md#common-failures).
