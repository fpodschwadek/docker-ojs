# Open Journal Systems Docker Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-15

First release, for OJS 3.5.

### Added

- PHP-FPM image with OJS 3.5.0-7 and PHP 8.3. It runs without root privileges and includes the commands `create-config`, which creates a `config.inc.php`, and `register-plugins`, which registers plugins added later.
- Two ways to add OJS plugins: at build time with `plugins.txt`, including a checksum check, or mounted from a folder.
- MariaDB 11.8 image with settings for OJS, including full Unicode support. Passwords are read from Compose secrets.
- lighttpd image that serves OJS and its static files, with Brotli compression, caching, and support for an HTTPS proxy and addresses without `index.php`.
- `docker-compose.yml` to build and run everything. All images are based on Alpine Linux, and all versions are set in `.env`.
- `docker-compose.dev.yml` with Mailpit and phpMyAdmin for development.
- Documentation website, published on GitHub Pages by a GitHub Action, and `docker-compose.docs.yml` to preview it.
- European Union Public Licence (EUPL) 1.2.
