# Development infrastructure

[Project home](../README.md) · [Documentation](../docs/DOCUMENTATION.md)

For a new local SQLite project, follow the [README](../README.md#run-a-new-project-locally). `setup-local.php` creates local settings and `dev-router.php` serves the loopback site. Both are for development only.

Use [Getting started](../docs/getting-started.md#https-development-with-compose) for the complete HTTPS Compose setup, certificate generation, mounts, database configuration, and administrator provisioning. The development hostname is `ohcrud.test`.

- [Migrations](../docs/Migrations.md): schema provisioning and upgrade commands.
- [Deployment and testing](../docs/deployment-and-testing.md): production boundaries and test commands.
- [Test runner README](tests/README.md): disposable HTTP/HTTPS fixtures and focused checks.

Prefer `python3 private/tests/full_hurl.py` from the repository root for the full HTTPS suite. The legacy `hurl/test.sh` uses `ohcrud.test` and requires a separately configured disposable database; it is not the Compose setup command.
