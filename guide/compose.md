# HTTPS with Docker Compose

Use the Compose stack to test Nginx, PHP-FPM and MariaDB together at `https://ohcrud.test/`. For a quick SQLite setup, use the [native PHP installer](installation.md).

## HTTPS development with Compose

Start Docker Desktop or Docker Engine. Begin with a fresh framework clone or preserve an existing Compose configuration. The local SQLite setup script writes different paths and cookie settings, so skip that script for a new Compose checkout. Run the commands from the ohCRUD repository root.

1. For a fresh clone, run the following once. Keep existing settings and database credentials when upgrading. If you already have a `.env` file, add only the missing variables to it. Compose passes `MYSQL_PASSWORD` to PHP and MariaDB, and `MYSQL_ROOT_PASSWORD` only to MariaDB.

   ```sh
   (umask 077; set -C; {
       printf 'MYSQL_ROOT_PASSWORD=%s\n' "$(openssl rand -hex 32)"
       printf 'MYSQL_PASSWORD=%s\n' "$(openssl rand -hex 32)"
   } > .env)
   cp -n public/settings.sample.php public/settings.php
   openssl rand -hex 32
   ```

   Put the final command's output in `__OHCRUD_SECRET__` in the private settings file. Keep `/logs/`, `/ramdisk/` and Secure cookies enabled. For SQLite, [enable its mount](#optional-sqlite-mount) before starting Compose. The stack also starts MariaDB in SQLite mode.
2. Install and trust a local certificate tool such as `mkcert`, then generate the files expected by Nginx.

   ```sh
   mkcert -install
   mkcert -key-file private/key.pem -cert-file private/cert.pem ohcrud.test localhost 127.0.0.1 ::1
   ```

3. Add `127.0.0.1 ohcrud.test` to your hosts file. Ensure loopback ports 443 and 3306 are available, or adjust Compose bindings.
4. Prepare mounts and install dependencies.

   ```sh
   mkdir -p logs public/global/files
   docker compose run --rm composer_installation
   docker compose up -d --build mysql php web
   docker compose ps
   docker compose exec -T php php --ri gd
   docker compose logs mysql
   ```

   Verify GD in the PHP service. The standalone Composer image skips only the GD requirement because it does not serve the application. Wait until MariaDB is ready. `depends_on` does not establish database readiness. Ensure the container PHP user can write `logs/` and `public/global/files/`. Set ownership for your platform instead of granting world-write permissions.

5. For a new database, [create the first administrator](installation.md#create-the-first-administrator). The setup script applies pending migrations before creating the account. To apply migrations separately, for example when upgrading an existing database, use the one-off PHP container command below.

   ```sh
   docker compose run --rm -v "$PWD/private:/private:ro" \
       -e OHCRUD_PUBLIC_PATH=/app php php /private/migrate.php
   ```

6. Visit `https://ohcrud.test/`. The supplied Nginx configuration listens on HTTPS only. Same-origin browser calls work. Add the exact HTTPS origin to the route allowlist if needed for your deployment/proxy configuration.

Stop with `docker compose down`. Do not add `-v` unless you intend to delete the named database volume. Compose is a development topology with published database ports, development credentials, and Xdebug. Adapt it before production.

## Optional SQLite mount

The default Compose setup stores MariaDB data in the `mysqldata` volume and leaves `data.db` alone. After updating an older MariaDB setup, run `docker compose up -d mysql php web` to apply the change. If Docker previously created an empty directory at the repository root, `rmdir data.db` removes it only when empty.

For SQLite, set `DRIVER` to `SQLITE` and `SQLITE_DB` to `/data/data.db` in `public/settings.php`. Keep your existing database file at the repository root. For a new database only, run `touch data.db` and ensure the PHP worker can write the file.

For a persistent SQLite setup, add this line to the repository root's local `.env` file on macOS or Linux. This includes [docker-compose.sqlite.yml](https://github.com/fellowgeek/ohcrud/blob/2fe40243250729641ab14bf1793f63b2ce491a6d/docker-compose.sqlite.yml) for all Compose commands, including migrations and administrator setup.

```dotenv
COMPOSE_FILE=docker-compose.yml:docker-compose.sqlite.yml
```

The override requires an existing file. Without the override, files written under `/data` stay inside the PHP container and are lost when it is replaced.
