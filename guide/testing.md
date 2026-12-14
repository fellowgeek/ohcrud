# Testing

Start with the files you changed. Then run the isolated regression suite and exercise the browser behavior your change affects.

## Validation

Run whitespace checks and lint every changed PHP/template file.

```sh
git diff --check
php -l public/app/controllers/cNotes.php
php -l public/app/models/mNotes.php
```

Those example paths exist after following the Notes guide. For Compose, public files map to `/app`.

```sh
docker compose exec -T php php -l /app/app/controllers/cNotes.php
```

Documentation-only changes need relative-link/anchor checks and example validation, not service startup or mutation of application data. For manifest changes, also run `composer --working-dir=public validate`.

### Isolated regression suite

Install the Composer dependencies, PHP with PDO SQLite and GD, Python 3, Node.js and Hurl. Run the suite from the repository root.

```sh
python3 private/tests/run.py
```

This runs PHP, JavaScript, HTTP, and SQLite migration checks. HTTP fixtures use temporary application copies, databases, sessions, logs, caches, and uploads. They do not load local settings or use the application database. They use loopback HTTP, so deployment HTTPS/proxy behavior needs separate coverage.

To isolate a failure, run an individual check.

```sh
php private/tests/router.php
php private/tests/component.php
python3 private/tests/http_tests.py private/hurl/security/security_requests.hurl
python3 private/tests/migrations.py
```

The existing test approach is custom PHP/Python/Node runners and Hurl, not PHPUnit. See [the test runner README](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/private/tests/README.md).

### Full HTTPS Hurl suite

Install Docker, OpenSSL and Hurl. Build the PHP image before starting the HTTPS fixtures.

```sh
docker compose build php
python3 private/tests/full_hurl.py
```

The runner provisions disposable SQLite fixtures and separate HTTPS containers, including the legacy success/failure suites. The fixture-only `admin/admin` account is not an application default. The runner skips certificate verification for its temporary certificate only.

MySQL migration coverage is optional and explicit.

```sh
python3 private/tests/migrations.py --mysql
```

It uses the running Compose MariaDB service, creates a unique test database, and removes that database afterward.

### Legacy manual Hurl execution

Prefer the disposable runner. Running `private/hurl/*.hurl` manually requires a configured HTTPS host, seeded test account/database, allowed origins, and upload fixture. These tests create, update, upload, and delete data. Use only a disposable environment.

```sh
cd private/hurl
hurl --test --variable host=ohcrud.test *.hurl
```

The legacy `test.sh` hardcodes the Compose hostname `ohcrud.test`. Security suites live separately under `private/hurl/security/`. CSRF validation remains active even in debug mode. Run security checks with production-style debug settings.
