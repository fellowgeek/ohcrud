# API reference

The default route map exposes 41 controller methods. Use this directory to check the exact path, verb and permission for each one. Follow the linked guides for payloads and response fields.

## Calling conventions

- **Public** permits a request without an authenticated account. A POST can still require the current session’s CSRF token.
- **Signed in** uses `PHP_INT_MAX` as the endpoint threshold. Account changes use the current user and may require fresh credentials.
- **Admin** means permission level 1. All `cAdmin` actions require POST with a JSON object and `CSRF`, including table and log reads.
- The default built-in prefix is `/ohcrud`. Custom controller prefixes and `/example/` are separate entries in `public/routes.php`. Match spelling and case.
- For browser writes, use the session that supplied `__CSRF__`. File uploads use multipart field `0` and a top-level `CSRF` field. Theme discovery and the public image reader have no handler token check.

An API URL maps to a controller and an explicitly annotated method. For path resolution and errors, read [Routing and requests](routing.md). For JSON, inspect status first, then `success`, `errors` and `data`. [Core](core.md) also emits framework fields. The sample HTML endpoint and successful image responses use other content types.

## PHP reference

| Area | Class or contract |
| --- | --- |
| [Responses and utilities](core.md) | `Core` output, errors, logging, sessions, cache, URLs |
| [Database operations](database.md) | `DB` queries, result objects and audit columns |
| [Controller access](routing.md#endpoint-and-class-policy) | `Endpoint` and `Permission` attributes |
| [Identity](authentication.md#php-api) | `Users` and the passkey flow |
| [Views and assets](components.md) | `Component` and `mContent` |
| [Provisioning](migrations.md) | `Migrations` and CLI commands |

## Sample requests

See the [guide](routing.md) and [cExample.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/controllers/cExample.php).

| Verb | Path | Access |
| --- | --- | --- |
| Any | `/example/whoami/` | Public |
| GET | `/example/protectedEndPoint/` | Admin |
| GET | `/example/publicEndPoint/` | Public |

## Pages

See the [guide](pages.md) and [cPages.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/controllers/cPages.php).

| Verb | Path | Access |
| --- | --- | --- |
| POST | `/ohcrud/pages/save/` | Admin |
| POST | `/ohcrud/pages/restoreDeletePage/` | Admin |

## Theme discovery

See the [guide](themes.md) and [cThemes.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/controllers/cThemes.php).

| Verb | Path | Access |
| --- | --- | --- |
| GET, POST | `/ohcrud/themes/getThemes/` | Admin |

## Media

See the [guide](media.md) and [cFiles.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/controllers/cFiles.php).

| Verb | Path | Access |
| --- | --- | --- |
| POST | `/ohcrud/files/upload/` | Admin |
| GET | `/ohcrud/files/image/` | Public |

## Accounts

See the [guide](authentication.md) and [cUsers.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/controllers/cUsers.php).

| Verb | Path | Access |
| --- | --- | --- |
| POST | `/ohcrud/users/login/` | Public |
| POST | `/ohcrud/users/verify/` | Public |
| POST | `/ohcrud/users/changePassword/` | Signed in |
| POST | `/ohcrud/users/beginTOTP/` | Signed in |
| POST | `/ohcrud/users/cancelTOTP/` | Signed in |
| POST | `/ohcrud/users/confirmTOTP/` | Signed in |
| POST | `/ohcrud/users/disableTOTP/` | Signed in |
| POST | `/ohcrud/users/passkeyRegistrationOptions/` | Signed in |
| POST | `/ohcrud/users/registerPasskey/` | Signed in |
| POST | `/ohcrud/users/revokePasskey/` | Signed in |
| POST | `/ohcrud/users/passkeyLoginOptions/` | Public |
| POST | `/ohcrud/users/loginPasskey/` | Public |
| POST | `/ohcrud/users/logout/` | Public |

## Administration

See the [guide](admin-api.md) and [cAdmin.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/controllers/cAdmin.php).

| Verb | Path | Access |
| --- | --- | --- |
| POST | `/ohcrud/admin/clearCache/` | Admin |
| POST | `/ohcrud/admin/saveSettings/` | Admin |
| POST | `/ohcrud/admin/setPasskeyPolicy/` | Admin |
| POST | `/ohcrud/admin/getUserPasskeys/` | Admin |
| POST | `/ohcrud/admin/manageUserPasskey/` | Admin |
| POST | `/ohcrud/admin/getTableList/` | Admin |
| POST | `/ohcrud/admin/getTableDetails/` | Admin |
| POST | `/ohcrud/admin/getTableData/` | Admin |
| POST | `/ohcrud/admin/createTableRow/` | Admin |
| POST | `/ohcrud/admin/readTableRow/` | Admin |
| POST | `/ohcrud/admin/updateTableRow/` | Admin |
| POST | `/ohcrud/admin/createUserRow/` | Admin |
| POST | `/ohcrud/admin/updateUserRow/` | Admin |
| POST | `/ohcrud/admin/deleteTableRow/` | Admin |
| POST | `/ohcrud/admin/getUserSecrets/` | Admin |
| POST | `/ohcrud/admin/refreshUserSecrets/` | Admin |
| POST | `/ohcrud/admin/getLogList/` | Admin |
| POST | `/ohcrud/admin/getLogData/` | Admin |
| POST | `/ohcrud/admin/clearLog/` | Admin |
| POST | `/ohcrud/admin/runSQLQuery/` | Admin |

## Browser example

From a CMS page as an administrator, request just the list of themes and layouts. This GET can return a mapping such as `focus` to layout names, with the configured admin theme excluded.

```javascript
const response = await fetch('/ohcrud/themes/getThemes/');
if (response.ok === false) {
    throw new Error('Theme lookup failed with HTTP ' + response.status);
}
const result = await response.json();
if (result.success === false) {
    throw new Error(result.errors.join(' '));
}
console.log(result.data);
```

The [browser client guide](clients.md) covers JSON writes and error handling. Compare the [admin endpoint fields](admin-api.md) before automating a task. A successful HTTP response alone does not establish that an expected record changed.
