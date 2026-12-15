# Setting up the database

The application comes with its own MariaDB image. It works like the [official MariaDB image](https://hub.docker.com/_/mariadb), but is based on Alpine and has settings for OJS. You can find them in `docker-images/mariadb/ojs.cnf`.

## Set the passwords

Before the first start, create two files (`secrets/db_password.txt` and `secrets/db_root_password.txt`) with passwords, one for OJS and one for the database administrator (`root`). If you don't want to create them manually and are fine with random passwords, you can create them like this on linuxoid systems:

```sh
mkdir -m 700 secrets
(
  umask 077
  openssl rand -hex 24 > secrets/db_password.txt
  openssl rand -hex 24 > secrets/db_root_password.txt
)
```

Git ignores the `secrets` folder. The passwords are only used when the database is created, so changing the files later has no effect on an existing database.

## Where the data is stored

By default, the database is stored in a Docker volume called `db-data`. Submission files and uploaded images have their own volumes, `ojs-files` and `ojs-public`. All three are kept when the application containers are removed.

If you prefer a folder on your computer or server for the database, replace the volume in `docker-compose.yml`, as shown in the comment there. Existing data isn't copied, so create a backup first and restore it afterwards.

## Back up and restore

Create a backup:

```sh
docker compose exec -T mariadb sh -c 'mariadb-dump -uojs -p"$(cat /run/secrets/db_password)" --single-transaction ojs' > backup.sql
```

Restore it. This replaces the tables in the database with those from the backup:

```sh
docker compose exec -T mariadb sh -c 'mariadb -uojs -p"$(cat /run/secrets/db_password)" ojs' < backup.sql
```

This only covers the database. For a complete backup, you also need `config.inc.php`, the submission files and the uploaded images. They are in the volumes `ojs-files` and `ojs-public`.

## Change the MariaDB version

Change `MARIADB_VERSION` and `MARIADB_ALPINE_VERSION` in `.env`, build the image and restart the containers. The database is upgraded automatically, which may take a moment. Create a backup first, because MariaDB doesn't support going back to an older version.

## Use an existing OJS database

`ojs.cnf` makes sure that new databases support all Unicode characters, including emojis. Tables from an older OJS installation keep their previous character set, unless you convert them.
