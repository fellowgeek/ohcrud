# Local development

Choose a runtime based on the behavior you need to exercise. Keep one configuration and one database per development checkout. Use another disposable checkout for integration tests that create or delete records.

## Choose a runtime

| Need | Native PHP | Docker Compose |
| --- | --- | --- |
| First CMS page, component or endpoint | [SQLite quick start](installation.md) | Supported |
| Browser origin | `http://127.0.0.1:8000` | `https://ohcrud.test` |
| SQL | SQLite by default after local setup, native MySQL with manual settings | MariaDB by default, optional SQLite file mount |
| HTTPS, passkeys, web-server rewrites and attachment headers | Use a full HTTPS server | [Compose guide](compose.md) |
| Daily restart | Run the PHP server command again | `docker compose up -d mysql php web` |

The PHP router checks both the peer address and the Host header. Use the numeric loopback address shown here, including the port. `localhost` is a different host. The [PHP development server](https://www.php.net/manual/en/features.commandline.webserver.php) belongs on a private development machine.

## Start a work session

After [installation](installation.md), verify the active PHP binary and migration state. Start the web process in the foreground.

```sh
php -v
composer --working-dir=public check-platform-reqs
php private/migrate.php --status
php -S 127.0.0.1:8000 -t public private/dev-router.php
```

If a teammate added migrations, inspect the files first, back up data you need and run `php private/migrate.php` against the intended database. Restart the server with Ctrl+C and the last command. There’s no need to recreate the administrator or rerun setup.

## Make a small change

1. Visit `/test/?name=Ada` and find the heading in `public/app/views/cms/test.phtml`. Change the greeting text, keep the guard and escaping, then reload.
2. For application logic, add an annotated method to an application controller and map its prefix in `public/routes.php`. Try the [greeting tutorial](quickstart.md) to see both files together.
3. For presentation, keep a component’s template and assets near its PHP class. Make sure the filename and namespace match exactly, even on a case-insensitive disk.
4. Inspect the request status and body in browser developer tools. PHP terminal output shows the request. For application errors check `var/logs/` after local setup, or the configured log path and **Logs** in the admin panel.

From a second terminal, exercise public and restricted paths separately.

```sh
curl -i http://127.0.0.1:8000/example/publicEndPoint/
curl -i http://127.0.0.1:8000/example/protectedEndPoint/
curl -i -X POST http://127.0.0.1:8000/example/publicEndPoint/
php -l public/app/views/cms/test.phtml
git diff --check
```

With fresh unauthenticated requests, expect **200**, **401** and **405**. The first example returns HTML. A missing password can produce a challenge with an empty body. Read the status before decoding JSON. CLI routing skips HTTP checks, so use HTTP for permission tests.

## Where changes persist

| Change | Storage and maintenance |
| --- | --- |
| PHP, views, routes and themes | Source files tracked by Git. Refresh the page or reload PHP if using a persistent opcode cache. |
| Pages edited in the browser | Database records. Plan a content export or migration when moving environments. |
| Uploaded media | File in `public/global/files/` plus a `Files` record. Preserve both. |
| Local credentials | Private `public/settings.php`, possibly a Compose `.env`. Keep out of commits. |
| Generated files | Private cache directory and `public/global/minified/`. Clear through **Server → Clear cache** when needed. |

After updating dependencies, use Composer in `public/`. A routine class addition under the existing PSR-4 paths needs no manifest change. Check the [coding conventions](style.md) and run [targeted tests](testing.md) before committing. Replace the Git remote with your own repository before publishing an application derived from a clone.
