# Troubleshooting

Start with the response status, the request method and the URL. For server errors, use the private logs. For session errors, inspect cookies in the active browser profile without sharing their contents.

## Common failures

| Symptom | Check |
| --- | --- |
| 503 “Application configuration is incomplete” | Replace placeholder/short secret in settings. Do not enable debug as a fix |
| Missing `vendor/autoload.php` or settings | Copy settings for a fresh checkout, then install dependencies in `public/` |
| “could not find driver” / database 500 | Check serving PHP's PDO driver, credentials, network host, schema, and private logs |
| SQLite cannot open/write | Use an absolute file path, existing writable parent, and correct runtime ownership |
| MariaDB fails immediately after Compose startup | Wait for readiness. `depends_on` is not a health check |
| Login fails despite correct password | Run migrations, inspect AuthState availability/throttling, verify account status and stable secret |
| Session disappears on local HTTP | Secure cookie needs HTTPS. Disable Secure only for loopback development |
| 404 at a mapped API prefix | Append an explicitly annotated method. There is no default index action |
| 405 | Match the `Endpoint` verb list |
| 403 on browser API calls | Inspect session permissions, Origin/Referer, Fetch Metadata, and IP policy |
| Missing/invalid CSRF | Use the same session's token. JSON writes use `payload.CSRF`, upload uses top-level form `CSRF` |
| CMS path ignores database edits | Check for a higher-priority `.phtml` file at the same path |
| Draft/deleted page is 404 | Publish it or open authenticated edit mode |
| Component/template missing | Check namespace case, component marker, `.phtml` path containment, and deployed files |
| Theme picker empty | Check theme files and public working directory used by `glob('themes/*/*.html')` |
| CSS/JS missing on local PHP server | Run from the repository root with `-t public private/dev-router.php` and use `127.0.0.1` |
| Stale minified assets | Change release asset version or clear generated bundles |
| Upload rejected | Check extension/MIME, 16 MiB/pixel limits, PHP/proxy limits, and writable directory |
| Migration history error | Restore original applied files. Add forward migrations instead of editing old ones |

When reporting failures, include the route, HTTP status, sanitized error, runtime version, database driver, and minimal reproduction. Keep passwords, tokens, private settings, and full database dumps out of issues and commits.
