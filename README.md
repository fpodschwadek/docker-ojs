# Open Journal Systems Docker application for impatient people

This is Open Journal Systems (OJS) in a Docker Application. 

Please note that this is not the official OJS Docker application you can find at https://hub.docker.com/r/pkpofficial/ojs. 

## Why does this exist?

If there is an official PKP Docker image for OJS, why do we need this? The short answer is, you may not.

The reason this exists is that I am an opinionated grumpy old developer who easily gets impatient when community-driven developments take longer than a certain amount of time. 

This application provides a fast, robust OJS instance with components best suitable (in my view) for a modern Docker application: lightweight containers based on [Alpine Linux](https://www.alpinelinux.org/), a [lighttpd web server](https://www.lighttpd.net/), [PHP-FPM](https://www.php.net/manual/en/install.fpm.php), and a [MariaDB database](https://mariadb.com/).

### Can you use this for development?

Yes. For development, you can [mount plugins](#mount-plugins) into the PHP-FPM container.

There are also two optional tools: [Mailpit](https://mailpit.axllent.org/) catches the emails OJS sends, and [phpMyAdmin](https://www.phpmyadmin.net/) lets you view and edit the database. To start them together with OJS, add `docker-compose.dev.yml` to the command:

```sh
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
```

You then find Mailpit at http://127.0.0.1:8025 and phpMyAdmin at http://127.0.0.1:8081. OJS needs a few settings before its emails go to Mailpit. See [Using the development tools](#using-the-development-tools) for these and for the phpMyAdmin login.

### Can you use this for production?

Absolutely. 

Note that you will have to set up a proxy server in front of the Docker application and that the proxy server will have to handle most of the tasks relevant for safety and security (rate limiting, bot filtering etc). 

I will not provide details here on how this is best done. Check the internet for this or ask a trustworthy AI of your choice.

## How to use this?

### Getting started

You need Docker with Docker Compose. All commands are run in the folder with `docker-compose.yml`.

1. Create the [passwords for the database](#set-the-passwords).

2. Build the images:

```sh
docker compose build
```

3. Create the configuration file for OJS. The second command allows the OJS installer to change it:

```sh
docker run --rm "$(docker compose config --images | grep php-fpm)" create-config > config.inc.php
```

```sh
chmod 666 config.inc.php
```

4. Start everything:

```sh
docker compose up -d
```

5. Open http://127.0.0.1:8080 and fill in the form. You need these values for the upload directory and the database settings:

   | Setting | Value |
   |---|---|
   | Directory for uploads | `/var/www/files` |
   | Database driver | MariaDB |
   | Host | `mariadb` |
   | Username | `ojs` |
   | Password | the content of `secrets/db_password.txt` |
   | Database name | `ojs` |

6. After the installation, protect the configuration file from changes:

```sh
chmod 644 config.inc.php
```

The file contains the database password and other users of the same host machine can read it. If that is a problem, protect the *folder* it is in, e.g. with `chmod 700`.

The container has no mail server, so enter your SMTP server in the `[email]` section of `config.inc.php`.

### Changing the configuration

Restart PHP-FPM after every change of `config.inc.php`, otherwise OJS may keep using the old version:

```sh
docker compose restart php-fpm
```

Versions, the port and the proxy are set in `.env`. After changing them, run `docker compose up -d --build`.

### Using your own domain and HTTPS

The web server only accepts connections from the same host machine (your development computer or production server) and doesn't offer HTTPS itself. Handling HTTPS (and other essential features such as rate limiting) is a job for a proxy such as [Caddy](https://caddyserver.com/), [Traefik](https://traefik.io/traefik) or [nginx](https://nginx.org/), which forwards the requests to `127.0.0.1:8080`.

1. The proxy must pass on the original `Host` header, and send the headers `X-Forwarded-For` and `X-Forwarded-Proto`. Caddy and Traefik do this by default.

2. Enter the IP address of the proxy as `TRUSTED_PROXIES` in `.env`, and run `docker compose up -d`. To find the right address, open a page through the proxy and run `docker compose logs lighttpd`. It is the first address in the line.

Use the exact address instead of a range. If the address of a visitor is in the same range, OJS doesn't recognise HTTPS. If your proxy runs in a container, give it a fixed address.

3. Change the address in `config.inc.php` and [restart PHP-FPM](#changing-the-configuration). If `allowed_hosts` is wrong, OJS answers with "Server host not allowed":

```ini
base_url = "https://journal.example.org"
allowed_hosts = '["journal.example.org"]'
```

Some proxies compress all pages. Turn this off for HTML, because OJS pages contain security tokens that could be found out this way. CSS, JavaScript etc. are already compressed by the lighttpd server that is part of the application.

If you want addresses without `index.php`, set `restful_urls = On` in `config.inc.php`. The web server is already prepared for this. Journals can't use the paths `js`, `lib`, `plugins`, `public`, `styles` and `templates` then.

### Setting up the database

The application comes with its own MariaDB image. It works like the [official MariaDB image](https://hub.docker.com/_/mariadb), but is based on Alpine and has settings for OJS. You can find them in `docker-images/mariadb/ojs.cnf`.

#### Set the passwords

Before the first start, create two files (`secrets/db_password.txt` and `secrets/db_root_password.txt`) with passwords, one for OJS and one for the database administrator (`root`). If you don't want to create them manually and are fine with with random passwords, you can create them like this on linuxoid systems:

```sh
mkdir -m 700 secrets
(
  umask 077
  openssl rand -hex 24 > secrets/db_password.txt
  openssl rand -hex 24 > secrets/db_root_password.txt
)
```

Git ignores the `secrets` folder. The passwords are only used when the database is created, so changing the files later has no effect on an existing database.

#### Where the data is stored

By default, the database is stored in a Docker volume called `db-data`. Submission files and uploaded images have their own volumes, `ojs-files` and `ojs-public`. These two folders are bind-mounted from the host machine and kept when you when the application containers are removed.

If you prefer a folder on your computer or server for the database, replace the volume in `docker-compose.yml`, as shown in the comment there. Existing data isn't copied, so create a backup first and restore it afterwards.

#### Back up and restore

Create a backup:

```sh
docker compose exec -T mariadb sh -c 'mariadb-dump -uojs -p"$(cat /run/secrets/db_password)" --single-transaction ojs' > backup.sql
```

Restore it. This replaces the tables in the database with those from the backup:

```sh
docker compose exec -T mariadb sh -c 'mariadb -uojs -p"$(cat /run/secrets/db_password)" ojs' < backup.sql
```

This only covers the database. For a complete backup, you also need `config.inc.php`, the submission files and the uploaded images. They are in the volumes `ojs-files` and `ojs-public`.

#### Change the MariaDB version

Change `MARIADB_VERSION` and `MARIADB_ALPINE_VERSION` in `.env`, build the image and restart the containers. The database is upgraded automatically, which may take a moment. Create a backup first, because MariaDB doesn't support going back to an older version.

#### Use an existing OJS database

`ojs.cnf` makes sure that new databases support all Unicode characters, including emojis. Tables from an older OJS installation keep their previous character set, unless you convert them.

### Using the development tools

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

Docker Compose doesn't load `docker-compose.override.yml` automatically if you use `-f`. If you have this file, e.g. for [mounted plugins](#mount-plugins), add `-f docker-compose.override.yml` at the end of the files.

To avoid typing the file names every time, set them once per terminal session. After that, the usual `docker compose` commands include the tools:

```sh
export COMPOSE_FILE=docker-compose.yml:docker-compose.dev.yml
```

To send the emails to Mailpit, change these settings in the `[email]` section of `config.inc.php` and [restart PHP-FPM](#changing-the-configuration):

```ini
default = smtp
smtp_server = mailpit
smtp_port = 1025
```

Log in to phpMyAdmin as `ojs` with the password from `secrets/db_password.txt`, or as `root` with the one from `secrets/db_root_password.txt`.

The versions and addresses of the tools are set in `.env`.

### Adding plugins

The OJS installation in the PHP-FPM container comes with the default range of plugins installed. There are two ways to add further plugins (you can combine both if needed):

- **Add them at build time.** The plugins become part of the image.
- **Mount them into the container.** The plugins stay in a folder on your computer or server, and changes take effect without a new build.

Either way, a plugin has to end up in `plugins/<category>/<name>`, e.g. `plugins/generic/myPlugin`. You can find both parts in the `version.xml` file of the plugin: the category is the part after `plugins.` in `<type>`, and the name is the value of `<application>`. The name of the folder must match exactly, so a folder called `myPlugin-main` doesn't work.

The plugin also has to be complete. If it uses Composer or npm, use a release package that includes the generated files, or run Composer and npm yourself first.

#### Add plugins at build time

1. Add a line for each plugin to `docker-images/php-fpm/plugins.txt`, with its location, the URL of its release package (`.tar.gz`) and the SHA-256 checksum of the package:

   ```
   generic/myPlugin  https://example.org/myPlugin-1.0.0.0.tar.gz  <sha256>
   ```

2. Build the images and restart the containers:

   ```sh
   docker compose build
   docker compose up -d
   ```

3. [Register the plugin](#register-plugins).

If you don't have the checksum, you can create it yourself from a package you trust:

```sh
curl -L https://example.org/myPlugin-1.0.0.0.tar.gz | sha256sum
```

The build stops with an error if the checksum, category or name is wrong. If OJS already comes with a plugin of the same name, the one from the list replaces it.

To update a plugin, change its URL and checksum and repeat these steps. Check whether your plugins need an update, too, when you change `OJS_VERSION`.

#### Mount plugins

1. Create a file called `docker-compose.override.yml` next to `docker-compose.yml`. Docker Compose loads it automatically, and Git ignores it, so it is the right place for your own settings. Add a line for each plugin, both for PHP-FPM and for the web server:

   ```yaml
   services:
     php-fpm:
       volumes:
         - /path/to/myPlugin:/var/www/html/plugins/generic/myPlugin:ro
     lighttpd:
       volumes:
         - /path/to/myPlugin:/var/www/html/plugins/generic/myPlugin:ro
   ```

   The web server only gives out CSS, JavaScript, images etc., not the source code.

   `:ro` means that the containers can read the files, but not change them. The files must be readable for all users, because the containers use their own.

2. Restart the containers:

   ```sh
   docker compose up -d
   ```

3. [Register the plugin](#register-plugins).

If the image already contains a plugin in the same place, the mounted one is used instead. If you remove the mount of an enabled plugin, OJS ignores the plugin, but keeps its settings.

#### Register plugins

OJS creates a database entry for every plugin present when it's installed or upgraded. For plugins added or updated later, you run

```sh
docker compose exec php-fpm register-plugins
```

This finds all new and updated plugins, and also creates tables and email templates for them, if required. Plugins that haven't changed are skipped, so you can run it as often as you like. It may change the database, so create a backup first if you have data you want to keep.

Updates are recognised by the version number in `version.xml`. OJS doesn't support going back to an older version of a plugin.

Finally, enable the plugin on the OJS website under Settings > Website > Plugins.
