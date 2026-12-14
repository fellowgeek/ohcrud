# ohCRUD 3.0.0

<img src="docs/logo.png" alt="ohCRUD" width="144" height="144">

ohCRUD is a lightweight PHP framework for building database-backed websites, internal tools, and APIs. It combines explicit controller routing, PDO CRUD helpers, session authentication, a Markdown CMS, and a database administration interface in a small, readable codebase.

## What you can build

- JSON endpoints with declared HTTP methods and permission thresholds.
- SQLite or MySQL/MariaDB applications with custom models and versioned migrations.
- Websites with database pages, PHP views, reusable components, and HTML themes.
- Administrative tools for content, tables, users, uploads, and logs.
- Authenticated applications with passwords, API tokens, authenticator apps and optional passkeys.

Models use SQL and fluent helpers; relationships, business validation, and application services stay explicit. There is no generated ORM, middleware pipeline, or plugin registry.

## Run a new project locally

Use PHP 8.2+ with PDO SQLite, GD, Fileinfo, Mbstring, OpenSSL and sessions, plus Composer, Bash and the OpenSSL command. For MariaDB, HTTPS or passkeys, follow the [Compose guide](docs/getting-started.md#https-development-with-compose). Existing installations should follow the [3.0 upgrade notes](CHANGELOG.md#upgrading-from-26).

```sh
git clone https://github.com/fellowgeek/ohcrud.git
cd ohcrud
php private/setup-local.php
composer --working-dir=public install
composer --working-dir=public check-platform-reqs
./private/create-admin.sh admin admin@example.com
php -S 127.0.0.1:8000 -t public private/dev-router.php
```

Use your own email address. Setup generates a private application secret and configures SQLite under `var/`. The administrator script applies migrations and prints a random initial password. Sign in at [the local login page](http://127.0.0.1:8000/login/) and change it under **Account security → Password**. To skip account creation, run `php private/migrate.php` in place of the administrator script.

This HTTP server is for loopback development only. Restart it with the last command. Keep `public/settings.php`, the database, uploads and credentials out of Git.

## Build on the framework

1. Open the [example page](http://127.0.0.1:8000/test/?name=Ada) and [example endpoint](http://127.0.0.1:8000/example/publicEndPoint/).
2. Follow the [quickstart](docs/quickstart.md) to add a controller, route and CMS view. Application code lives under `public/app/` and URL mappings live in `public/routes.php`.
3. Add your first application table with the [Notes example](docs/models-and-controllers.md). Keep migrations in `private/migrations/` and run `php private/migrate.php` after adding one.
4. Before publishing your own project, change the Git remote to your repository, remove unused sample endpoints and views, and follow the [deployment checklist](docs/deployment-and-testing.md).

## Documentation

| Guide | What you will learn |
| --- | --- |
| [Documentation index](docs/DOCUMENTATION.md) | Reading paths, project map, and API references |
| [Getting started](docs/getting-started.md) | Local PHP, Docker Compose, configuration, and first login |
| [Five-minute quickstart](docs/quickstart.md) | A working endpoint and page |
| [Architecture](docs/architecture.md) | Bootstrap, request lifecycle, inheritance, and extension points |
| [Routing](docs/Router.md) | Endpoint attributes, request bodies, HTTP methods, and access policy |
| [Models and controllers](docs/models-and-controllers.md) | Schema, CRUD, validation, joins, transactions, and responses |
| [Database reference](docs/DB.md) | Method signatures and return contracts |
| [Migrations](docs/Migrations.md) | Provisioning, ordered changes, and recovery |
| [CMS and admin](docs/cms-and-admin.md) | Publishing, content schemas, media, and administration |
| [Admin API reference](docs/Admin.md) | Endpoint paths and payload fields |
| [Components](docs/components.md) | Reusable PHP views, parameters, and assets |
| [Themes](docs/Themes.md) | Layouts, placeholders, and asset processing |
| [Authentication](docs/Users.md) | Sessions, permissions, tokens, and authenticator management |
| [Core reference](docs/Core.md) | Output, errors, logging, sessions, and caching |
| [Deployment and testing](docs/deployment-and-testing.md) | Release procedure, regression suites, and troubleshooting |

## Contributing

Read the [repository instructions](AGENTS.md) and [coding style guide](docs/STYLE_GUIDE.md). Keep changes focused, document public behavior, and run the [appropriate validation](docs/deployment-and-testing.md#validation).

## License

[MIT](LICENSE).
