<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

/*
 * Loaded only by the GitHub release package. The WordPress.org build deletes this file:
 * a copy from WordPress.org gets updates and translations from WordPress.org.
 */

if (! function_exists('dstk_register_github_updater')) {
    function dstk_register_github_updater(): void
    {
        $updater = new \DrSlon\Toolkit\Integrations\GitHubReleaseUpdater(DSTK_PLUGIN_FILE, DSTK_VERSION);
        $updater->register();
    }
}

if (! function_exists('dstk_register_github_translations')) {
    /**
     * The GitHub package bundles the Russian translation in /languages.
     */
    function dstk_register_github_translations(): void
    {
        add_action(
            'init',
            static function (): void {
                load_plugin_textdomain('dr-slon-toolkit', false, dirname(plugin_basename(DSTK_PLUGIN_FILE)) . '/languages');
            },
            0
        );
    }
}

if (! function_exists('dstk_keep_github_maintenance_credit')) {
    /**
     * GitHub sites updated from a release before 0.16.0 already showed the developer link
     * on the holding page, so they keep it. New installs stay opt-in.
     */
    function dstk_keep_github_maintenance_credit(): void
    {
        $installed_version = (string) get_option('dstk_version', '');

        if ($installed_version === '' || version_compare($installed_version, '0.16.0', '>=')) {
            return;
        }

        $settings = get_option('dstk_settings', null);

        if (! is_array($settings)) {
            $settings = [];
        }

        if (! isset($settings['maintenance']) || ! is_array($settings['maintenance'])) {
            $settings['maintenance'] = [];
        }

        if (array_key_exists('show_credit', $settings['maintenance'])) {
            return;
        }

        $settings['maintenance']['show_credit'] = true;
        update_option('dstk_settings', $settings);
    }
}
