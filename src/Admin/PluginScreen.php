<?php

declare(strict_types=1);

namespace DrSlon\Toolkit\Admin;

/**
 * Keeps informational notices on the plugin's own admin screens.
 */
final class PluginScreen
{
    public static function is_current(): bool
    {
        $page = isset($_GET['page']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a form submit.
            ? sanitize_key((string) wp_unslash($_GET['page'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';

        return str_starts_with($page, 'dr-slon-toolkit');
    }
}
