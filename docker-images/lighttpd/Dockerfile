# check=skip=InvalidDefaultArgInFrom
# The line above has to stay first. It turns off a warning about the missing default versions.
#
# Versions are set in .env and passed in by docker-compose.yml. There are deliberately
# no defaults here, so that .env stays the only place to edit them.
ARG ALPINE_VERSION


# Collect the static files from our PHP-FPM image, so that the OJS version and the plugins
# are always the same in both images. "php-fpm" is not an image from a registry, but comes
# from "additional_contexts" in docker-compose.yml.
# hadolint ignore=DL3006
FROM php-fpm AS static

# The PHP-FPM image uses a user without write access to the root folder.
# hadolint ignore=DL3002
USER root
WORKDIR /var/www/html

# Only copy what browsers need. lighttpd.conf has a similar list, because plugins and public/
# can be mounted. Files missing here can't be served, files missing there are refused.
RUN mkdir /static \
    && find favicon.ico robots.txt js lib plugins styles templates -type f > /tmp/all \
    && grep -E '\.(css|js|mjs|map|json|html|txt|ftl|svg|png|gif|jpe?g|webp|avif|ico|woff2?|ttf|otf|eot|pfb|bcmap|wasm)$' /tmp/all > /tmp/wanted \
    && tar -cf /tmp/static.tar -T /tmp/wanted \
    && tar -xf /tmp/static.tar -C /static


FROM alpine:${ALPINE_VERSION}

ARG LIGHTTPD_VERSION

# "=~" stops the build if Alpine has a different version than .env.
#
# /var/cache/lighttpd is for compressed copies of static files. public/ is a volume, see
# docker-compose.yml.
RUN apk add --no-cache "lighttpd=~${LIGHTTPD_VERSION}" \
    && install -d -o lighttpd -g lighttpd /var/cache/lighttpd \
    && install -d /var/www/html/public

COPY lighttpd.conf /etc/lighttpd/lighttpd.conf
COPY --from=static /static /var/www/html

# Address or range of the proxy in front of this server, "none" if there is no proxy.
ENV TRUSTED_PROXIES=none

# Ports below 1024 would need root privileges.
EXPOSE 8080

# Only checks lighttpd itself, not OJS.
HEALTHCHECK --start-period=30s --start-interval=1s --interval=30s --timeout=5s --retries=3 \
    CMD ["wget", "-q", "-O", "/dev/null", "http://127.0.0.1:8080/robots.txt"]

# 100:101 are the IDs of lighttpd.
USER 100:101

CMD ["lighttpd", "-D", "-f", "/etc/lighttpd/lighttpd.conf"]
