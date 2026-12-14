# Guide for coding agents

Use this page to plan an ohCRUD 3.0 change in a framework checkout. Each guide on this site has a Markdown source. The [small index](../llms.txt) points to individual topics. The [full bundle](../llms-full.txt) includes all guides and examples in reading order.

## Establish the working context

1. Check the working directory, branch and local instructions. The application checkout contains `public/index.php` and `private/migrate.php`. The `gh-pages` branch contains this website only.
2. Read the project's [AGENTS.md](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/AGENTS.md) and [style guide](style.md). Check the version in `public/ohcrud/Core.php` and PHP constraints in `public/composer.json`. If they differ from this guide, trust the installed code.
3. Read the implementation, its callers and adjacent tests before editing. Record the required URL, verb, permission, payload, output and failure cases.
4. Check `git status --short` and preserve unrelated work. Use `public/settings.sample.php` for configuration names. Avoid printing private settings, secret environment values or database contents.

```sh
git status --short --branch
git grep -n '__OHCRUD_ENDPOINTS__' -- public/routes.php
git grep -n 'function show' -- public/app/controllers
git grep -n 'function read(' -- public/ohcrud/DB.php
```

An empty search can be expected. For example, `show` appears in the tutorial’s Notes controller only after you create it.

## Choose the smallest change

| Task | Inspect first | Deliver and verify |
| --- | --- | --- |
| Publish editorial content | [CMS pages](pages.md), `cPages::save` | Confirm the URL is free, save in the intended environment with permission, and check draft and anonymous behavior. |
| Add a code-owned page | [File views](quickstart.md#3-add-a-rendered-page), `public/app/views/cms/test.phtml` | Add a guarded lowercase view. Check it does not shadow protected content, and escape output. |
| Expose a controller | [Routing](routing.md), `cExample` and `public/routes.php` | Add the prefix and one annotated public method. Check wrong verb, bad data and access. |
| Store application data | [Models](models.md), [migrations](migrations.md) and `DB.php` | Add the next unused migration, provide audit columns and bind values. Verify a second migration run is a no-op. |
| Reuse page markup | [Components](components.md), `Component.php` | Match class and path case. Fill `content->html`, register assets, check escaping and repeated markers. |
| Ship a layout | [Themes](themes.md), `public/themes/focus/index.html` | Keep the required CMS markers, use relative assets and test normal and admin sessions. |
| Change sign-in | [Authentication](authentication.md), `cUsers`, `Users`, `Passkeys` | Trace pending and verified sessions, CSRF, permission limits and invalidation. Use disposable credentials. |
| Change administration | [Admin API](admin-api.md), `cAdmin` and `admin.js` | Match the UI action, endpoint and response. Verify admin access and lower-privilege rejection. |

## Preserve the contracts

- Use four spaces, explicit boolean checks, strict sentinel comparisons and short comments above meaningful steps. Keep the `OHCRUD` guard. Follow filenames and namespace case.
- The router maps a prefix plus method. It requires `Endpoint` attributes. An inherited `Permission` still applies. Lower positive numbers have more access. Public is `-1`.
- JSON must be an object. Read fields from `$request->payload`. Check `CSRF` inside each browser write handler, even in debug mode. Check the current account’s authority over the selected record.
- CRUD helpers return the instance. `first()` returns a row or `false`. Check `success` immediately and use a field allowlist. Bind values, and allow only known SQL identifiers.
- Set the output type, fill `data`, then return `output()`. Return immediately after an error response. Keep secrets out of serializable properties.
- Preserve the distinction between a controller sending an HTTP response and a component returning rendered content. No generator, ORM or middleware registration is needed.

## Example task brief

Copy this into an agent session after adjusting the scope and test environment. The approval boundary for database changes belongs to the project owner.

```text
Implement a published-note read endpoint in this ohCRUD 3.0 checkout.
Use the existing Notes model and /notes/ controller prefix if present.
Expose GET /notes/show/?id=1 to the public. Require a positive integer.
Return only ID, TITLE and STATUS for published rows. Bind the ID.
Distinguish invalid input (400), missing or hidden rows (404),
database failure (500) and wrong method (405).
Preserve existing routes and local changes. Use a disposable SQLite
fixture for checks. Report changed files, tests and any unverified paths.
```

## Validate and hand off

Run commands from the framework root. Replace the paths with the files you changed. Keep the HTTP and CLI test paths separate because CLI dispatch skips web access restrictions.

```sh
git diff --check
php -l public/app/controllers/cExample.php
php -l public/app/views/cms/test.phtml
php private/tests/router.php
php private/tests/component.php
python3 private/tests/migrations.py
```

Use [the test matrix](testing.md) for wider coverage. Never aim write or delete fixtures at an existing application database. Keep dependencies, minified assets, local settings, uploads and credentials out of the change. Report observed statuses, any manual deployment actions, skipped checks and assumptions. Link to relevant source or guide sections so another developer can reproduce the result.
