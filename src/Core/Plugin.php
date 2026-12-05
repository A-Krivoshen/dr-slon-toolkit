<?php

declare(strict_types=1);

namespace DrSlon\Toolkit\Core;

use DrSlon\Toolkit\Admin\AiAgentsPage;
use DrSlon\Toolkit\Admin\SettingsPage;
use DrSlon\Toolkit\Integrations\SeoFrameworkDetector;
use DrSlon\Toolkit\Modules\AiAgentsModule;
use DrSlon\Toolkit\Modules\CleanupModule;
use DrSlon\Toolkit\Modules\DisableCommentsModule;
use DrSlon\Toolkit\Modules\ExistingSlugRewriter;
use DrSlon\Toolkit\Modules\HideLoginModule;
use DrSlon\Toolkit\Modules\IndexNowModule;
use DrSlon\Toolkit\Modules\LoginAttemptsModule;
use DrSlon\Toolkit\Modules\MaintenanceModule;
use DrSlon\Toolkit\Modules\RedirectManagerModule;
use DrSlon\Toolkit\Modules\RestApiControlModule;
use DrSlon\Toolkit\Modules\SitemapModule;
use DrSlon\Toolkit\Modules\TransliterationModule;
use DrSlon\Toolkit\Modules\UpdateControlsModule;
use DrSlon\Toolkit\Modules\YandexCaptchaModule;

final class Plugin
{
    private bool $booted = false;

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->booted = true;

        Activator::register_hooks();
        $this->maybe_upgrade();

        $rewrite_manager = new RewriteManager();
        $rewrite_manager->register();

        (new ExistingSlugRewriter())->register();

        if (! Distribution::is_wordpress_org()) {
            $registrar = DSTK_PLUGIN_DIR . 'src/Integrations/RegisterGitHubUpdater.php';

            if (is_readable($registrar)) {
                require_once $registrar;
                dstk_register_github_updater();
            }
        }

        if (is_admin()) {
            $settings_page = new SettingsPage();
            $settings_page->register();
            (new AiAgentsPage($settings_page))->register();
        }

        $this->register_modules();
    }

    private function maybe_upgrade(): void
    {
        $installed_version = (string) get_option('dstk_version', '');

        if ($installed_version === DSTK_VERSION) {
            return;
        }

        if ($installed_version !== '' && version_compare($installed_version, '0.16.0', '<')) {
            $this->keep_maintenance_credit();
        }

        update_option('dstk_version', DSTK_VERSION);
        RewriteManager::schedule();
    }

    /**
     * Sites that already showed the developer link keep it. New installs stay opt-in.
     */
    private function keep_maintenance_credit(): void
    {
        $settings = get_option(Settings::OPTION_KEY, null);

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
        update_option(Settings::OPTION_KEY, $settings);
    }

    private function register_modules(): void
    {
        $modules = [
            'maintenance'      => new MaintenanceModule(),
            'transliteration'  => new TransliterationModule(),
            'disable_comments' => new DisableCommentsModule(),
            'cleanup'          => new CleanupModule(),
            'hide_login'       => new HideLoginModule(),
            'rest_api_control' => new RestApiControlModule(),
            'indexnow'         => new IndexNowModule(),
            'sitemap'          => new SitemapModule(),
            'update_controls'  => new UpdateControlsModule(),
            'ai_agents'        => new AiAgentsModule(),
            'yandex_captcha'   => new YandexCaptchaModule(),
            'login_attempts'   => new LoginAttemptsModule(),
            'redirects'        => new RedirectManagerModule(),
        ];

        foreach ($modules as $slug => $module) {
            if (! Settings::module_enabled($slug)) {
                continue;
            }

            $module->register();
        }

        if (is_admin()) {
            $detector = new SeoFrameworkDetector();

            if ($detector->is_active()) {
                add_action('admin_notices', static function () use ($detector): void {
                    $page = isset($_GET['page']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check, not a form submit.
                        ? sanitize_key((string) wp_unslash($_GET['page'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        : '';

                    if (! str_starts_with($page, 'dr-slon-toolkit')) {
                        return;
                    }

                    $detector->render_notice();
                });
            }
        }
    }
}
