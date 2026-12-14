# ohCRUD documentation

ohCRUD 3.0 is a PHP framework for database-backed websites, internal tools and APIs. Its CMS publishes Markdown, its admin interface edits records, and its router sends named requests to PHP methods you choose to expose.

## Where to start

- **I want a working site.** [Install PHP and SQLite](installation.md), [publish a page](publish.md) and open the [admin tools](admin.md). You can do this without writing a controller.
- **I want to build an application.** Follow [your first page and API](quickstart.md), then build [Notes with a migration, model and controller](models.md). Finish by [displaying records on a CMS page](notebook.md).
- **I maintain a server.** Check the [3.0 upgrade](upgrade.md), [runtime settings](configuration.md), [migration rules](migrations.md), [release procedure](deployment.md) and [failure guide](troubleshooting.md).
- **I work with a coding agent.** Use the [task guide](agents.md), the [Markdown index](../llms.txt) or the [complete text](../llms-full.txt).

Commands assume a terminal in the **framework repository root**. For a new project, start with the [framework source](https://github.com/fellowgeek/ohcrud). The documentation website is a separate static branch. PHP and its database run on your machine or application server.

## What you can build

| Goal | What ohCRUD provides | What you write |
| --- | --- | --- |
| Publish a website | [CMS pages](pages.md), Markdown Extra, media, login and theme selection | Layouts, page text and reusable [components](components.md) |
| Serve JSON | [Literal route prefixes and endpoint attributes](routing.md), status and error helpers | Parameter validation, business rules, field selection and record access |
| Work with data | SQLite and MySQL/MariaDB via [PDO helpers](database.md), schema inspection and [migrations](migrations.md) | Tables, indexes, joins, transactions and ownership rules |
| Manage a team | [Sessions, tokens, TOTP and optional passkeys](authentication.md), numeric permissions | Role assignments, recovery process and app-specific checks |
| Operate an application | [Admin CRUD](admin-api.md), user management, [logs and cache](core.md), uploads | Hosting, backups, monitoring and production configuration |

Use ohCRUD when you want to follow a request through ordinary PHP and SQL. The [request lifecycle](architecture.md) explains where to extend it. For example, a class attribute controls access to a controller, while a bound predicate on the query limits which records it can return. The framework leaves relationship mapping, job delivery and tenant isolation to the application.

## Repository map

| Location | What lives there |
| --- | --- |
| `public/index.php` | Web and CLI bootstrap, session and router |
| `public/settings.sample.php` | Template for private deployment settings |
| `public/routes.php` | Endpoint map, origin and IP policy, CMS fallback |
| `public/ohcrud/` | Core, DB, Router, Users, Passkeys, SiteSettings, attributes and migration runner |
| `public/app/models/` | DB-backed models such as `mPages` and the `mContent` rendering object |
| `public/app/controllers/` | Request handlers and CMS rendering |
| `public/app/views/cms/` | File-backed pages, login and error views |
| `public/app/views/admin/` | Templates inside the administration interface |
| `public/app/components/` | Component classes, local views and browser assets |
| `public/themes/` | Layouts and theme-specific files |
| `public/global/` | Shared assets and public uploads |
| `private/` | Setup scripts, server configuration, migrations and test runners |

## Version and conventions

The examples use **3.0.0**, PHP **8.2+**, the default `/ohcrud` prefix for built-in APIs and the sample `focus/index` theme. Application routes such as `/notes/` are independent of the built-in prefix. To check a contract in your own checkout, start with the [API reference](api.md) and verify the corresponding class. Source links point to the [documented revision](https://github.com/fellowgeek/ohcrud/tree/2fe40243250729641ab14bf1793f63b2ce491a6d).
