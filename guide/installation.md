# Installation

Set up a fresh copy of ohCRUD 3.0 with SQLite and the PHP development server. This path works on macOS and Linux. Use [Docker Compose](compose.md) for HTTPS or MariaDB, or follow the [upgrade guide](upgrade.md) if you already have a database.

## Run it locally

Install PHP 8.2 or later with PDO SQLite, GD, Fileinfo, Mbstring, OpenSSL and sessions. You also need Git, Composer, Bash and the OpenSSL command. Check the active PHP binary before installing packages.

```sh
php -v
php -r 'print_r(PDO::getAvailableDrivers());'
composer --version
```

Look for `sqlite` in the driver list. Clone the framework and generate settings before you install dependencies. From this point on, run commands in the framework repository root.

```sh
git clone https://github.com/fellowgeek/ohcrud.git
cd ohcrud
php private/setup-local.php
composer --working-dir=public install
composer --working-dir=public check-platform-reqs
```

The setup script creates a private `public/settings.php` with a random application secret, configures `var/data.db`, prepares log, cache, upload and bundle directories, and allows cookies over loopback HTTP. It stops if local settings or the database already exist. **Keep your existing settings and secret** when resuming an installation.

For a new site, replace the example email and run the two commands below. The first applies migrations and creates an administrator. Keep the generated password private. To skip account creation, substitute `php private/migrate.php` for the first command.

```sh
./private/create-admin.sh admin admin@example.com
php -S 127.0.0.1:8000 -t public private/dev-router.php
```

Open `http://127.0.0.1:8000/login/`. Sign in and replace the initial password under **Account security → Password**. Now [publish a page](publish.md), or [build your first endpoint](quickstart.md). Press Ctrl+C to stop the server. On subsequent days, run just the server command.

## Prerequisites

| Requirement | Purpose |
| --- | --- |
| PHP 8.2+ for the checked-in dependency lock | The WebAuthn library requires at least 8.2. The Compose image uses 8.5. |
| Composer | Install `public/composer.lock` dependencies and PSR-4 autoloading |
| PDO plus `pdo_sqlite` or `pdo_mysql` | SQLite files or MySQL/MariaDB connections |
| OpenSSL, sessions, JSON, PCRE, hash | Encryption, authentication, requests, and rendering |
| Fileinfo and GD with JPEG/PNG/GIF/WebP support | Upload inspection and image processing |
| Mbstring | Unicode handling. Check your PHP build and dependency requirements |
| Writable private log/cache/session directories | Runtime state. Keep these outside the document root |
| Writable `public/global/files/` | Uploaded media |

The framework does not use the separate SQLite3 class extension for its database layer. Curl is useful for the smoke checks below, but the default framework HTTP path does not require PHP's cURL extension. Optional dependency integrations can have additional requirements. Run Composer's platform check in the actual serving runtime as well as on the host.

## Initialize the schema

Use these commands for manual setup or an existing application. The administrator script already ran migrations if you used the quick path.

```sh
php private/migrate.php --status
php private/migrate.php
```

This creates the configured database if necessary, framework tables, migration history, and a home page. SQLite's parent directory must already exist. MySQL database creation requires additional privileges when the database is absent. No administrator is seeded. See [migrations](migrations.md) for privileges, locking, and upgrade behavior.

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

Expect HTTP 200 with `Hello from ohCRUD!` and a page containing `Welcome, Ada!`. Visit `http://127.0.0.1:8000/login/` to sign in. Use the numeric address shown. The [local router](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/private/dev-router.php) accepts only loopback requests, serves theme and component assets and supports raster uploads. Use HTTPS Compose to test passkeys, non-image downloads, proxy rules and image resizing. The local router is for development only.

## Create the first administrator

The setup script requires Bash and the OpenSSL command. Install Composer dependencies and configure `public/settings.php` before running it.

### Docker Compose

Keep Docker Desktop or Docker Engine running and complete the [HTTPS Compose setup](compose.md#https-development-with-compose) through step 4. That step starts the ohCRUD `mysql`, `php`, and `web` services. Wait until MariaDB is ready before creating the account. The script runs PHP in a one-off Compose container on the same network as MariaDB. The running `php` and `web` services serve the site when you sign in.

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

Run the provisioner, then remove the password from the environment.

```sh
php private/create-admin.php
unset OHCRUD_ADMIN_PASSWORD
```
