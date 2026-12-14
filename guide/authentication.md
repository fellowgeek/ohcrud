# Authentication and passkeys

See [Users.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/ohcrud/Users.php), [cUsers.php](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/app/controllers/cUsers.php). Run [migrations](migrations.md) before using authentication, and [provision an administrator](installation.md#create-the-first-administrator). No default credentials are installed.

## Permission model

`Users.PERMISSIONS` is a numeric threshold, not a collection of named roles. Lower numbers have broader access. A protected endpoint with permission 5 admits authenticated users at levels 1 through 5. `-1` is the special public endpoint/page value. Both endpoint and class restrictions must pass. `GROUP` is metadata and does not automatically authorize routes.

The CMS admin interface specifically requires integer permission 1. Ordinary application roles, ownership, and tenant boundaries must be implemented explicitly. A route-level threshold does not filter database rows.

## Browser login

1. Load `/login/` to establish a session and obtain its CSRF token through the rendered JavaScript.
2. POST a JSON object to `/ohcrud/users/login/` with `USERNAME`, `PASSWORD`, and `CSRF`. Optional `REDIRECT` must be a local path.
3. If `data.TOTP` is active and `data.TOTPVerified` is false, complete the pending challenge with `/ohcrud/users/verify/`, sending `TOTP` as a six-digit string and the same session's `CSRF`.
4. After full authentication, `$_SESSION['User']` represents the signed-in user. Logout is POST `/ohcrud/users/logout/` with `CSRF`.

```javascript
const response = await fetch('/ohcrud/users/login/', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        CSRF: __CSRF__, USERNAME: username, PASSWORD: password, REDIRECT: '/'
    })
});
const result = await response.json();
```

A valid password for an MFA account establishes `tempUser`, not a fully authorized `User` session. Do not interpret password-stage `loggedIn` alone as completed MFA. Follow `TOTP`/`TOTPVerified` and complete verification. A fresh login attempt supersedes an older challenge. Redirect helpers reject external/protocol-relative destinations.

## Sessions and throttling

Cookies are HttpOnly and SameSite=Lax. Secure is configurable and should be enabled on HTTPS. Session IDs rotate at authentication transitions. Authentication has both absolute and idle limits equal to `__OHCRUD_SESSION_LIFETIME__`. The router revalidates the account before API/CMS handling.

Changes to password, username, token, TOTP secret/state, status, or permission invalidate the session fingerprint and pending challenges. Session user data excludes password, token, hash, and TOTP secret.

`AuthState` stores shared counters and TOTP replay state. Missing state storage fails authentication closed. Password attempts are limited to 10 per account per 15 minutes. TOTP attempts to 5. Source-IP failures to 100. Factor-management password checks have their own five-attempt limit. Successful authentication clears relevant account counters. Successful credentials release their own IP reservation rather than unrelated failures. Challenges and pending authenticator replacements expire after five minutes. Accepted TOTP steps cannot be reused across sessions.

## API authentication

Protected routes can use HTTP Basic or a `Token` header. Tokens have an 80-character lowercase hexadecimal form combining the user's HASH and decrypted token. Admin token operations can retrieve/rotate them. Do not construct tokens from usernames or expose stored encrypted values as credentials.

```sh
curl -H "Token: $OHCRUD_API_TOKEN" https://ohcrud.test/example/protectedEndPoint/
```

Use HTTPS. Token authentication deliberately bypasses TOTP and therefore has the authority of the account. Rotate tokens when compromised. A public endpoint does not automatically authenticate supplied headers. The router only invokes header authentication when its permission checks require it.

Basic authentication cannot complete an MFA challenge by itself. Built-in write endpoints still require CSRF even with token/Basic authentication. Authentication is not a CSRF exemption. For automation, retain the authenticated session cookie and obtain a token for that same session through the CMS before calling those handlers, or design a dedicated, explicitly secured machine API.

## Account security

Signed-in users see **Account security** at both `/login/` and `/security/`. The **Account** link opens these controls. Choose **Sign out** to end the session.

Open **Password** and enter the current password, a fresh authenticator code if enabled, and the new password twice. New passwords use the admin editor's requirements of at least eight characters with an uppercase letter, a lowercase letter and a number. The maximum is 72 bytes. A successful change rotates the current session and invalidates other sessions.

Open **Authenticator app** to set up, replace or turn off two-step verification. Use a new six-digit code for each operation. All account changes use POST and take the account ID from the session.

| Endpoint | JSON fields in addition to `CSRF` |
| --- | --- |
| `/ohcrud/users/changePassword/` | `PASSWORD`, `NEW_PASSWORD` and a fresh `TOTP` code if enabled |
| `/ohcrud/users/beginTOTP/` | `PASSWORD`. Existing `TOTP` code when already enabled |
| `/ohcrud/users/cancelTOTP/` | `ENROLLMENT_ID` returned by `beginTOTP` |
| `/ohcrud/users/confirmTOTP/` | `TOTP` code from the pending new authenticator |
| `/ohcrud/users/disableTOTP/` | `PASSWORD` and current `TOTP` code |

Enrollment returns a provisioning URI in `data.QR_CODE` and a setup identifier in `data.ENROLLMENT_ID`. Canceling discards the matching pending setup. The existing authenticator stays active until the replacement is confirmed. Existing secrets are never redisplayed through admin endpoints, and generic user-table writes cannot change factor state. There is no built-in recovery-code flow or unrestricted admin factor reset. Lost-factor recovery needs a separately controlled operational process.

## Passkey sign-in

Apply the database migrations and set `__OHCRUD_PASSKEY_ORIGIN__` in `public/settings.php` to the site's canonical HTTPS origin, such as `https://ohcrud.test`. Use the exact host and include the port if it differs from 443. The hostname is the WebAuthn relying-party ID. Moving to a different hostname requires new enrollment.

In the admin sidebar, open **Server → Settings** (`/?action=settings`). Enable **Allow passkey sign-in** and save using your current administrator session. Users can add named passkeys from `/security/` after confirming their existing credentials. **Sign in with a passkey** on `/login/` uses the device's verification prompt to sign in without entering a password or TOTP. The existing sign-in provides a fallback if a passkey is lost or the browser cannot use it.

The login button appears in supported browsers whenever the site allows passkeys. Browser autofill can suggest saved passkeys in the username field. The login page never checks whether a typed username has enrolled.

While the browser waits for a passkey, you can choose **Cancel passkey sign-in**, press Escape or submit the password form. An unanswered manual request times out after one minute.

In **Users → Edit User → Passkeys**, administrators can disable, re-enable or permanently delete individual credentials. A confirmed action takes effect immediately, independently of other user edits. Disabling or deleting a key ends sessions established with it on their next request. Re-enabling permits a new sign-in. Deletion removes the registration from this site only. Only the account owner can enroll a new key.

The switch saves `__OHCRUD_PASSKEY_ENABLED__` in `public/settings.php`. Existing installations without this constant retain their database value until the first passkey change. The `PasskeySettings` row mirrors the switch and tracks the policy version for sessions and in-flight challenges. Turning off the site-wide switch ends passkey sessions and preserves enrolled credentials and their individual settings. HTTP Basic and API token clients continue to use their existing authentication methods.

### Passkey API

Use POST with the session's `CSRF` field at each step. The [browser client](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/public/global/js/passkeys.js) converts WebAuthn options and credentials for JSON transport.

| Path under `/ohcrud/users/` | Additional JSON fields |
| --- | --- |
| `passkeyLoginOptions/` | None |
| `loginPasskey/` | `CREDENTIAL` and optional local `REDIRECT` |
| `passkeyRegistrationOptions/` | `LABEL`, `PASSWORD` and `TOTP` if enabled |
| `registerPasskey/` | `CREDENTIAL` |
| `revokePasskey/` | `ID`, `PASSWORD` and `TOTP` if enabled |

Registration and revocation require the owner's authenticated session. Sign-in and registration challenges must be completed in the session that requested them.

## PHP API

| Method | Contract |
| --- | --- |
| `new Users($initializeSchema = false)` | Initializes schema in debug mode or with explicit CLI provisioning |
| `create($table, $data = [])` | Fluent. Hashes PASSWORD and generates an encrypted token when USERNAME is supplied |
| `update($table, $data, $where, $bind = [])` | Fluent. Hashes a supplied PASSWORD |
| `login($username, $password, $token = null)` | User/challenge object or `false`. May establish pending MFA rather than a full session |
| `verify($id, $TOTP_CODE)` | Completes a matching pending challenge. User object or `false` |
| `validateSession()` | Boolean. Removes stale/invalid authentication state |
| `changePassword($password, $newPassword, $code = null)` | Boolean. Checks the current account's credentials and refreshes its session on success. |
| `beginTOTP($password, $code = null)` | Provisioning-URI object or `false` |
| `cancelTOTP($enrollmentId)` | Discard the matching pending setup for the current session |
| `confirmTOTP($code)`, `disableTOTP($password, $code)` | Result or `false`. Use the account flow |
| `enableTOKEN($id)` | Boolean. Rotates the token for an existing user, false on failure |
| `enableTOTP($id, $activateTOTP = true)` | Legacy method always returns `false` |

Use `Users` rather than generic DB writes when application code changes plaintext passwords. Its hashing helpers are not a complete input-validation layer. Validate fields and authorization first. Password hashing uses bcrypt with the application secret appended, and token/factor encryption also depends on that secret. Secret rotation is an account/data migration, not a routine configuration refresh. Back it up securely with your recovery process.

Continue with [deployment and testing](deployment.md).
