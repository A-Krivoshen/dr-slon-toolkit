<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

if (! function_exists('dstk_register_github_updater')) {
    /**
     * Loaded only by the GitHub release package. The WordPress.org build deletes this file.
     */
    function dstk_register_github_updater(): void
    {
        $updater = new \DrSlon\Toolkit\Integrations\GitHubReleaseUpdater(DSTK_PLUGIN_FILE, DSTK_VERSION);
        $updater->register();
    }
}
