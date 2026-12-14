# What’s new in 3.0

Version 3.0 adds optional passkeys, expands the admin tools and includes a local SQLite installer. Existing applications need PHP 8.2 or later.

## Released December 13, 2026

The minimum PHP version moves from 8.1 to 8.2 for the WebAuthn dependency. This runtime requirement is the reason for a major version change.

- Sign in with optional passkeys, manage credentials and change passwords from Account security. Administrators can manage individual passkeys and site settings.
- View web server, PHP, JSON and plain text logs. The table editor remembers column choices and hides selected audit and credential columns by default. Internal migration and authentication tables stay outside generic CRUD.
- Start a local SQLite project with generated settings and the loopback router. Compose uses local database credentials and binds HTTPS and MariaDB to loopback. The SQLite bind mount is opt-in.
- The dependency lock includes updates for WebAuthn, OTPHP, CBOR, PKI and Symfony Serializer.

## Upgrading from 2.6

1. Back up your database, uploads, existing settings and application secret. Keep the original secret and all applied migrations. Compare your settings with [the sample](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/settings.sample.php) and preserve application routes and custom code.
2. Upgrade CLI and web PHP to 8.2 or later with the [required extensions](installation.md#prerequisites). Run `composer --working-dir=public install` and `composer --working-dir=public check-platform-reqs`.
3. For an existing Compose volume, set `MYSQL_ROOT_PASSWORD` and `MYSQL_PASSWORD` in the ignored root `.env` to match its current accounts. Changing environment values alone does not rotate an initialized database's passwords. Replace shared development passwords in MariaDB and update the application configuration together. Enable the [SQLite override](compose.md#optional-sqlite-mount) if your installation uses `data.db`.
4. Run `php private/migrate.php --status` and `php private/migrate.php` in the target environment, or use the [Compose command](migrations.md). Migrations 003 and 004 add passkey storage and status. If an application already uses these version numbers, reconcile the migration sequence on a staging copy before upgrading. Never rename applied files or delete history.
5. Passkeys are optional. For enrollment configure [the canonical HTTPS origin](authentication.md#passkey-sign-in) and use **Server → Settings**. Read-only deployments can set the switches in their deployment configuration.
6. Reload PHP and refresh cached browser assets. Check sign-in, a protected write and your own routes. See [deployment and recovery](deployment.md) for the complete checklist.
