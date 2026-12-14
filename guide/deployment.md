# Server deployment

Deploy an ohCRUD application to a PHP host with persistent storage. GitHub Pages can serve this manual. The CMS, API and admin panel need a running PHP application and a database.

## Production deployment

1. Back up the database, uploaded media, private configuration, and application secret together. Rehearse restore and retain the migration files corresponding to the backup.
2. Install the locked dependencies in the release artifact.

   ```sh
   composer --working-dir=public install --no-dev --prefer-dist --optimize-autoloader
   composer --working-dir=public check-platform-reqs
   composer --working-dir=public audit --locked
   ```

3. Supply `public/settings.php` securely. Keep debug, SQL debug output, and raw admin SQL execution disabled. Keep the existing application secret stable. Configure HTTPS and Secure cookies, and set the correct allowed origins.
4. Provision writable log/cache/session/upload directories and, if enabled, the minified-bundle directory. Keep private files and the SQLite database outside the document root. Composer dependencies can stay read-only. HTML Purifier stores its definitions in the private cache when enabled and writable, and runs without a disk cache otherwise. Use a migration identity with required schema privileges. Avoid granting runtime schema privileges just to initialize tables.
5. Inspect migration status and apply pending changes once from the deployment environment.

   ```sh
   php private/migrate.php --status
   php private/migrate.php
   ```

6. Deploy compatible code and reload PHP/server configuration through your process. Update `__OHCRUD_CMS_ASSET_VERSION__` when assets retain metadata. Smoke-test public pages, login, permissions, and an authorized write before considering the release complete.

Migration rollback is not automatic. For MySQL DDL failures, inspect partial changes before retrying. Use a forward repair or a rehearsed backup restore. Do not delete migration history to force a rerun. Custom tables should already have audit columns before runtime writes. See [migration guarantees](migrations.md).

## Web server and proxy contract

The document root is `public/`. Use [private/nginx.conf](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/private/nginx.conf) as the implemented server reference and adapt its TLS paths/FPM upstream for your environment. Preserve its protections for templates, dependency files, hidden files, and uploaded executable content. Non-raster downloads use attachment and sandbox headers. The image endpoint has an Nginx rate limit. Adapt it if the API base prefix changes.

The repository does not include an Apache `.htaccess` file. An Apache deployment must implement front-controller rewriting and equivalent access/upload protections itself. Rewriting alone is insufficient. The [loopback server](installation.md#start-a-local-development-server) serves local pages, assets and API calls. Use the full web server for deployment.

Behind a proxy, ensure the application sees the intended host/scheme and client address. There is no general trusted-proxy configuration layer in the framework. IP filtering and authentication throttling use `REMOTE_ADDR`. A proxy address shared by every request changes their behavior. Restrict accepted hostnames at the web server because site/domain values derive from the request host.

The supplied Compose topology uses development credentials, a published database port, mutable image tags, and Xdebug. Treat it as development infrastructure, not a production deployment recipe. Provision a production PHP build and database policy deliberately.

## Example release layout

A typical single-host installation uses Nginx for HTTPS and static files, a PHP-FPM pool for application requests, and a private SQLite file or MySQL service. Keep a directory per release and move durable data into storage that survives a code change. The names below are examples to adapt to your host.

```text
/srv/studio/
    current/                     active release
        public/                  web server document root
            index.php
            settings.php         supplied at deployment
            global/files/        persistent public uploads
            global/minified/     generated bundles
        private/                 CLI scripts and migrations
    state/
        logs/
        cache/
        sessions/
        data.db                  SQLite only
```

Give the PHP worker read access to application code. Grant writes to the runtime directories it uses. Keep the database, logs, session files and secret configuration outside public file-serving rules. On a read-only release, inject settings at deploy time and change them through the deployment process. Admin settings that rewrite PHP definitions require file and directory writes and are unavailable on an immutable or symlinked configuration.

For SQLite, the parent directory must be writable too. For MariaDB, check that both the PHP-FPM environment and CLI see the same application credentials and host. A shell export alone does not configure a service manager’s PHP pool. If the worker and CLI run as different accounts, verify that both can use the required paths without granting global write access.

## Configure a new host

1. Point the host at `/srv/studio/current/public`. Set the intended hostname, TLS certificate and key, and replace the Compose-only `php:9000` target with the address of your FPM pool. Keep private scripts outside that root.
2. Start from the complete repository Nginx configuration linked above. Review `try_files`, FastCGI script paths, upload protections, denied file patterns, the image endpoint and the log path together. Keep Nginx and PHP-FPM on the same release. Use the host's configuration test, such as `nginx -t`, before reloading.
3. Use [manual configuration](configuration.md) for a fresh secret or restore the existing one. Set `__OHCRUD_SESSION_SECURE_COOKIE__` to `true`, enforce HTTPS, and review session storage. Check [OWASP’s session guidance](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) for cookie and transport considerations.
4. Configure private log and cache paths with trailing slashes. Point the SQLite setting to `/srv/studio/state/data.db` if applicable. Match PHP upload limits to the proxy and application limits. Store confidential downloads separately from public uploads. Review [file upload guidance](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) for storage and authorization controls.
5. Replace development origins in `public/routes.php` with the exact HTTPS origins the application needs. If passkeys are enabled, set the canonical origin before enrollment. Remove sample endpoints and the sample test view when you no longer need them.
6. Follow the [release steps](#production-deployment) above. For a first launch with no users, provision the [first administrator](installation.md#create-the-first-administrator) in the target environment. Protect the generated password and change it immediately after login.

## Verify the cutover

Use your actual origin and a known public URL. These requests read the response headers and status without using saved cookies.

```sh
origin=https://studio.example.com
curl -fsS -o /dev/null -w 'Home %{http_code}\n' "$origin/"
curl -fsS -o /dev/null -w 'Login %{http_code}\n' "$origin/login/"
curl -sS -o /dev/null -w 'Admin %{http_code}\n' -X POST \
    -H 'Content-Type: application/json' -d '{}' "$origin/ohcrud/admin/getTableList/"
```

With a published public home page and default routes, expect 200, 200 and 401. An additional gateway can reject the last request earlier. Confirm protected operations never return administrator data to visitors. In a browser, check one sign-in, the administrator’s table list, a permitted draft save and its visibility in a separate session. Check private logs for new errors and verify theme assets came from this release.

## Recover from a failed release

Stop new writes and capture the failing status, deployment revision and migration state. If the prior application remains compatible with the schema, restore its code and asset version and reload the PHP workers. If the schema is incompatible, use a tested forward repair or restore the matching database, uploads, settings, secret and code together. Reconcile writes since the backup before restoring service. Keep failed release evidence private.

For multiple hosts, coordinate a single migration run, a common session strategy, consistent settings and shared or replicated uploads. Clear stale caches on each host. A local filesystem cache or local PHP sessions on one machine will not automatically reach the others.
