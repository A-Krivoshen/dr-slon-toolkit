<?php

declare(strict_types=1);

namespace DrSlon\Toolkit\Core;

use DrSlon\Toolkit\Admin\AiAgentsPage;
use DrSlon\Toolkit\Admin\PluginScreen;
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

        if (! Distribution::is_wordpress_org()) {
            $registrar = DSTK_PLUGIN_DIR . 'src/Integrations/RegisterGitHubUpdater.php';

            if (is_readable($registrar)) {
                require_once $registrar;
                dstk_keep_github_maintenance_credit();
                dstk_register_github_translations();
                dstk_register_github_updater();
            }
        }

        $this->maybe_upgrade();

        $rewrite_manager = new RewriteManager();
        $rewrite_manager->register();

        (new ExistingSlugRewriter())->register();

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

        update_option('dstk_version', DSTK_VERSION);
        RewriteManager::schedule();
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
                    if (! PluginScreen::is_current()) {
                        return;
                    }

                    $detector->render_notice();
                });
            }
        }
    }
}
