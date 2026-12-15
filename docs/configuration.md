# Changing the configuration

Restart PHP-FPM after every change of `config.inc.php`, otherwise OJS may keep using the old version:

```sh
docker compose restart php-fpm
```

Versions, the port and the proxy are set in `.env`. After changing them, run `docker compose up -d --build`.
