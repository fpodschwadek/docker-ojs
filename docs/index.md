# Open Journal Systems Docker application

This is the documentation for a Docker application that runs [Open Journal Systems](https://pkp.sfu.ca/software/ojs/) (OJS). It isn't the [official OJS Docker application](https://hub.docker.com/r/pkpofficial/ojs).

The application consists of three containers, all based on [Alpine Linux](https://www.alpinelinux.org/):

| Container | Purpose |
|---|---|
| `lighttpd` | Web server and the only container that can be reached from outside |
| `php-fpm` | Runs OJS |
| `mariadb` | Database |

## Where to start

- [Installation](installation.md): from the first build to a running OJS
- [Changing the configuration](configuration.md): OJS settings, versions and ports
- [Using your own domain and HTTPS](https.md): run OJS behind a proxy
- [Setting up the database](database.md): passwords, storage, backups and updates
- [Adding plugins](plugins.md): as part of the image, or from a folder
- [Using the development tools](development.md): catch emails and view the database
- [Editing this documentation](contributing.md): preview and publish changes
