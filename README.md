# ohCRUD 3.0.0

<a href="https://fellowgeek.github.io/ohcrud/"><img src="docs/logo.png" alt="ohCRUD website" width="144" height="144"></a>

[Website](https://fellowgeek.github.io/ohcrud/) · **[Documentation](https://fellowgeek.github.io/ohcrud/docs/)** · [API reference](https://fellowgeek.github.io/ohcrud/docs/api.html) · [For coding agents](https://fellowgeek.github.io/ohcrud/docs/agents.html)

ohCRUD is a lightweight PHP framework for building database-backed websites, internal tools, and APIs. It combines explicit controller routing, PDO CRUD helpers, session authentication, a Markdown CMS, and a database administration interface in a small, readable codebase.

## What you can build

- JSON endpoints with declared HTTP methods and permission thresholds.
- SQLite or MySQL/MariaDB applications with custom models and versioned migrations.
- Websites with database pages, PHP views, reusable components, and HTML themes.
- Administrative tools for content, tables, users, uploads, and logs.
- Authenticated applications with passwords, API tokens, authenticator apps and optional passkeys.

Models use SQL and fluent helpers. Your application defines relationships, business rules, and services.

## Run a new project locally

For a new SQLite project on macOS or Linux, use PHP 8.2+ with [the required extensions](https://fellowgeek.github.io/ohcrud/docs/installation.html#prerequisites), Git, Composer, Bash, and the OpenSSL command. For local HTTPS or MariaDB, follow the [Docker Compose guide](https://fellowgeek.github.io/ohcrud/docs/compose.html). For an existing application, read the [3.0 upgrade guide](https://fellowgeek.github.io/ohcrud/docs/upgrade.html#upgrading-from-26).

Replace `admin@example.com` with your email address. To skip account creation, run `php private/migrate.php` in place of the administrator script.

```sh
git clone https://github.com/fellowgeek/ohcrud.git
cd ohcrud
php private/setup-local.php
composer --working-dir=public install
composer --working-dir=public check-platform-reqs
./private/create-admin.sh admin admin@example.com
php -S 127.0.0.1:8000 -t public private/dev-router.php
```

Setup generates a private application secret and configures SQLite under `var/`. The administrator script applies migrations and prints a random initial password. Sign in at [the local login page](http://127.0.0.1:8000/login/) and change it under **Account security → Password**.

Open the [example page](http://127.0.0.1:8000/test/?name=Ada), then compare the [HTML response](http://127.0.0.1:8000/example/publicEndPoint/) with the [JSON response](http://127.0.0.1:8000/example/whoami/).

This HTTP server is for loopback development only. Restart it with the last command. Keep `public/settings.php`, the database, uploads and credentials out of Git.

## Documentation

Search the [ohCRUD documentation](https://fellowgeek.github.io/ohcrud/docs/) by topic, method, or route. Once your local server is running, try one of these walkthroughs.

- [Publish your first page](https://fellowgeek.github.io/ohcrud/docs/publish.html) in the Markdown editor, add a component, and check the result as a visitor.
- [Build a page and an API](https://fellowgeek.github.io/ohcrud/docs/quickstart.html) with a PHP controller, a route, and a CMS view.
- [Build a Notes feature](https://fellowgeek.github.io/ohcrud/docs/models.html) with a migration, a model, and a controller, then [display a record on a page](https://fellowgeek.github.io/ohcrud/docs/notebook.html).

Before deploying, change the Git remote to your own repository, remove unused sample endpoints and views, and follow the [server deployment checklist](https://fellowgeek.github.io/ohcrud/docs/deployment.html).

For coding agents, the [task guide](https://fellowgeek.github.io/ohcrud/docs/agents.html) maps common changes to source files and tests. Use [llms.txt](https://fellowgeek.github.io/ohcrud/llms.txt) to find individual Markdown chapters or download the [full manual](https://fellowgeek.github.io/ohcrud/llms-full.txt).

## Contributing

Follow the repository instructions in `AGENTS.md`, the [coding conventions](https://fellowgeek.github.io/ohcrud/docs/style.html), and the [testing guide](https://fellowgeek.github.io/ohcrud/docs/testing.html). To update the documentation, edit the [guide sources on `gh-pages`](https://github.com/fellowgeek/ohcrud/tree/gh-pages/guide).

## License

[MIT](LICENSE).
