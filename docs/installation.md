# Installation

You need Docker with Docker Compose. All commands are run in the folder with `docker-compose.yml`. These steps assume a local development environment, using `localhost` (`127.0.0.1`). Adjust them if your environment is different.

1\. Create the [passwords for the database](database.md#set-the-passwords).

2\. Build the images:

```sh
docker compose build
```

Images are built based on the version numbers configured in the `.env` file. If you need a different version of, say, OJS and PHP, you can change them there before building.

3\. Create the configuration file for OJS. The second command allows the OJS installer to change it later:

```sh
docker run --rm "$(docker compose config --images | grep php-fpm)" create-config > config.inc.php
```

```sh
chmod 666 config.inc.php
```

4\. Start the application:

```sh
docker compose up -d
```

5\. Open http://127.0.0.1:8080 and fill in the OJS initial installation form. You need the following values for the upload directory and the database settings:

| Setting | Value |
|---|---|
| Directory for uploads | `/var/www/files` |
| Database driver | MariaDB |
| Host | `mariadb` |
| Username | `ojs` |
| Password | the content of `secrets/db_password.txt` |
| Database name | `ojs` |

6\. After the installation, protect the configuration file from changes:

```sh
chmod 644 config.inc.php
```

The file contains the database password and other users of the same host machine can read it. If that is a problem, protect the *folder* it is in, e.g. with `chmod 700`.

The container has no mail server, so enter your SMTP server in the `[email]` section of `config.inc.php`.
