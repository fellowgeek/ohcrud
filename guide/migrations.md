# Migrations

Configure `public/settings.php`, install dependencies, then run from the repository root.

```sh
composer --working-dir=public install
php private/migrate.php --status
php private/migrate.php
```

The command uses the single connection in `__OHCRUD_DB_CONFIG__`. It creates a
missing SQLite database file or MySQL database, initializes `Users`, `AuthState`,
`Pages` and `Files`, and applies pending migrations from `private/migrations/`.
SQLite's parent directory must exist and be writable. Creating a MySQL database
requires `CREATE DATABASE` privileges. An existing database only needs the
privileges required by table setup and pending migrations.

Debug mode may remain disabled. Existing debug-mode table initialization still
works, but numbered migrations run only through the CLI. Existing rows are
preserved. A fresh Pages table receives its initial home page. No administrator
account is created by the migration command. For a new database, the
[first administrator script](installation.md#create-the-first-administrator)
runs migrations and creates the account in one step. Alternatively, provision
one separately with `private/create-admin.php` and its documented
`OHCRUD_ADMIN_USERNAME`, `OHCRUD_ADMIN_EMAIL` and
`OHCRUD_ADMIN_PASSWORD` environment variables.

`--status` lists applied and pending migrations without creating databases or
tables. Exit status is zero on success and nonzero on invalid arguments,
configuration failures, changed history, lock contention or migration failures.

For the repository's Compose layout, mount the private commands into a one-off PHP
container and select its existing application mount.

```sh
docker compose run --rm -v "$PWD/private:/private:ro" \
    -e OHCRUD_PUBLIC_PATH=/app php php /private/migrate.php
```

`OHCRUD_PUBLIC_PATH` is optional and defaults to `../public` relative to the
command. The command never loads the HTTP bootstrap or routes a web request.

## Writing migrations

Use an increasing numeric prefix and a descriptive name, for example
`005-page-index.sql` or `006-content-update.php`. Versions must be unique, including
across SQL and PHP files. SQL files execute on the configured database and should
support both engines. For engine-specific operations, a PHP file returns a callable.

```php
<?php
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

// Add the application schema update using the supplied connection.
return function ($db, $driver) {
    // $driver is 'sqlite' or 'mysql'; $db is a PDO connection.
    $db->exec('CREATE TABLE IF NOT EXISTS Labels (ID INTEGER PRIMARY KEY)');
};
```

The generic admin editor excludes the `Migrations` table. Use `php private/migrate.php --status` to review it.

`Migrations` records each filename, SHA-256 checksum and completion timestamp only
after successful execution. Repeat runs skip completed migrations. Never edit or
remove an applied file. Add another migration instead. The runner refuses changed
or missing history, duplicate versions, or newly introduced older migrations before
initializing tables or applying pending work.

SQLite migration bodies and their history records run in one transaction. MySQL
DDL implicitly commits, so failed migrations may leave partial schema changes.
Write MySQL migrations to resume safely, inspect failures, and then rerun. Do not
commit or roll back the runner's SQLite transaction inside a PHP migration.
Base table initialization is idempotent but occurs separately from these per-file
transactions. This command applies forward migrations. It does not implement
automatic rollback or destructive reset commands.

Concurrent runs are rejected with a MySQL database advisory lock or a SQLite lock
file beside the database. Keep the SQLite `.migration.lock` file in place. Removing
an active lock file would defeat coordination between processes.

Migration `002-audit-columns.php` provisions framework audit columns before normal
writes. The generic CRUD helper retains its existing handling for custom tables.

Migration `003-passkeys.php` creates passkey storage with site-wide sign-in off.
Migration `004-passkey-status.php` adds per-key controls. Existing registrations
stay enabled subject to the site-wide setting. Apply both before enabling sign-in.

## Rehearse an application change

Suppose [the Notes migration](models.md#create-the-schema) is version 005 and the application lists published notes in ID order. Check the largest applied and pending number before choosing 006. For a fresh disposable checkout, save this as `private/migrations/006-notes-status.sql` only after creating the Notes table.

```sql
CREATE INDEX idx_notes_status_id ON Notes (STATUS, ID);
```

```sh
php private/migrate.php --status
php private/migrate.php
php private/migrate.php --status
php private/migrate.php
```

Look for **Pending** before the first run, **Applied** afterward and **0 migration(s) applied** on the final run. A version such as `006` and `6` counts as the same number. Use digits, a hyphen or underscore, a descriptive name containing letters, digits, underscores or hyphens, and a lowercase `.sql` or `.php` extension. Other filenames can be skipped during discovery.

If a MySQL DDL statement succeeds but the history write fails, the index can already exist. Inspect the target schema and the recorded checksums before retrying. For complex changes, use a PHP migration that inspects driver metadata and verifies any existing object before proceeding. In a shared project, introduce a nullable column first, deploy code that supports both schemas, backfill and verify it, then enforce a stricter constraint in a later version.

## Regression checks

```sh
python3 private/tests/migrations.py
python3 private/tests/migrations.py --mysql
```

The default test uses a disposable SQLite database. The MySQL variant uses the
running Compose MariaDB service, creates a uniquely named test database, and drops
only that database afterward. Neither test loads local application settings.

## Source and next steps

The command is [private/migrate.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/private/migrate.php). Ordering, checksums, and locks are implemented in [Migrations.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/ohcrud/Migrations.php). Add application tables using the [Notes migration example](models.md#create-the-schema), then follow the [deployment procedure](deployment.md#production-deployment).
