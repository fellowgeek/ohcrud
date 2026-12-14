# Browser requests

Use the CMS session for same-origin requests from a theme or component. The theme’s `{{CMS:JAVASCRIPT}}` placeholder emits per-request constants, including `__CSRF__` and `__OHCRUD_BASE_API_ROUTE__`. The global client helper loads through the asset pipeline.

## Read JSON with fetch

This example calls the [greeting endpoint](quickstart.md) from an application page. Build the query string with `URLSearchParams`. Check the response type because a proxy error or authentication challenge can return HTML or an empty body.

```javascript
async function readGreeting(name) {
    const query = new URLSearchParams({name});
    const response = await fetch('/greeting/hello/?' + query);
    const type = response.headers.get('content-type') ?? '';
    if (type.includes('application/json') == false) {
        throw new Error('Unexpected response. HTTP ' + response.status);
    }

    const result = await response.json();
    if (response.ok === false || result.success !== true) {
        throw new Error(result.errors?.join(' ') || 'Unable to read greeting.');
    }
    return result.data.message;
}
```

Use `textContent` when placing the returned string in the DOM. Display a retry message on network failures. Never assign an untrusted API value directly to `innerHTML`.

## Post a JSON object

Run this example on a CMS page while signed in as a level-1 administrator. It reads a page of rows without changing any records. The admin API uses POST even for this read.

```javascript
const response = await fetch(__OHCRUD_BASE_API_ROUTE__ + '/admin/getTableData/', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        CSRF: __CSRF__,
        TABLE: 'Pages',
        PAGE: 1,
        LIMIT: 10,
        ORDER_BY: 'ID',
        ORDER: 'DESC'
    })
});
if (response.ok === false) {
    throw new Error('Unable to read pages. HTTP ' + response.status);
}
const result = await response.json();
console.log(result.data, result.pagination);
```

Keep the field names uppercase. A JSON array fails before the handler. For repeatable writes, disable duplicate submissions while a request is pending and confirm the resulting state before retrying after a timeout.

## Use the bundled helper

[global.js](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/global/js/global.js) exposes `httpRequest(url, options, successCallback, errorCallback, isRaw = false)`. With a body in normal mode, it adds `CSRF` and stringifies the object. Pass a fresh options object on every call because the helper mutates it.

```javascript
await httpRequest(
    __OHCRUD_BASE_API_ROUTE__ + '/admin/getTableList/',
    {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: {}
    },
    async function (response) {
        const result = await response.json();
        console.log(result.data);
    },
    async function (response) {
        const result = await response.json();
        console.error(response.status, result.errors);
    }
);
```

The success callback receives the Fetch response. The error callback receives an object with `ok: false`, a status (0 for network errors) and a `json()` fallback. Aborted requests can return without either callback. The helper does not return the parsed body to its caller.

## Upload and session boundaries

Use the [multipart upload recipe](media.md) for files. With `httpRequest`, set the final argument to `true` for raw bodies, add `CSRF` to your own `FormData` and let the browser set the multipart boundary.

When a session expires, reauthenticate and reload the CMS page to obtain fresh session state. Do not store a rendered token in a shared HTML cache. A cross-origin browser client must also satisfy the [route policy](routing.md#http-access-checks). Keep API tokens out of browser bundles and follow the [API authentication guide](authentication.md#api-authentication) for non-browser clients.
