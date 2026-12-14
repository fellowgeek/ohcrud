# Admin tools

Use the admin panel to edit database rows, manage accounts and change site-wide settings. To write a page in Markdown, start with [the editor walkthrough](publish.md).

## Open the admin panel

Sign in with a level-1 account and open `/?action=tables&table=Pages`. Expand the side panel using the blue arrow on smaller screens. The admin tools share your application session. Accessing an action as a visitor can show the regular page because the CMS only activates admin mode for an administrator.

![Pages table in a sample installation with eight example records](../assets/tables.png)

## Admin capabilities

| URL/query | Purpose |
| --- | --- |
| `/?action=edit` | Edit the current database page |
| `/?action=tables` | Schema-driven table browser and CRUD forms |
| `/?action=users` | Edit users and manage their individual passkeys |
| `/?action=files` | Upload and browse media |
| `/?action=logs` | Browse and clear [application, access and error logs](admin-api.md#viewing-logs) |
| `/?action=server` | Server information view |
| `/?action=settings` | Site-wide settings under **Server → Settings** |
| `/?action=sql` | SQL interface. Execution disabled by default |
| `/security/` or `/login/` when signed in | Manage your own password, authenticator and passkeys, or sign out |

The table UI introspects columns and sample values to choose controls/icons. This is runtime CRUD scaffolding, not generated controllers or models. Generic operations exclude `AuthState`, `Passkeys`, `PasskeySettings` and `Migrations`. User writes use dedicated endpoints, and enrolled TOTP secrets are not exposed. Other application tables remain broadly accessible to administrators. Do not treat this interface as row-level authorization for ordinary users.

The table browser initially hides `CUSER`, `MUSER`, `MDATE`, `HASH`, `PASSWORD` and `TOTP_SECRET`. Use the column picker to override a default. Choices are saved per table in the browser. Primary keys stay visible and SQL results have separate preferences. Column visibility affects presentation only.

## Site settings

![Site settings with passkeys and debug mode disabled and application logging enabled](../assets/settings.png)

Open **Server → Settings** and select **Save changes** to update passkey sign-in, debug mode, logging, caching, lazy loading or CSS and JavaScript minification. The previous `/?action=authentication` link still works. Connection details, SQL access, security options and theme defaults are read-only. Database credentials and the application secret are omitted.

The editor updates literal boolean definitions in `public/settings.php` and preserves the rest of the file. PHP needs permission to write the file and replace it in its directory. Read-only deployments and symlinked settings files stay read-only. Keep the same persistent configuration on all application servers. On deployments with immutable application code, change the values during deployment instead.

Debug mode exposes detailed errors and enables automatic schema initialization. Keep it off in production. The editor blocks turning it off if the application secret would fail startup validation. Plan any secret rotation carefully because existing password hashes and encrypted data depend on it.

**Server → CLEAR CACHE** removes published ohCRUD cache entries from `__OHCRUD_CACHE_PATH__` and generated CSS and JavaScript bundles from `public/global/minified/`. It works even when caching is disabled. Use a dedicated cache directory for each installation. Files are regenerated on demand. Logs, uploads and browser caches are unaffected.

## Customize the admin and dashboard

The admin shell lives in `public/themes/admin/`, views in `public/app/views/admin/`, and owned interaction code in `public/themes/admin/assets/js/admin.js`. Edit owned files and preserve their endpoint/CSRF contracts. There is no dashboard-widget registry. For an application dashboard, create a protected file view plus components, or extend the controller's action allowlist, action/layout mapping, view, and navigation together. Adding an arbitrary `?action=` does not load a new view automatically.

See [Admin](admin-api.md) for payload contracts and [Users](authentication.md) for account and permission behavior.
