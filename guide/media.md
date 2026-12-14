# Files and images

The file manager stores public assets and returns paths you can use in a page or component. Use the image endpoint when you need a smaller version.

## Media handling

See [cFiles.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/controllers/cFiles.php), [mFiles.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/models/mFiles.php).

Upload through the editor/file manager or submit multipart form data to `/ohcrud/files/upload/`. It requires administrator permission, a top-level `CSRF` field, and the file field named `0`.

```javascript
const form = new FormData();
form.append('CSRF', __CSRF__);
form.append('0', document.querySelector('input[type=file]').files[0]);
const response = await fetch('/ohcrud/files/upload/', {method: 'POST', body: form});
const result = await response.json();
```

Let the browser set the multipart boundary. Successful `data` includes `ID`, `NAME`, `PATH`, `SIZE`, `TYPE`, dimensions, and status metadata. Files receive random basenames beneath `public/global/files/`. The database stores their public path.

## Upload limits

| Limit | Behavior |
| --- | --- |
| File size | At most 16 MiB at the application layer. PHP/proxy limits may be lower |
| Raster images | JPEG, PNG, GIF, WebP. Valid dimensions and at most 20 million source pixels |
| Other allowed extensions | CSV, TXT, PDF, XML, XLSX, JSON, ZIP, MP3, with MIME checks |
| SVG | New SVG uploads are rejected |
| Derivative dimensions | Width 1–3840, height 1–2160, quality 1–100. Computed dimensions are also bounded |

## Resize a raster image

Use the basename from the returned `PATH` for the image request.

```text
/ohcrud/files/image/?filename=<uploaded-basename>.jpg&w=640&q=80
```

Omit one dimension to preserve aspect ratio. Supplying both sets the output dimensions directly. Quality affects JPEG/WebP encoding. Derivatives are streamed instead of written to an unbounded disk cache. `rand` disables normal response caching. The supplied Nginx rules redirect query-bearing raster asset URLs to this endpoint.

Uploads are publicly served assets. A database `STATUS` or a restricted page containing a link does not protect the underlying file. Build a separately authorized download path and private storage for confidential documents. Preserve Nginx's no-execution and attachment rules when deploying.
