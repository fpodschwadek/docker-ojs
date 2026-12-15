# Using your own domain and HTTPS

The web server only accepts connections from the same host machine (your development computer or production server) and doesn't offer HTTPS itself. Handling HTTPS (and other essential features such as rate limiting) is a job for a proxy such as [Caddy](https://caddyserver.com/), [Traefik](https://traefik.io/traefik) or [nginx](https://nginx.org/), which forwards the requests to `127.0.0.1:8080`.

1. The proxy must pass on the original `Host` header, and send the headers `X-Forwarded-For` and `X-Forwarded-Proto`. Caddy and Traefik do this by default.

2. Enter the IP address of the proxy as `TRUSTED_PROXIES` in `.env`, and run `docker compose up -d`. To find the right address, open a page through the proxy and run `docker compose logs lighttpd`. It is the first address in the line.

    Use the exact address instead of a range. If the address of a visitor is in the same range, OJS doesn't recognise HTTPS. If your proxy runs in a container, give it a fixed address.

3. Change the address in `config.inc.php` and [restart PHP-FPM](configuration.md). If `allowed_hosts` is wrong, OJS answers with "Server host not allowed":

    ```ini
    base_url = "https://journal.example.org"
    allowed_hosts = '["journal.example.org"]'
    ```

Some proxies compress all pages. Turn this off for HTML, because OJS pages contain security tokens that could be found out this way. CSS, JavaScript etc. are already compressed by the lighttpd server that is part of the application.

If you want addresses without `index.php`, set `restful_urls = On` in `config.inc.php`. The web server is already prepared for this. Journals can't use the paths `js`, `lib`, `plugins`, `public`, `styles` and `templates` then.
