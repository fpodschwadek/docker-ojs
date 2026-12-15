# Open Journal Systems Docker application for impatient people

This is Open Journal Systems (OJS) in a Docker Application. 

Please note that this is not the official OJS Docker application you can find at https://hub.docker.com/r/pkpofficial/ojs. 

## Why does this exist?

If there is an official PKP Docker image for OJS, why do we need this? The short answer is, you may not. 

[more explanatory blurb here later]

## How to use this?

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

2. Build the image and restart the container:

   ```sh
   docker compose build php-fpm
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

1. Create a file called `docker-compose.override.yml` next to `docker-compose.yml`. Docker Compose loads it automatically, and Git ignores it, so it is the right place for your own settings. Add a line for each plugin:

   ```yaml
   services:
     php-fpm:
       volumes:
         - /path/to/myPlugin:/var/www/html/plugins/generic/myPlugin:ro
   ```

   `:ro` means that OJS can read the files, but not change them. The files must be readable for the user `www-data` (ID 82) in the container.

2. Restart the container:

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
