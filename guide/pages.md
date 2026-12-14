# CMS pages

Choose a database page for content your team will edit in the browser, or a PHP view for a page that runs application code. If you are new to the editor, try [publishing a schedule](publish.md) first.

## Content resolution

The CMS is the default handler for paths outside the API map. It lowercases the normalized path and looks for a matching PHP file under `public/app/views/cms/` before querying `Pages.URL`. For example, `/about/` resolves to `app/views/cms/about.phtml` if present. Otherwise it selects the database row whose URL is `/about/`.

File-backed views execute trusted application PHP and are not editable through the page-save API. They do not inherit a database page's permissions. Add their own authorization when needed, as the built-in [security view](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/views/cms/security.phtml) does. The root `/` comes from the database rather than an empty file path. Unknown pages render the 404 view. Restricted database pages render the 403 view.

## Page schema

See [mPages.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/models/mPages.php).

| Field | Meaning |
| --- | --- |
| `ID` | Generated primary key |
| `URL` | Unique page path. Use lowercase and surrounding slashes, e.g. `/about/` |
| `TITLE` | Page title |
| `TEXT` | Markdown/source content |
| `GROUP` | Application grouping metadata. Not a router role |
| `PERMISSIONS` | `-1` public, otherwise maximum admitted numeric user level |
| `THEME`, `LAYOUT` | Theme directory and layout basename |
| `STATUS` | `0` deleted, `1` published, `2` draft |
| `CDATE`, `MDATE`, `CUSER`, `MUSER` | Audit stamps when enabled/provisioned |

`mContent` is a rendering object, not a separate content table. Its `text`, `html`, `title`, `theme`, `layout`, `status`, `statusCode`, `type`, and asset fields carry content through the renderer. There is no configurable content-type builder, revision history, approval queue, or scheduled publishing engine. Use custom tables/models for structured domain content.

## Publish a page

1. Sign in at `/login/` with the administrator you provisioned.
2. Visit `/about/?action=edit`, including for a new path.
3. Enter a title and Markdown, choose a theme/layout, and select draft or published status.
4. Save, then visit `/about/` outside edit mode to check the published result.

A new, unsaved URL can retain HTTP 404 while showing the editor. Draft/deleted pages return 404 outside edit mode, including for administrators. Permission checks occur before status handling. The admin UI requires the authenticated user's permission value to be exactly integer `1`.

The editor uses `POST /ohcrud/pages/save/`. From a signed-in CMS page, a custom client can send the same fields as JSON.

```javascript
const response = await fetch('/ohcrud/pages/save/', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        CSRF: __CSRF__, URL: '/about/', TITLE: 'About',
        TEXT: '# About\n\nOur application is built with ohCRUD.',
        THEME: 'focus', LAYOUT: 'index', STATUS: 1
    })
});
const result = await response.json();
```

The handler requires nonempty URL, TITLE, and TEXT plus STATUS, purifies title/text, defaults omitted theme/layout, and saves by URL. Theme/layout names must contain only letters, digits, underscores, or hyphens. Invalid status values become draft. The endpoint does not accept permission/group changes as part of its saved field list. Use controlled administration for those fields.

`restoreDeletePage` toggles published to deleted, and every other current status to published. This is a soft status change, not revision restoration. Physical deletion through generic database operations is a separate operation.

## Markdown, embeds, and dynamic content

Database text is transformed with Markdown Extra and then HTMLPurifier. Strike-through syntax is supported. Permitted iframe sources are limited to the configured YouTube/Vimeo patterns in `cCMS`.

Embed another page with its path minus the surrounding slashes.

```text
{{shared/contact}}
```

Render a component with pipe-separated parameters.

```text
[[CMS/ContactCard/ContactCard|title=Support|contact=help@example.com|link=mailto:help@example.com]]
[[SEO|description=Our support page|robots=index,follow]]
```

Embedded pages retain permission/status checks. Recursive expansion is bounded by the renderer's counter (default maximum 7). Avoid cyclic page/component references. Components execute on every request and must enforce their own data authorization. CMS editor access allows invoking installed components, so only install components appropriate for that trust level.

Only purified Markdown fragments may be shared in the CMS cache. Full rendered pages, embedded authorization decisions, component output, and session-specific JavaScript are rendered each request. See [Core caching](core.md#cache) before adding application caches.
