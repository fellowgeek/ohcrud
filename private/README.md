# Development infrastructure

[Project home](https://fellowgeek.github.io/ohcrud/) · [Documentation](https://fellowgeek.github.io/ohcrud/docs/)

For a new local SQLite project, follow the [installation guide](https://fellowgeek.github.io/ohcrud/docs/installation.html). `setup-local.php` creates local settings and `dev-router.php` serves the loopback site. Both are for development only.

Use the [Docker Compose guide](https://fellowgeek.github.io/ohcrud/docs/compose.html) for local HTTPS, certificate generation, mounts, database configuration, and administrator provisioning. The development hostname is `ohcrud.test`.

- [Run migrations](https://fellowgeek.github.io/ohcrud/docs/migrations.html) to provision the schema and apply database changes.
- [Deploy to a server](https://fellowgeek.github.io/ohcrud/docs/deployment.html) and verify the release.
- [Run the tests](https://fellowgeek.github.io/ohcrud/docs/testing.html) with the disposable HTTP and HTTPS fixtures described in the [test runner README](tests/README.md).

Run `python3 private/tests/full_hurl.py` from the repository root for the full HTTPS suite. The legacy `hurl/test.sh` uses `ohcrud.test` and requires a separately configured disposable database.
