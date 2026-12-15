# Using the development tools

`docker-compose.dev.yml` adds two tools that help with development:

| Tool | Address | Purpose |
|---|---|---|
| [Mailpit](https://mailpit.axllent.org/) | http://127.0.0.1:8025 | Catches the emails OJS sends and displays them |
| [phpMyAdmin](https://www.phpmyadmin.net/) | http://127.0.0.1:8081 | Shows and edits the database |

Don't use them on a public server. Mailpit has no login, and its emails can contain links for resetting passwords.

Start the application with both files:

```sh
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
```

Docker Compose doesn't load `docker-compose.override.yml` automatically if you use `-f`. If you have this file, e.g. for [mounted plugins](plugins.md#mount-plugins), add `-f docker-compose.override.yml` at the end of the files.

To avoid typing the file names every time, set them once per terminal session. After that, the usual `docker compose` commands include the tools:

```sh
export COMPOSE_FILE=docker-compose.yml:docker-compose.dev.yml
```

To send the emails to Mailpit, change these settings in the `[email]` section of `config.inc.php` and [restart PHP-FPM](configuration.md):

```ini
default = smtp
smtp_server = mailpit
smtp_port = 1025
```

Log in to phpMyAdmin as `ojs` with the password from `secrets/db_password.txt`, or as `root` with the one from `secrets/db_root_password.txt`.

The versions and addresses of the tools are set in `.env`.
