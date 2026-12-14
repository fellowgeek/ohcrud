# ohCRUD coding style

This guide covers [ohCRUD 3.0.0](../CHANGELOG.md). Keep new code compatible
with PHP 8.2, the minimum in [composer.json](../public/composer.json).
Follow these conventions in new and modified code. Preserve nearby formatting
in small edits and leave unrelated legacy variations alone.

## 1. Explicit conditions

Spell out boolean checks. This is a deliberate project convention, including
checks of predicates such as `isset()`, `empty()`, and `file_exists()`.

```php
// Stop when caching is disabled.
if (__OHCRUD_CACHE_ENABLED__ == false) {
    return false;
}

// Skip the read when the cache file is missing.
if (file_exists($path) == false) {
    return false;
}

// An empty string is different from a failed read.
$json = file_get_contents($path);
if ($json === false) {
    return false;
}
```

- Prefer `if ($enabled == true)` over `if ($enabled)` and
  `if ($enabled == false)` over `if (!$enabled)` for boolean flags.
- Compare each boolean operand explicitly in `&&` and `||` conditions.
- Use direct value comparisons such as `$count > 0` or `$type == 'HTML'`.
  Do not wrap them in another comparison to `true`.
- Use `===` / `!==` when distinguishing types or sentinel values. For example,
  `stripos($text, 'json') !== false` must distinguish position `0` from failure.
  Likewise, preserve strict checks of database results and success state.
- Do not change comparison operators as formatting cleanup. Loose and strict
  comparisons, `isset()`, `empty()`, and null checks have different semantics.
  For example, `isset($payload->STATUS) == false` catches a missing or null
  status while accepting `0`.
- Use lowercase `true`, `false`, and `null` in new code. Existing uppercase `NULL`
  is a legacy variation, not a reason to rewrite surrounding code.

## 2. Layout and whitespace

- Indent with four spaces. Keep braces on the declaration/condition line for
  classes, methods, loops, `if`, `switch`, and `try` blocks.
- Write `if ($a == true) {` with one space after the control keyword and no
  padding inside parentheses. Keep function names next to the opening `(`.
- Put spaces around assignments, comparisons, `=>`, concatenation (`.`), and
  other binary operators. Put a space after commas.
- Prefer `} else {`, `} elseif (...) {`, and `} catch (...) {` in new blocks.
  Follow nearby formatting where `else` starts a separate line.
- Use braces for new control-flow blocks. Preserve existing one-line guards
  and unbraced checks when unrelated to the change.
- Separate logical steps and methods with blank lines. A blank line just inside
  a class or a longer method is common. Avoid repeated empty lines.
- Wrap long calls and arrays across lines, with one argument or entry per line
  when it improves readability. No repository-wide numeric line limit is defined.
- Avoid trailing whitespace and end new files with a newline.

## 3. Comments are part of the style

Use plain-English `//` comments above methods and meaningful steps such as
validation, query execution, rendering, and cache invalidation.
Describe the operation and any reason or constraint the next reader needs.

```php
// Set the output type for the response.
public function setOutputType($outputType) {
    $this->outputType = $outputType;
    return $this;
}
```

Keep comments accurate when editing code. Do not strip explanatory comments as
redundant simply because the code is readable. Avoid narrating every assignment
or leaving stale commented-out implementations. Use `/* ... */` for longer usage
examples, as in components and configuration. Use PHPDoc when a contract needs
it. Section comments can help organize long workflows, as in `Router::route()`.

## 4. Names and file structure

| Element | Convention and examples |
| --- | --- |
| Framework classes | `Core`, `DB`, `Router`, `Users`, `Passkeys`, `SiteSettings`, `Migrations` in `ohCRUD` |
| Routing attributes | `ohCRUD\Endpoint` on methods and `ohCRUD\Permission` on classes |
| Controllers | `cExample`, `cPages`, `cUsers`, `cFiles`, `cThemes`, `cCMS`, `cAdmin` in `app\controllers` |
| Models | `mPages`, `mContent`, `mFiles` in `app\models` |
| Components | Descriptive names such as `Clock` and `Hero` under `app\components` |
| Methods, properties, locals | camelCase as in `setOutputType`, `$statusCode`, `$cacheKey` |
| Class constants | Uppercase as in `OUTPUT_JSON`, `PUBLISHED`, `TYPE_FILE` |
| Configuration constants | Existing `__NAME__` form, usually `__OHCRUD_...__` |
| Tables and columns | Preserve names such as `Pages`, `Users`, `Files` and fields such as `ID`, `TITLE`, `STATUS` |
| API fields | Keep existing casing, including request keys like `URL`, `CSRF`, `NEW_PASSWORD` and response keys like `loggedIn` |

Use descriptive names and preserve established acronyms such as `CSRF`, `SQL`,
and `TOTP`. Do not rename existing symbols to enforce a general naming rule.
Match Composer's PSR-4 mappings exactly. `ohCRUD\` maps to `public/ohcrud/` and
`app\` maps to `public/app/`. For example, `app\components\CMS\Hero\Hero`
loads from [CMS/Hero/Hero.php](../public/app/components/CMS/Hero/Hero.php).

Start framework and application classes with `<?php`, the namespace, optional
`use` imports, the direct-access guard, and a short class-purpose comment.
Omit the closing `?>` in PHP-only files. This excerpt shows the GET handler in
[cExample](../public/app/controllers/cExample.php).

```php
<?php
namespace app\controllers;

// Prevent direct access to this class.
if (isset($GLOBALS['OHCRUD']) == false) { die(); }

// Demonstrate the public greeting endpoint.
class cExample extends \ohCRUD\DB {

    // Serve the public HTML greeting over GET.
    #[\ohCRUD\Endpoint(permission: __OHCRUD_PERMISSION_ALL__, methods: ['GET'])]
    public function publicEndPoint($request) {
        $this->setOutputType(\ohCRUD\Core::OUTPUT_HTML);
        $this->data = 'Hello from ohCRUD!';
        $this->output();
    }
}
```

Match the file's use of fully qualified class names and `use` imports. Keep
members and constructors organized like neighboring classes. Preserve existing
types, override signatures, and visibility. Avoid adding `strict_types`, type
declarations, constructor promotion, or `readonly` as style-only cleanup.

## 5. Strings, arrays, and calls

- Prefer single quotes for simple literal strings. Use double quotes for
  interpolation, escapes, or readable embedded SQL/HTML. Leave unrelated
  strings alone.
- Put spaces around concatenation, as in `'Location: ' . $url`.
- Prefer `[]` for new arrays. Preserve `array()` in existing signatures and nearby
  legacy code unless changing it is part of the task.
- Use readable multiline associative arrays for routes, bindings, and data.
  Follow local trailing-comma usage. Trailing commas are suitable in new multiline
  arrays. Do not align every `=>` with tabs or reflow whole arrays unnecessarily.
- Use `??` for missing or null values. It preserves `0`, `false`, and empty strings.
  Retain explicit casts where values need normalization.
- Keep fluent calls when they express the existing API, such as
  `$this->read(...)->first()`, and preserve `return $this` contracts.

## 6. Routes, requests, and responses

Register a controller prefix with a trailing slash in the `__OHCRUD_ENDPOINTS__`
map in [routes.php](../public/routes.php). The next path segment names the
method. For example, `GET /example/publicEndPoint/` selects the handler above.
Use `__OHCRUD_BASE_API_ROUTE__` for the built-in API prefix in routes and clients.

- Put one [`Endpoint`](../public/ohcrud/Endpoint.php) attribute on each public
  instance method you intend to expose. Leave helpers unannotated. Declare
  `methods` as a nonempty list of uppercase verbs. Omitting it allows every
  HTTP verb, as in `cExample::whoami()`.
- Choose `__OHCRUD_PERMISSION_ALL__` (`-1`) for public access, `PHP_INT_MAX` for any
  authenticated user, or a positive threshold such as `1` for administrators.
  A user's `PERMISSIONS` must be less than or equal to each positive threshold.
- Add a class-level [`Permission`](../public/ohcrud/Permission.php) to restrict
  a whole controller, as in `#[\ohCRUD\Permission(1)]` on `cAdmin`.
  The [router](../public/ohcrud/Router.php) checks the method and every applicable
  class, including parents. A class attribute alone exposes no methods.
  Legacy `$permissions` arrays have no effect on routing.

Read fields from the source the caller uses. Validate each field before use.

| Input | Where to read it |
| --- | --- |
| Query or ordinary form field | `$request->name` for `name` |
| API request with a JSON content type | `$request->payload->TITLE` for `{"TITLE":"Home"}` |
| Multipart upload in [cFiles](../public/app/controllers/cFiles.php) | `$request->CSRF` and `$_FILES[0]` |
| Other API body | Raw string in `$request->payload` |
| CLI path query | Top-level properties on `$request` |

The API router requires a JSON **object** for a JSON content type. Empty
bodies, malformed JSON, arrays, and scalars produce HTTP 400 before dispatch.
The default CMS handler receives the request without API body parsing.
Test access rules over HTTP. CLI dispatch still requires `Endpoint` but skips
HTTP verb and permission checks.

Select the output type first. Check CSRF in handlers that change state through
the browser, even in debug mode. For a JSON write, follow
[cUsers](../public/app/controllers/cUsers.php).

```php
$this->setOutputType(\ohCRUD\Core::OUTPUT_JSON);

// Reject the request before changing the account.
if ($this->checkCSRF($request->payload->CSRF ?? '') === false) {
    return $this->error('Missing or invalid CSRF token.')->output();
}
```

[`Core::error()`](../public/ohcrud/Core.php) sets `$this->success` to `false`,
appends to `$this->errors`, and sets the HTTP status (default 400). Both
`error()` and `output()` return `$this`. Return after sending an error so the
handler stops. On success, put the intended result in `$this->data` and call
`output()` once. Keep secrets out of controller properties that JSON can expose.

## 7. Models, queries, and migrations

Reuse the existing inheritance structure. For example,
[cPages](../public/app/controllers/cPages.php) extends
[mPages](../public/app/models/mPages.php), which extends
[`ohCRUD\DB`](../public/ohcrud/DB.php). [mContent](../public/app/models/mContent.php)
holds rendering data and needs no database connection.

Use uppercase SQL keywords, preserve identifier casing, and wrap long queries
over multiple lines. Bind values by name. Choose dynamic identifiers and
writable fields from an explicit list of allowed names.

```php
// Read the requested page using a bound identifier.
$page = $this->read(
    'Pages',
    'ID = :ID',
    [
        ':ID' => $id,
    ]
)->first();
```

`run()` and the CRUD methods return the instance. A successful `read()` stores
an array of row objects in `$this->data`. `first()` returns a row or `false`.
Check `$this->success` before treating `$page === false` as a missing record.
Another query can replace both the result and the success flag.

Add schema changes to [private/migrations](../private/migrations/) with the
next unused numeric prefix and a descriptive name. Use portable `.sql` or a
guarded `.php` file returning a callable that accepts `($db, $driver)`. Follow
[004-passkey-status.php](../private/migrations/004-passkey-status.php) for
`sqlite` and `mysql` branches. Preserve `CDATE`, `CUSER`, `MDATE`, and `MUSER`
on tables using `__OHCRUD_DB_STAMP__`. Leave applied files unchanged because
[Migrations](../public/ohcrud/Migrations.php) verifies filenames and checksums.

## 8. Accounts and site settings

- Keep password, session, and TOTP logic in [Users](../public/ohcrud/Users.php)
  and WebAuthn operations in [Passkeys](../public/ohcrud/Passkeys.php). Follow
  `cUsers::changePassword()` for self-service changes. Take the account identity
  from the authenticated session and preserve reauthentication checks.
- Keep `AuthState`, `Passkeys`, `PasskeySettings`, and `Migrations` outside the
  generic table editor. [cAdmin](../public/app/controllers/cAdmin.php) provides
  dedicated actions for managing passkeys and saving site settings.
- Document configuration defaults in [settings.sample.php](../public/settings.sample.php).
  Keep local `settings.php` and credentials out of Git. For switches editable
  under **Server → Settings**, use literal boolean values in `define()` and keep
  the [SiteSettings](../public/ohcrud/SiteSettings.php) allowlist and
  [settings form](../public/app/views/admin/settings.phtml) in sync.

## 9. CMS views, components, and themes

Use lowercase paths for file-backed pages under `public/app/views/cms/`.
[cCMS](../public/app/controllers/cCMS.php) checks for a matching `.phtml` view
before looking up a database page. Keep the `OHCRUD` guard and check access
to protected content in the view or its backing code. Keep business logic in
PHP classes.

Escape text and quoted attributes with `escapeHTML()`. For navigation links,
apply `safeURL()` first. Use `localRedirect()` for user-supplied return paths.

```php
<a href="<?php print($this->escapeHTML($this->safeURL($link))); ?>">
    <?php print($this->escapeHTML($title)); ?>
</a>
```

- Extend [Component](../public/app/components/Component.php) and implement
  `output($parameters = [])` to fill `$this->content->html` without sending an
  HTTP response. For a component such as `[[Clock/Clock]]`, pass view data
  through `$this->variables`, render the local `.phtml` file with `loadView()`,
  and register assets with `includeCSSFile()` or `includeJSFile()`.
- Use the same HTML Purifier configuration from `mPages::createPagePurifier()`
  for page saves and Markdown rendering. `cCMS::renderMarkdown()` can cache
  purified fragments. Render components, embedded pages, and session data on
  each request. Escape component values in the view because the CMS inserts
  component output after purification.
- Keep theme layouts in `public/themes/<theme>/<layout>.html`. Preserve
  `{{CMS:CONTENT}}`, `{{CMS:STYLESHEET}}`, and `{{CMS:JAVASCRIPT}}`. The last
  marker supplies request-specific globals, including `__CSRF__`, before
  registered scripts run.

## 10. Browser assets

Use comments, semicolons, camelCase names, same-line braces, and explicit
boolean checks in JavaScript. Preserve type-sensitive comparisons, existing
globals such as `debugLog()`, and Framework7 and Dom7 integration in the admin
theme. Use `textContent` for plain text from the API.

- For JSON writes through [`httpRequest()`](../public/global/js/global.js),
  set `Content-Type: application/json` and pass an object as `body`. Use `{}`
  when there are no other fields. The helper adds `CSRF` and serializes the body.
- For uploads, append `CSRF` to `FormData` and pass `true` as the fifth argument
  (`isRaw`). Direct `fetch()` calls such as those in
  [security.js](../public/global/js/security.js) supply the token explicitly.
- Handle HTTP and network errors as well as `result.success !== true`. Follow
  `startAdminRead()` in [admin.js](../public/themes/admin/assets/js/admin.js)
  when a new read supersedes an earlier one for the same view.

Use four spaces and one declaration per line in CSS. Match existing selectors
and put a space after each property colon. Edit owned source files. Leave
third-party libraries alone and keep generated bundles in `public/global/minified/`
out of source changes.
When deploying changed assets with preserved file metadata, update
`__OHCRUD_CMS_ASSET_VERSION__` to invalidate the bundles.

## Reference files

| Pattern | Examples to read together |
| --- | --- |
| CLI schema changes | [Migration runner](../private/migrate.php) and [migration tests](../private/tests/migrations.py) |
| File-backed page and layout | [test.phtml](../public/app/views/cms/test.phtml) and [focus/index.html](../public/themes/focus/index.html) |
| Component with a local view and script | [Clock.php](../public/app/components/Clock/Clock.php) and [ClockView.phtml](../public/app/components/Clock/views/ClockView.phtml) |
| Account security and passkeys | [security.phtml](../public/app/views/cms/security.phtml) and [passkeys.js](../public/global/js/passkeys.js) |
| Admin form behavior and styling | [settings.js](../public/themes/admin/assets/js/settings.js) and [settings.css](../public/themes/admin/assets/css/settings.css) |

Run `git diff --check` and lint each changed PHP or `.phtml` file with `php -l`.
See the [test runner guide](../private/tests/README.md) for focused checks,
the [regression suite](../private/tests/run.py), and the
[isolated HTTPS Hurl runner](../private/tests/full_hurl.py). Use disposable
fixtures for tests that change data.
