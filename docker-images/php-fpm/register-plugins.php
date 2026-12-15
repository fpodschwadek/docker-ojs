#!/usr/local/bin/php
<?php

/**
 * Registers new and updated plugins in the OJS database. Unchanged plugins are skipped.
 *
 * OJS comes with lib/pkp/tools/installPluginVersion.php for this purpose, but that tool
 * repeats the database setup of a plugin on every run, and doesn't report if it fails.
 *
 * This script relies on internal OJS code. It follows the tool mentioned above for new
 * plugins, and \PKP\plugins\PluginHelper::upgradePlugin() for updates. Compare it with both
 * when changing to a new OJS version.
 */

declare(strict_types=1);

use APP\core\Application;
use APP\install\Upgrade;
use PKP\cliTool\CommandLineTool;
use PKP\db\DAORegistry;
use PKP\plugins\Plugin;
use PKP\plugins\PluginHelper;
use PKP\plugins\PluginRegistry;
use PKP\site\Version;
use PKP\site\VersionCheck;
use PKP\site\VersionDAO;

require '/var/www/html/tools/bootstrap.php';

class RegisterPlugins extends CommandLineTool
{
    private VersionDAO $versionDao;

    /**
     * Register all new and updated plugins.
     *
     * @return int Exit code, 0 if there were no errors
     */
    public function execute(): int
    {
        /** @var VersionDAO $versionDao */
        $versionDao = DAORegistry::getDAO('VersionDAO');
        $this->versionDao = $versionDao;

        // During an OJS upgrade, OJS takes care of all plugins itself.
        if (VersionCheck::getCurrentCodeVersion()->compare(VersionCheck::getCurrentDBVersion()) !== 0) {
            fwrite(STDERR, "The OJS version has changed. Run the OJS upgrade first: php tools/upgrade.php upgrade\n");
            return 1;
        }

        $changed = $failed = 0;
        foreach (PluginRegistry::getCategories() as $category) {
            foreach (glob("plugins/{$category}/*/" . PluginHelper::PLUGIN_VERSION_FILE) as $versionFile) {
                $name = basename(dirname($versionFile));
                try {
                    if ($message = $this->registerPlugin($category, $name, $versionFile)) {
                        echo "{$category}/{$name}: {$message}\n";
                        $changed++;
                    }
                } catch (Throwable $e) {
                    // Some messages from OJS contain HTML.
                    $message = strip_tags($e->getMessage());
                    fwrite(STDERR, "{$category}/{$name}: FAILED, {$message}\n");
                    $failed++;
                }
            }
        }

        echo "{$changed} plugin(s) registered or updated, {$failed} failed.\n";
        return $failed ? 1 : 0;
    }

    /**
     * Register a single plugin, if it is new or has a new version.
     *
     * @return ?string Description of what was done, null if the plugin is unchanged
     */
    private function registerPlugin(string $category, string $name, string $versionFile): ?string
    {
        $version = VersionCheck::getValidPluginVersionInfo($versionFile);
        $registered = $this->versionDao->getCurrentVersion($version->getProductType(), $version->getProduct());
        $comparison = $registered ? $version->compare($registered) : 1;
        if ($comparison === 0) {
            return null;
        }
        // Not checked earlier, because reports/counter in OJS calls itself counterReport.
        if ($version->getProductType() !== "plugins.{$category}" || $version->getProduct() !== $name) {
            throw new Exception("version.xml is for {$version->getProductType()}/{$version->getProduct()}, the folder must match");
        }
        if ($comparison < 0) {
            throw new Exception("version {$version->getVersionString(false)} is older than the registered version {$registered->getVersionString(false)}");
        }

        $this->setUpPlugin($this->loadPlugin($category, $name), $registered);

        // This comes last, so that a failed setup is repeated on the next run.
        $version->setCurrent(true);
        $this->versionDao->insertVersion($version, true);

        return $registered
            ? "updated from {$registered->getVersionString(false)} to {$version->getVersionString(false)}"
            : "registered version {$version->getVersionString(false)}";
    }

    /**
     * Load a plugin, even if it isn't enabled.
     */
    private function loadPlugin(string $category, string $name): Plugin
    {
        // OJS doesn't load a plugin twice, but returns a new object that isn't initialised.
        $path = PluginRegistry::PLUGINS_PREFIX . "{$category}/{$name}";
        foreach (PluginRegistry::getPlugins($category) as $plugin) {
            if ($plugin->getPluginPath() === $path) {
                return $plugin;
            }
        }

        $plugin = PluginRegistry::loadPlugin($category, $name);
        if (!$plugin || $plugin->getPluginPath() !== $path) {
            throw new Exception('OJS could not load the plugin');
        }
        return $plugin;
    }

    /**
     * Create or update database tables, settings, email templates and filters of a plugin.
     *
     * @param ?Version $registered Version in the database, null for a new plugin
     */
    private function setUpPlugin(Plugin $plugin, ?Version $registered): void
    {
        $upgradeFile = $plugin->getPluginPath() . '/' . PluginHelper::PLUGIN_UPGRADE_FILE;
        $hasUpgrade = $registered && is_file($upgradeFile);
        $installer = $hasUpgrade ? new Upgrade([], $upgradeFile, true) : new Upgrade([]);

        $result = true;
        $arguments = [&$installer, &$result];
        // The setup methods of the plugin report errors through $result and $installer.
        $check = function () use (&$result, $installer): void {
            if (!$result || $installer->getErrorType()) {
                throw new Exception($installer->getErrorString() ?: 'unknown error');
            }
        };

        if ($hasUpgrade) {
            // Installer::execute() is not used, because it also runs the setup of all other plugins.
            $result = $installer->preInstall() && $installer->parseInstaller() && $installer->executeInstaller();
            $check();
        }
        if (!$registered) {
            if ($plugin->getInstallMigration()) {
                $plugin->updateSchema('Installer::postInstall', $arguments);
                $check();
            }
            if ($plugin->getInstallSitePluginSettingsFile()) {
                $plugin->installSiteSettings('Installer::postInstall', $arguments);
                $check();
            }
        }
        // Both only add what is missing, so they are safe for updates, too.
        if ($plugin->getInstallEmailTemplatesFile()) {
            $plugin->installEmailTemplates('Installer::postInstall', $arguments);
            $check();
        }
        $plugin->installFilters('Installer::postInstall', $arguments);
        $check();
    }
}

if (!Application::isInstalled()) {
    fwrite(STDERR, "OJS isn't installed yet. The installer registers all existing plugins itself.\n");
    exit(1);
}

// Tell plugins that this is a setup process, like OJS's own tool does.
Application::upgrade();
exit((new RegisterPlugins($argv))->execute());
