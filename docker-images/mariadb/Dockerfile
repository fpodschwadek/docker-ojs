# check=skip=InvalidDefaultArgInFrom
# The line above has to stay first. It turns off a warning about the missing default versions.
#
# Versions are set in .env and passed in by docker-compose.yml. There are deliberately
# no defaults here, so that .env stays the only place to edit them.
ARG ALPINE_VERSION


# Get the scripts of the official MariaDB image, so that this image can be used in the same
# way. They are adapted to each MariaDB version (subfolders 11.4, 11.8 etc.). The commit ID
# makes sure that their content cannot change.
FROM alpine:${ALPINE_VERSION} AS scripts

ARG MARIADB_VERSION
ARG MARIADB_SCRIPTS_COMMIT

ADD https://github.com/MariaDB/mariadb-docker.git#${MARIADB_SCRIPTS_COMMIT}:${MARIADB_VERSION} /scripts


FROM alpine:${ALPINE_VERSION}

ARG MARIADB_VERSION
# Shown in the log when the container starts.
ENV MARIADB_VERSION=${MARIADB_VERSION}

# - mariadb-server-utils: mariadb-upgrade, for changes of the MariaDB version
# - mariadb-backup: restores backups on the first start, like the official image
# - bash, coreutils, findutils, gosu, pwgen, tzdata, zstd: used by the official scripts,
#   which don't work with the BusyBox versions of find and date
#
# The Alpine version determines the version of MariaDB. "=~" stops the build if it isn't the
# one from .env. Other packages are not pinned: Alpine removes old versions from its
# repositories, which would break the build.
#
# mariadb-server.cnf is removed because it turns off network connections.
# hadolint ignore=DL3018
RUN apk add --no-cache \
        bash \
        coreutils \
        findutils \
        gosu \
        "mariadb=~${MARIADB_VERSION}" \
        "mariadb-backup=~${MARIADB_VERSION}" \
        "mariadb-client=~${MARIADB_VERSION}" \
        "mariadb-server-utils=~${MARIADB_VERSION}" \
        pwgen \
        tzdata \
        zstd \
    && rm /etc/my.cnf.d/mariadb-server.cnf \
    && install -d -o mysql -g mysql /run/mysqld /var/lib/mysql \
    && mkdir /docker-entrypoint-initdb.d

# MariaDB ignores configuration files that everyone can change.
COPY --chmod=0644 ojs.cnf /etc/my.cnf.d/ojs.cnf
COPY --from=scripts --chmod=0755 /scripts/docker-entrypoint.sh /scripts/healthcheck.sh /usr/local/bin/

VOLUME /var/lib/mysql
EXPOSE 3306

# The long start period leaves time for importing data or upgrading the database. The
# container is healthy as soon as the check succeeds for the first time.
HEALTHCHECK --start-period=5m --start-interval=2s --interval=30s --timeout=5s --retries=3 \
    CMD ["healthcheck.sh", "--connect", "--innodb_initialized"]

# There is no USER instruction: the script starts as root to make the data folder accessible
# for MariaDB, which matters for bind mounts. It then switches to the user mysql.
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["mariadbd"]
