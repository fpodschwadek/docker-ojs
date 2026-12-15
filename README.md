# Open Journal Systems Docker application for impatient people

This is Open Journal Systems (OJS) in a Docker Application. 

Please note that this is not the official OJS Docker application you can find at https://hub.docker.com/r/pkpofficial/ojs. 

## Why does this exist?

If there is an official PKP Docker image for OJS, why do we need this? The short answer is, you may not.

The reason this exists is that I am an opinionated grumpy old developer who easily gets impatient when community-driven developments take longer than a certain amount of time. 

This application provides a fast, robust OJS instance with components best suitable (in my view) for a modern Docker application: lightweight containers based on [Alpine Linux](https://www.alpinelinux.org/), a [lighttpd web server](https://www.lighttpd.net/), [PHP-FPM](https://www.php.net/manual/en/install.fpm.php), and a [MariaDB database](https://mariadb.com/).

### Can you use this for development?

Yes. For development, you can [mount plugins](https://fpodschwadek.github.io/docker-ojs/plugins/#mount-plugins) into the PHP-FPM container.

There are also two optional tools: [Mailpit](https://mailpit.axllent.org/) catches the emails OJS sends, and [phpMyAdmin](https://www.phpmyadmin.net/) lets you view and edit the database. To start them together with OJS, add `docker-compose.dev.yml` to the command:

```sh
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
```

You then find Mailpit at http://127.0.0.1:8025 and phpMyAdmin at http://127.0.0.1:8081. OJS needs a few settings before its emails go to Mailpit. See [Using the development tools](https://fpodschwadek.github.io/docker-ojs/development/) for these and for the phpMyAdmin login.

### Can you use this for production?

Absolutely. 

Note that you will have to set up a proxy server in front of the Docker application and that the proxy server will have to handle most of the tasks relevant for safety and security (rate limiting, bot filtering etc). 

I will not provide details here on how this is best done. Check the internet for this or ask a trustworthy AI of your choice.

## How to use this?

The [documentation](https://fpodschwadek.github.io/docker-ojs/) explains everything in detail. This is the short version.

You need Docker with Docker Compose. Create the passwords for the database, build the images, and create the configuration file for OJS:

```sh
mkdir -m 700 secrets
(
  umask 077
  openssl rand -hex 24 > secrets/db_password.txt
  openssl rand -hex 24 > secrets/db_root_password.txt
)
docker compose build
docker run --rm "$(docker compose config --images | grep php-fpm)" create-config > config.inc.php
chmod 666 config.inc.php
docker compose up -d
```

Then open http://127.0.0.1:8080 and fill in the form. The [installation page](https://fpodschwadek.github.io/docker-ojs/installation/) lists the values you need, and what to do afterwards.

## Documentation

- [Installation](https://fpodschwadek.github.io/docker-ojs/installation/)
- [Changing the configuration](https://fpodschwadek.github.io/docker-ojs/configuration/)
- [Using your own domain and HTTPS](https://fpodschwadek.github.io/docker-ojs/https/)
- [Setting up the database](https://fpodschwadek.github.io/docker-ojs/database/): passwords, storage, backups and updates
- [Adding plugins](https://fpodschwadek.github.io/docker-ojs/plugins/)
- [Using the development tools](https://fpodschwadek.github.io/docker-ojs/development/)

The source files are in the [`docs`](docs) folder.

## Licence

This project is licensed under the [European Union Public Licence (EUPL) 1.2](LICENCE.txt).

This applies to the files in this repository. The software in the Docker images, such as OJS (GNU GPL v3), PHP, MariaDB and lighttpd, has its own licences, and so do any plugins you add.
