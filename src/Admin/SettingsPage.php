<?php

declare(strict_types=1);

namespace DrSlon\Toolkit\Admin;

use DrSlon\Toolkit\Core\RewriteManager;
use DrSlon\Toolkit\Core\Distribution;
use DrSlon\Toolkit\Core\Settings;
use DrSlon\Toolkit\Integrations\SeoFrameworkDetector;
use DrSlon\Toolkit\Modules\ExistingSlugRewriter;
use DrSlon\Toolkit\Modules\IndexNowModule;
use DrSlon\Toolkit\Modules\LoginAttemptsModule;
use DrSlon\Toolkit\Modules\MaintenanceModule;
use DrSlon\Toolkit\Modules\RedirectManagerModule;

final class SettingsPage
{
    private const UPDATE_CONTROLS_CAPABILITY = 'update_core';
    public const PAGE_SLUG = 'dr-slon-toolkit';
    public const HELP_PAGE_SLUG = 'dr-slon-toolkit-help';
    public const AI_PAGE_SLUG = 'dr-slon-toolkit-ai';

    private InfoPanel $info_panel;

    public function __construct()
    {
        $this->info_panel = new InfoPanel();
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_post_dstk_indexnow_manual_submit', [$this, 'handle_indexnow_manual_submit']);
        add_action('admin_post_dstk_clear_login_lockouts', [$this, 'handle_clear_login_lockouts']);
        add_action('admin_post_dstk_transliterate_existing', [$this, 'handle_transliterate_existing']);
        add_action('admin_post_dstk_redirect_probe', [$this, 'handle_redirect_probe']);
        $this->info_panel->register();
    }

    public function register_menu(): void
    {
        add_menu_page(
            __('Dr.Slon Toolkit', 'dr-slon-toolkit'),
            __('Dr.Slon Toolkit', 'dr-slon-toolkit'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'render_page'],
            'dashicons-admin-tools',
            58
        );

        add_submenu_page(
            self::PAGE_SLUG,
            __('Dr.Slon Toolkit settings', 'dr-slon-toolkit'),
            __('Settings', 'dr-slon-toolkit'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'render_page']
        );

        add_submenu_page(
            self::PAGE_SLUG,
            __('Dr.Slon Toolkit help', 'dr-slon-toolkit'),
            __('Help', 'dr-slon-toolkit'),
            'manage_options',
            self::HELP_PAGE_SLUG,
            [$this, 'render_help_page']
        );
    }

    public function enqueue_assets(string $hook_suffix): void
    {
        if (! str_contains($hook_suffix, self::PAGE_SLUG)) {
            return;
        }

        wp_enqueue_style(
            'dstk-admin-settings',
            plugins_url('assets/admin/settings.css', DSTK_PLUGIN_FILE),
            [],
            DSTK_VERSION
        );

        if ($hook_suffix !== 'toplevel_page_' . self::PAGE_SLUG) {
            return;
        }

        wp_enqueue_script(
            'dstk-admin-redirects',
            plugins_url('assets/admin/redirects.js', DSTK_PLUGIN_FILE),
            [],
            DSTK_VERSION,
            true
        );
    }

    public function register_settings(): void
    {
        register_setting(
            'dstk_settings_group',
            Settings::OPTION_KEY,
            [
                'type'              => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
                'default'           => Settings::defaults(),
            ]
        );

        add_settings_section(
            'dstk_modules_section',
            __('Module switches', 'dr-slon-toolkit'),
            '__return_false',
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_modules',
            __('Enable modules', 'dr-slon-toolkit'),
            [$this, 'render_module_fields'],
            'dr-slon-toolkit',
            'dstk_modules_section'
        );

        add_settings_section(
            'dstk_maintenance_section',
            __('Maintenance settings', 'dr-slon-toolkit'),
            [$this, 'render_maintenance_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_maintenance',
            __('Holding page text', 'dr-slon-toolkit'),
            [$this, 'render_maintenance_fields'],
            'dr-slon-toolkit',
            'dstk_maintenance_section'
        );

        add_settings_section(
            'dstk_cleanup_section',
            __('Cleanup settings', 'dr-slon-toolkit'),
            [$this, 'render_cleanup_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_cleanup',
            __('Cleanup options', 'dr-slon-toolkit'),
            [$this, 'render_cleanup_fields'],
            'dr-slon-toolkit',
            'dstk_cleanup_section'
        );

        add_settings_section(
            'dstk_hide_login_section',
            __('Hidden login settings', 'dr-slon-toolkit'),
            [$this, 'render_hide_login_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_hide_login_slug',
            __('Login page slug', 'dr-slon-toolkit'),
            [$this, 'render_hide_login_slug_field'],
            'dr-slon-toolkit',
            'dstk_hide_login_section'
        );

        add_settings_section(
            'dstk_rest_api_section',
            __('REST API Control settings', 'dr-slon-toolkit'),
            [$this, 'render_rest_api_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_rest_api',
            __('REST API options', 'dr-slon-toolkit'),
            [$this, 'render_rest_api_fields'],
            'dr-slon-toolkit',
            'dstk_rest_api_section'
        );

        add_settings_section(
            'dstk_indexnow_section',
            __('IndexNow settings', 'dr-slon-toolkit'),
            [$this, 'render_indexnow_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_indexnow',
            __('IndexNow options', 'dr-slon-toolkit'),
            [$this, 'render_indexnow_fields'],
            'dr-slon-toolkit',
            'dstk_indexnow_section'
        );

        add_settings_section(
            'dstk_sitemap_section',
            __('Sitemap settings', 'dr-slon-toolkit'),
            [$this, 'render_sitemap_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_sitemap',
            __('Sitemap options', 'dr-slon-toolkit'),
            [$this, 'render_sitemap_fields'],
            'dr-slon-toolkit',
            'dstk_sitemap_section'
        );

        add_settings_section(
            'dstk_update_controls_section',
            __('Update Controls settings', 'dr-slon-toolkit'),
            [$this, 'render_update_controls_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_update_controls',
            __('Update options', 'dr-slon-toolkit'),
            [$this, 'render_update_controls_fields'],
            'dr-slon-toolkit',
            'dstk_update_controls_section'
        );

        add_settings_section(
            'dstk_yandex_captcha_section',
            __('Captcha on the login form', 'dr-slon-toolkit'),
            [$this, 'render_yandex_captcha_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_yandex_captcha',
            __('Captcha keys', 'dr-slon-toolkit'),
            [$this, 'render_yandex_captcha_fields'],
            'dr-slon-toolkit',
            'dstk_yandex_captcha_section'
        );

        add_settings_section(
            'dstk_login_attempts_section',
            __('Login Attempts settings', 'dr-slon-toolkit'),
            [$this, 'render_login_attempts_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_login_attempts',
            __('Login lockout', 'dr-slon-toolkit'),
            [$this, 'render_login_attempts_fields'],
            'dr-slon-toolkit',
            'dstk_login_attempts_section'
        );

        add_settings_section(
            'dstk_redirects_section',
            __('Redirect Manager settings', 'dr-slon-toolkit'),
            [$this, 'render_redirects_section_description'],
            'dr-slon-toolkit'
        );

        add_settings_field(
            'dstk_redirects',
            __('Redirect rules', 'dr-slon-toolkit'),
            [$this, 'render_redirects_fields'],
            'dr-slon-toolkit',
            'dstk_redirects_section'
        );
    }

    /**
     * @param mixed $input
     * @return array<string, mixed>
     */
    public function sanitize_settings($input): array
    {
        $previous = Settings::all();

        if (! is_array($input)) {
            return $previous;
        }

        $sanitized = Settings::merge_with_defaults($input, true);

        $requested_slug = isset($input['hide_login']['slug']) ? (string) $input['hide_login']['slug'] : '';
        $normalized_requested_slug = sanitize_title_with_dashes($requested_slug);

        if ($normalized_requested_slug !== '' && $normalized_requested_slug !== $sanitized['hide_login']['slug']) {
            add_settings_error(
                Settings::OPTION_KEY,
                'dstk_hide_login_slug',
                __('The hidden login slug is reserved or contains characters that are not allowed. The safe value “login” was saved.', 'dr-slon-toolkit')
            );
        }

        if (! $this->can_manage_update_controls()) {
            $sanitized['modules']['update_controls'] = ! empty($previous['modules']['update_controls']);
            $sanitized['update_controls'] = $previous['update_controls'];
        }

        $form = isset($input['_form']) ? sanitize_key((string) $input['_form']) : 'main';

        if ($form === 'ai_agents') {
            $overlay = $previous;
            $overlay['modules']['ai_agents'] = ! empty($input['modules']['ai_agents']);
            $overlay['ai_agents'] = isset($input['ai_agents']) && is_array($input['ai_agents']) ? $input['ai_agents'] : [];
            $sanitized = Settings::merge_with_defaults($overlay, true);

            if (! $this->can_manage_update_controls()) {
                $sanitized['modules']['update_controls'] = ! empty($previous['modules']['update_controls']);
                $sanitized['update_controls'] = $previous['update_controls'];
            }
        }

        $redirect_rejected = RedirectManagerModule::rejected_count();

        if ($redirect_rejected > 0) {
            add_settings_error(
                Settings::OPTION_KEY,
                'dstk_redirect_rows',
                sprintf(
                    /* translators: %d: number of skipped redirect rules */
                    __('Skipped redirect rules: %d. An empty target, a loop to itself, a reserved path, or a repeated source is not saved.', 'dr-slon-toolkit'),
                    $redirect_rejected
                )
            );
        }

        RewriteManager::schedule_if_changed($previous, $sanitized);

        return $sanitized;
    }

    public function render_module_fields(): void
    {
        $settings = Settings::all();
        $modules = $settings['modules'];
        $can_manage_update_controls = $this->can_manage_update_controls();
        $definitions = [
            'transliteration' => [
                'title'       => __('URL transliteration', 'dr-slon-toolkit'),
                'description' => __('Titles in Cyrillic become Latin slugs. Below you can convert links that are already published.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-editor-spellcheck',
            ],
            'disable_comments' => [
                'title'       => __('Disable comments', 'dr-slon-toolkit'),
                'description' => __('Closes comments and removes the related interface items.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-admin-comments',
            ],
            'cleanup' => [
                'title'       => __('WordPress cleanup', 'dr-slon-toolkit'),
                'description' => __('Removes the selected emoji, embeds, XML-RPC, and extra head tags.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-filter',
            ],
            'hide_login' => [
                'title'       => __('Hidden login', 'dr-slon-toolkit'),
                'description' => __('Moves the login form to its own URL. Read the help page before you turn this on.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-lock',
            ],
            'rest_api_control' => [
                'title'       => __('REST API Control', 'dr-slon-toolkit'),
                'description' => __('Limits the REST API and keeps the editor system routes.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-rest-api',
            ],
            'indexnow' => [
                'title'       => __('IndexNow', 'dr-slon-toolkit'),
                'description' => __('Tells search engines about public URL changes without blocking the save.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-megaphone',
            ],
            'sitemap' => [
                'title'       => __('XML Sitemap', 'dr-slon-toolkit'),
                'description' => __('Builds a sitemap when The SEO Framework is not doing that job.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-networking',
            ],
            'update_controls' => [
                'title'       => __('Update Controls', 'dr-slon-toolkit'),
                'description' => __('Sets the automatic update policy without undoing WordPress security decisions.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-update',
            ],
            'ai_agents' => [
                'title'       => __('AI Agents', 'dr-slon-toolkit'),
                'description' => __('Serves llms.txt, ai.txt, and instructions for AI agents without files on disk.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-format-aside',
            ],
            'yandex_captcha' => [
                'title'       => __('Login captcha', 'dr-slon-toolkit'),
                'description' => __('One provider on the login form: Yandex SmartCaptcha or Google reCAPTCHA v2.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-yes-alt',
            ],
            'login_attempts' => [
                'title'       => __('Login Attempts', 'dr-slon-toolkit'),
                'description' => __('Blocks an IP after a series of wrong passwords.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-shield',
            ],
            'redirects' => [
                'title'       => __('Redirect Manager', 'dr-slon-toolkit'),
                'description' => __('A list of 301/302 redirects: from, to, and drag to reorder.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-randomize',
            ],
            'maintenance' => [
                'title'       => __('Maintenance', 'dr-slon-toolkit'),
                'description' => __('Closes the site with a holding page: a 503 response and noindex. An administrator still sees the site.', 'dr-slon-toolkit'),
                'icon'        => 'dashicons-admin-tools',
            ],
        ];
        ?>
        <fieldset class="dstk-module-grid">
            <?php foreach ($definitions as $slug => $definition) : ?>
                <?php $disabled = $slug === 'update_controls' && ! $can_manage_update_controls; ?>
                <label class="dstk-module-card<?php echo ! empty($modules[$slug]) ? ' is-active' : ''; ?><?php echo $disabled ? ' is-disabled' : ''; ?>">
                    <input type="checkbox" name="dstk_settings[modules][<?php echo esc_attr($slug); ?>]" value="1" <?php checked(! empty($modules[$slug])); ?> <?php disabled($disabled); ?>>
                    <span class="dashicons <?php echo esc_attr($definition['icon']); ?>" aria-hidden="true"></span>
                    <span class="dstk-module-card__body">
                        <strong><?php echo esc_html($definition['title']); ?></strong>
                        <span><?php echo esc_html($definition['description']); ?></span>
                    </span>
                    <span class="dstk-module-card__state"><?php echo esc_html(! empty($modules[$slug]) ? __('Enabled', 'dr-slon-toolkit') : __('Off', 'dr-slon-toolkit')); ?></span>
                </label>
            <?php endforeach; ?>
            <?php if (! $can_manage_update_controls) : ?>
                <p class="description dstk-module-grid__notice"><?php echo esc_html__('Managing updates requires permission to update WordPress core.', 'dr-slon-toolkit'); ?></p>
            <?php endif; ?>
        </fieldset>
        <?php
    }

    public function render_maintenance_section_description(): void
    {
        echo '<p>';
        echo esc_html__('While this module is on, guests see a holding page instead of the site. The response is 503 with a noindex tag, so a search engine does not index the temporary page. robots.txt stays open: the crawler should see the 503. An administrator browses the site as usual, and login and wp-admin stay open. The editor in the admin can still save entries. IndexNow does not submit URLs during this time. If pages are cached, clear the cache after you turn the module off.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_maintenance_fields(): void
    {
        $settings = Settings::all();
        $maintenance = isset($settings['maintenance']) && is_array($settings['maintenance']) ? $settings['maintenance'] : [];
        $heading = MaintenanceModule::present_heading(isset($maintenance['heading']) ? (string) $maintenance['heading'] : '');
        $message = MaintenanceModule::present_message(isset($maintenance['message']) ? (string) $maintenance['message'] : '');
        $show_credit = ! empty($maintenance['show_credit']);
        ?>
        <fieldset>
            <input type="hidden" name="dstk_settings[maintenance][_submitted]" value="1">
            <p>
                <label for="dstk-maintenance-heading"><?php echo esc_html__('Heading', 'dr-slon-toolkit'); ?></label><br>
                <input type="text" class="regular-text" id="dstk-maintenance-heading" name="dstk_settings[maintenance][heading]" value="<?php echo esc_attr($heading); ?>" maxlength="120">
            </p>
            <p>
                <label for="dstk-maintenance-message"><?php echo esc_html__('Page text', 'dr-slon-toolkit'); ?></label><br>
                <textarea class="large-text" rows="3" id="dstk-maintenance-message" name="dstk_settings[maintenance][message]" maxlength="400"><?php echo esc_textarea($message); ?></textarea>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="dstk_settings[maintenance][show_credit]" value="1" <?php checked($show_credit); ?>>
                    <?php echo esc_html__('Show a link to the developer on the holding page', 'dr-slon-toolkit'); ?>
                </label>
            </p>
            <?php if (Settings::module_enabled('maintenance')) : ?>
                <?php
                $preview_url = add_query_arg(
                    [
                        'dstk_maintenance_preview' => '1',
                        '_wpnonce'                 => wp_create_nonce(MaintenanceModule::PREVIEW_ACTION),
                    ],
                    home_url('/')
                );
                ?>
                <p>
                    <a class="button" href="<?php echo esc_url($preview_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Preview the holding page', 'dr-slon-toolkit'); ?></a>
                </p>
            <?php else : ?>
                <p class="description"><?php echo esc_html__('Turn the module on and save the settings. A preview link will appear here after that.', 'dr-slon-toolkit'); ?></p>
            <?php endif; ?>
        </fieldset>
        <?php
    }

    public function render_cleanup_section_description(): void
    {
        echo '<p>';
        echo esc_html__('These options work only while the Cleanup module is on.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_cleanup_fields(): void
    {
        $settings = Settings::all();
        $cleanup = $settings['cleanup'];
        ?>
        <fieldset>
            <input type="hidden" name="dstk_settings[cleanup][_submitted]" value="1">
            <input type="hidden" name="dstk_settings[cleanup][disable_emojis]" value="0">
            <label>
                <input type="checkbox" name="dstk_settings[cleanup][disable_emojis]" value="1" <?php checked(! empty($cleanup['disable_emojis'])); ?>>
                <?php echo esc_html__('Disable emoji scripts and styles', 'dr-slon-toolkit'); ?>
            </label>
            <br>
            <input type="hidden" name="dstk_settings[cleanup][disable_wp_embed]" value="0">
            <label>
                <input type="checkbox" name="dstk_settings[cleanup][disable_wp_embed]" value="1" <?php checked(! empty($cleanup['disable_wp_embed'])); ?>>
                <?php echo esc_html__('Disable the wp-embed script on the site', 'dr-slon-toolkit'); ?>
            </label>
            <br>
            <label>
                <input type="checkbox" name="dstk_settings[cleanup][disable_xmlrpc]" value="1" <?php checked(! empty($cleanup['disable_xmlrpc'])); ?>>
                <?php echo esc_html__('Disable XML-RPC', 'dr-slon-toolkit'); ?>
            </label>
            <br>
            <input type="hidden" name="dstk_settings[cleanup][clean_head]" value="0">
            <label>
                <input type="checkbox" name="dstk_settings[cleanup][clean_head]" value="1" <?php checked(! empty($cleanup['clean_head'])); ?>>
                <?php echo esc_html__('Remove the selected tags from the head', 'dr-slon-toolkit'); ?>
            </label>
        </fieldset>
        <?php
    }

    public function render_hide_login_section_description(): void
    {
        echo '<p>';
        echo esc_html__('Hidden login hides direct access to wp-login.php for logged-out visitors.', 'dr-slon-toolkit');
        echo '<br>';
        echo esc_html__('After you change the slug, click Save Changes: the rewrite rules update automatically.', 'dr-slon-toolkit');
        echo '<br>';
        echo esc_html__('Emergency switch: add the constant KRV_DSTK_DISABLE_HIDE_LOGIN = true to wp-config.php.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_hide_login_slug_field(): void
    {
        $settings = Settings::all();
        $hide_login = isset($settings['hide_login']) && is_array($settings['hide_login']) ? $settings['hide_login'] : [];
        $slug = isset($hide_login['slug']) ? (string) $hide_login['slug'] : 'login';
        ?>
        <fieldset>
            <label for="dstk-hide-login-slug" class="screen-reader-text">
                <?php echo esc_html__('Login page slug', 'dr-slon-toolkit'); ?>
            </label>
            <input
                id="dstk-hide-login-slug"
                type="text"
                name="dstk_settings[hide_login][slug]"
                value="<?php echo esc_attr($slug); ?>"
                class="regular-text"
                placeholder="my-login"
            >
            <p class="description">
                <?php echo esc_html__('Example: my-login. The login address becomes /my-login/.', 'dr-slon-toolkit'); ?>
            </p>
        </fieldset>
        <?php
    }

    public function render_rest_api_section_description(): void
    {
        echo '<p>';
        echo esc_html__('Limiting the REST API can affect the editor and integrations. Start with a mild mode and check the site after each change.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_rest_api_fields(): void
    {
        $settings = Settings::all();
        $rest_api = isset($settings['rest_api']) && is_array($settings['rest_api']) ? $settings['rest_api'] : [];

        $mode = isset($rest_api['mode']) ? (string) $rest_api['mode'] : 'allow_all';
        $whitelist_routes = isset($rest_api['whitelist_routes']) ? (string) $rest_api['whitelist_routes'] : '';
        $whitelist_namespaces = isset($rest_api['whitelist_namespaces']) ? (string) $rest_api['whitelist_namespaces'] : '';
        $trusted_capability = isset($rest_api['trusted_capability']) ? (string) $rest_api['trusted_capability'] : 'edit_posts';
        $system_routes = isset($rest_api['system_routes']) ? (string) $rest_api['system_routes'] : '';
        ?>
        <fieldset>
            <p>
                <label for="dstk-rest-mode"><strong><?php echo esc_html__('REST API mode', 'dr-slon-toolkit'); ?></strong></label><br>
                <select id="dstk-rest-mode" name="dstk_settings[rest_api][mode]">
                    <option value="allow_all" <?php selected($mode, 'allow_all'); ?>><?php echo esc_html__('Allow everyone', 'dr-slon-toolkit'); ?></option>
                    <option value="authenticated_only" <?php selected($mode, 'authenticated_only'); ?>><?php echo esc_html__('Logged-in users only', 'dr-slon-toolkit'); ?></option>
                    <option value="whitelist" <?php selected($mode, 'whitelist'); ?>><?php echo esc_html__('Limited mode by allow list', 'dr-slon-toolkit'); ?></option>
                </select>
            </p>

            <p>
                <label for="dstk-rest-whitelist-routes"><strong><?php echo esc_html__('Route allow list (exact paths)', 'dr-slon-toolkit'); ?></strong></label><br>
                <textarea id="dstk-rest-whitelist-routes" name="dstk_settings[rest_api][whitelist_routes]" rows="4" class="large-text code"><?php echo esc_textarea($whitelist_routes); ?></textarea>
                <span class="description"><?php echo esc_html__('One route per line. Example: /wp/v2/posts', 'dr-slon-toolkit'); ?></span>
            </p>

            <p>
                <label for="dstk-rest-whitelist-namespaces"><strong><?php echo esc_html__('Namespace allow list', 'dr-slon-toolkit'); ?></strong></label><br>
                <textarea id="dstk-rest-whitelist-namespaces" name="dstk_settings[rest_api][whitelist_namespaces]" rows="3" class="large-text code"><?php echo esc_textarea($whitelist_namespaces); ?></textarea>
                <span class="description"><?php echo esc_html__('One namespace per line. Example: wp/v2', 'dr-slon-toolkit'); ?></span>
            </p>

            <p>
                <label for="dstk-rest-capability"><strong><?php echo esc_html__('Trusted capability that bypasses the limits', 'dr-slon-toolkit'); ?></strong></label><br>
                <select id="dstk-rest-capability" name="dstk_settings[rest_api][trusted_capability]">
                    <?php foreach (Settings::trusted_capabilities() as $capability) : ?>
                        <option value="<?php echo esc_attr($capability); ?>" <?php selected($trusted_capability, $capability); ?>>
                            <?php echo esc_html($capability); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="description"><?php echo esc_html__('Users with this capability bypass the allow list. Editor routes (posts, pages, media) are available only to logged-in users.', 'dr-slon-toolkit'); ?></span>
            </p>

            <p>
                <label for="dstk-rest-system-routes"><strong><?php echo esc_html__('Extra editor routes (logged-in users only)', 'dr-slon-toolkit'); ?></strong></label><br>
                <textarea id="dstk-rest-system-routes" name="dstk_settings[rest_api][system_routes]" rows="5" class="large-text code"><?php echo esc_textarea($system_routes); ?></textarea>
                <span class="description"><?php echo esc_html__('Only oEmbed and the API root stay public. Allow-list routes below are explicit public access. This field extends the editor allow list and still requires a login.', 'dr-slon-toolkit'); ?></span>
            </p>
        </fieldset>
        <?php
    }

    public function render_indexnow_section_description(): void
    {
        echo '<p>';
        echo esc_html__('IndexNow sends URLs to search engines after you publish or update. Set a key and try it on a test entry.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_indexnow_fields(): void
    {
        $settings = Settings::all();
        $indexnow = isset($settings['indexnow']) && is_array($settings['indexnow']) ? $settings['indexnow'] : [];
        $key = isset($indexnow['key']) ? (string) $indexnow['key'] : '';
        $endpoint = isset($indexnow['endpoint']) ? (string) $indexnow['endpoint'] : 'https://api.indexnow.org/indexnow';
        $selected_post_types = isset($indexnow['post_types']) && is_array($indexnow['post_types']) ? $indexnow['post_types'] : ['post', 'page'];
        $viewable_post_types = array_filter(
            get_post_types([], 'objects'),
            static fn ($object): bool => $object->name !== 'attachment' && is_post_type_viewable($object)
        );
        ?>
        <fieldset>
            <input type="hidden" name="dstk_settings[indexnow][_submitted]" value="1">
            <p>
                <label for="dstk-indexnow-key"><strong><?php echo esc_html__('IndexNow key', 'dr-slon-toolkit'); ?></strong></label><br>
                <input id="dstk-indexnow-key" type="text" name="dstk_settings[indexnow][key]" value="<?php echo esc_attr($key); ?>" class="regular-text code" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
                <span class="description"><?php echo esc_html__('Latin letters, digits, and hyphens are allowed. If the key is empty, nothing is sent.', 'dr-slon-toolkit'); ?></span>
            </p>

            <p>
                <label for="dstk-indexnow-endpoint"><strong><?php echo esc_html__('IndexNow endpoint', 'dr-slon-toolkit'); ?></strong></label><br>
                <select id="dstk-indexnow-endpoint" name="dstk_settings[indexnow][endpoint]">
                    <option value="https://api.indexnow.org/indexnow" <?php selected($endpoint, 'https://api.indexnow.org/indexnow'); ?>><?php echo esc_html__('IndexNow (generic)', 'dr-slon-toolkit'); ?></option>
                    <option value="https://www.bing.com/indexnow" <?php selected($endpoint, 'https://www.bing.com/indexnow'); ?>>Bing</option>
                    <option value="https://yandex.com/indexnow" <?php selected($endpoint, 'https://yandex.com/indexnow'); ?>>Yandex</option>
                </select>
            </p>

            <p><strong><?php echo esc_html__('Post types for automatic submission', 'dr-slon-toolkit'); ?></strong></p>
            <?php foreach ($viewable_post_types as $post_type => $object) : ?>
                <label style="display:block;margin-bottom:4px;">
                    <input type="checkbox" name="dstk_settings[indexnow][post_types][]" value="<?php echo esc_attr($post_type); ?>" <?php checked(in_array($post_type, $selected_post_types, true)); ?>>
                    <?php echo esc_html($object->labels->singular_name); ?> (<code><?php echo esc_html($post_type); ?></code>)
                </label>
            <?php endforeach; ?>

            <?php if ($key !== '') : ?>
                <p class="description">
                    <?php echo esc_html__('The key file will be available at:', 'dr-slon-toolkit'); ?>
                    <code><?php echo esc_html(IndexNowModule::key_location_url($key)); ?></code>
                </p>
            <?php endif; ?>
        </fieldset>
        <?php
    }

    public function render_sitemap_section_description(): void
    {
        echo '<p>';
        echo esc_html__('The sitemap is served only when the module is on and the switch below is on. While The SEO Framework is active, Dr.Slon Toolkit stays out of the way so the site does not publish a duplicate sitemap.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_sitemap_fields(): void
    {
        $settings = Settings::all();
        $sitemap = isset($settings['sitemap']) && is_array($settings['sitemap']) ? $settings['sitemap'] : [];
        $enabled = ! empty($sitemap['enabled']);
        $selected_post_types = isset($sitemap['post_types']) && is_array($sitemap['post_types']) ? $sitemap['post_types'] : ['post', 'page'];
        $selected_taxonomies = isset($sitemap['taxonomies']) && is_array($sitemap['taxonomies']) ? $sitemap['taxonomies'] : ['category', 'post_tag'];
        $viewable_post_types = array_filter(
            get_post_types([], 'objects'),
            static fn ($object): bool => $object->name !== 'attachment' && is_post_type_viewable($object)
        );
        $public_taxonomies = array_filter(get_taxonomies([], 'objects'), 'is_taxonomy_viewable');
        ?>
        <fieldset>
            <input type="hidden" name="dstk_settings[sitemap][_submitted]" value="1">
            <p>
                <input type="hidden" name="dstk_settings[sitemap][enabled]" value="0">
                <label>
                    <input type="checkbox" name="dstk_settings[sitemap][enabled]" value="1" <?php checked($enabled); ?>>
                    <?php echo esc_html__('Serve the XML sitemap', 'dr-slon-toolkit'); ?>
                </label>
            </p>

            <p><strong><?php echo esc_html__('Post types in the sitemap', 'dr-slon-toolkit'); ?></strong></p>
            <?php foreach ($viewable_post_types as $post_type => $object) : ?>
                <label style="display:block;margin-bottom:4px;">
                    <input type="checkbox" name="dstk_settings[sitemap][post_types][]" value="<?php echo esc_attr($post_type); ?>" <?php checked(in_array($post_type, $selected_post_types, true)); ?>>
                    <?php echo esc_html($object->labels->singular_name); ?> (<code><?php echo esc_html($post_type); ?></code>)
                </label>
            <?php endforeach; ?>

            <p><strong><?php echo esc_html__('Taxonomies in the sitemap', 'dr-slon-toolkit'); ?></strong></p>
            <?php foreach ($public_taxonomies as $taxonomy => $object) : ?>
                <label style="display:block;margin-bottom:4px;">
                    <input type="checkbox" name="dstk_settings[sitemap][taxonomies][]" value="<?php echo esc_attr($taxonomy); ?>" <?php checked(in_array($taxonomy, $selected_taxonomies, true)); ?>>
                    <?php echo esc_html($object->labels->singular_name); ?> (<code><?php echo esc_html($taxonomy); ?></code>)
                </label>
            <?php endforeach; ?>

            <p class="description">
                <?php echo esc_html__('Entries that are not published, and entries with a password, are left out. The dstk_sitemap_is_noindex filter can exclude noindex entries. Routes: /sitemap.xml, /sitemap-pt-{post_type}.xml, /sitemap-tax-{taxonomy}.xml.', 'dr-slon-toolkit'); ?>
            </p>
        </fieldset>
        <?php
    }

    public function render_update_controls_section_description(): void
    {
        echo '<p>';
        echo esc_html__('The module controls automatic updates through native WordPress filters. Turning updates off completely raises the security risk.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_update_controls_fields(): void
    {
        if (! $this->can_manage_update_controls()) {
            echo '<p class="description">';
            echo esc_html__('Changing these options requires permission to update WordPress core.', 'dr-slon-toolkit');
            echo '</p>';
            return;
        }

        $settings = Settings::all();
        $update_controls = isset($settings['update_controls']) && is_array($settings['update_controls']) ? $settings['update_controls'] : [];
        $core_mode = isset($update_controls['core_mode']) ? (string) $update_controls['core_mode'] : 'minor';
        $plugins = ! array_key_exists('plugins', $update_controls) || ! empty($update_controls['plugins']);
        $themes = ! array_key_exists('themes', $update_controls) || ! empty($update_controls['themes']);
        $translations = ! array_key_exists('translations', $update_controls) || ! empty($update_controls['translations']);
        $email_notifications = ! array_key_exists('email_notifications', $update_controls) || ! empty($update_controls['email_notifications']);
        ?>
        <fieldset>
            <input type="hidden" name="dstk_settings[update_controls][_submitted]" value="1">
            <p>
                <label for="dstk-core-update-mode"><strong><?php echo esc_html__('WordPress core updates', 'dr-slon-toolkit'); ?></strong></label><br>
                <select id="dstk-core-update-mode" name="dstk_settings[update_controls][core_mode]">
                    <option value="all" <?php selected($core_mode, 'all'); ?>><?php echo esc_html__('All automatic updates (major and minor)', 'dr-slon-toolkit'); ?></option>
                    <option value="minor" <?php selected($core_mode, 'minor'); ?>><?php echo esc_html__('Minor only (recommended)', 'dr-slon-toolkit'); ?></option>
                    <option value="off" <?php selected($core_mode, 'off'); ?>><?php echo esc_html__('Turn off automatic core updates completely', 'dr-slon-toolkit'); ?></option>
                </select>
            </p>

            <p>
                <input type="hidden" name="dstk_settings[update_controls][plugins]" value="0">
                <label>
                    <input type="checkbox" name="dstk_settings[update_controls][plugins]" value="1" <?php checked($plugins); ?>>
                    <?php echo esc_html__('Enable automatic plugin updates', 'dr-slon-toolkit'); ?>
                </label>
                <br>
                <input type="hidden" name="dstk_settings[update_controls][themes]" value="0">
                <label>
                    <input type="checkbox" name="dstk_settings[update_controls][themes]" value="1" <?php checked($themes); ?>>
                    <?php echo esc_html__('Enable automatic theme updates', 'dr-slon-toolkit'); ?>
                </label>
                <br>
                <input type="hidden" name="dstk_settings[update_controls][translations]" value="0">
                <label>
                    <input type="checkbox" name="dstk_settings[update_controls][translations]" value="1" <?php checked($translations); ?>>
                    <?php echo esc_html__('Enable automatic translation updates', 'dr-slon-toolkit'); ?>
                </label>
                <br>
                <input type="hidden" name="dstk_settings[update_controls][email_notifications]" value="0">
                <label>
                    <input type="checkbox" name="dstk_settings[update_controls][email_notifications]" value="1" <?php checked($email_notifications); ?>>
                    <?php echo esc_html__('Email notices about automatic updates', 'dr-slon-toolkit'); ?>
                </label>
            </p>

            <p class="description">
                <?php echo esc_html__('Warning: turning automatic updates off completely can increase the security risk. Use that mode only if you already update by hand. Minor mode blocks major and development updates. A legacy “security” value is treated as minor.', 'dr-slon-toolkit'); ?>
            </p>
        </fieldset>
        <?php
    }

    public function render_yandex_captcha_section_description(): void
    {
        echo '<p>';
        echo esc_html__('The login form shows one widget: Yandex SmartCaptcha or the Google reCAPTCHA v2 “I’m not a robot” checkbox. The hidden login URL is covered too. Password reset and XML-RPC are not covered.', 'dr-slon-toolkit');
        echo '</p><p>';
        echo esc_html__('The Google script loads from google.com. If that network cannot reach Google, there is no token and the login form will not let anyone in. Keep Yandex for those sites.', 'dr-slon-toolkit');
        echo '</p><p>';
        echo esc_html__('If a token was sent and the captcha service did not answer, login is not blocked. Without a token, a correct password does not get through.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_yandex_captcha_fields(): void
    {
        $settings = Settings::all();
        $captcha = isset($settings['yandex_captcha']) && is_array($settings['yandex_captcha']) ? $settings['yandex_captcha'] : [];
        $provider = (string) ($captcha['provider'] ?? 'yandex');
        $client_key = (string) ($captcha['client_key'] ?? '');
        $has_server = (string) ($captcha['server_key'] ?? '') !== '';
        $google_site_key = (string) ($captcha['google_site_key'] ?? '');
        $has_google_secret = (string) ($captcha['google_secret_key'] ?? '') !== '';
        $language = (string) ($captcha['language'] ?? 'ru');

        if (! in_array($provider, ['yandex', 'google'], true)) {
            $provider = 'yandex';
        }
        ?>
        <fieldset>
            <p>
                <label for="dstk-captcha-provider"><strong><?php echo esc_html__('Provider', 'dr-slon-toolkit'); ?></strong></label><br>
                <select id="dstk-captcha-provider" name="dstk_settings[yandex_captcha][provider]">
                    <option value="yandex" <?php selected($provider, 'yandex'); ?>><?php echo esc_html__('Yandex SmartCaptcha', 'dr-slon-toolkit'); ?></option>
                    <option value="google" <?php selected($provider, 'google'); ?>><?php echo esc_html__('Google reCAPTCHA v2', 'dr-slon-toolkit'); ?></option>
                </select>
            </p>
            <p>
                <label for="dstk-yandex-hl"><strong><?php echo esc_html__('Widget language', 'dr-slon-toolkit'); ?></strong></label><br>
                <select id="dstk-yandex-hl" name="dstk_settings[yandex_captcha][language]">
                    <option value="ru" <?php selected($language, 'ru'); ?>><?php echo esc_html__('Russian', 'dr-slon-toolkit'); ?></option>
                    <option value="en" <?php selected($language, 'en'); ?>><?php echo esc_html__('English', 'dr-slon-toolkit'); ?></option>
                </select>
            </p>
            <p>
                <label for="dstk-yandex-client"><strong><?php echo esc_html__('Yandex client key', 'dr-slon-toolkit'); ?></strong></label><br>
                <input id="dstk-yandex-client" class="regular-text" type="text" name="dstk_settings[yandex_captcha][client_key]" value="<?php echo esc_attr($client_key); ?>" autocomplete="off">
            </p>
            <p>
                <label for="dstk-yandex-server"><strong><?php echo esc_html__('Yandex server key', 'dr-slon-toolkit'); ?></strong></label><br>
                <input id="dstk-yandex-server" class="regular-text" type="password" name="dstk_settings[yandex_captcha][server_key]" value="" autocomplete="new-password">
                <br>
                <span class="description"><?php echo esc_html($has_server ? __('The key is saved. Leave the field empty to keep it.', 'dr-slon-toolkit') : __('Paste the server key from the Yandex Cloud console.', 'dr-slon-toolkit')); ?></span>
            </p>
            <p>
                <label for="dstk-google-site"><strong><?php echo esc_html__('Google site key', 'dr-slon-toolkit'); ?></strong></label><br>
                <input id="dstk-google-site" class="regular-text" type="text" name="dstk_settings[yandex_captcha][google_site_key]" value="<?php echo esc_attr($google_site_key); ?>" autocomplete="off">
                <br>
                <span class="description"><?php echo esc_html__('A checkbox key, the former reCAPTCHA v2. A score key (v3) does not work here.', 'dr-slon-toolkit'); ?></span>
            </p>
            <p>
                <label for="dstk-google-secret"><strong><?php echo esc_html__('Google secret key', 'dr-slon-toolkit'); ?></strong></label><br>
                <input id="dstk-google-secret" class="regular-text" type="password" name="dstk_settings[yandex_captcha][google_secret_key]" value="" autocomplete="new-password">
                <br>
                <span class="description"><?php echo esc_html($has_google_secret ? __('The key is saved. Leave the field empty to keep it.', 'dr-slon-toolkit') : __('Paste the secret key from the same checkbox pair.', 'dr-slon-toolkit')); ?></span>
            </p>
        </fieldset>
        <?php
    }

    public function render_login_attempts_section_description(): void
    {
        echo '<p>';
        echo esc_html__('The counter is per IP. The store keeps a hash, not the raw address. After a lockout, login from that IP is rejected until the timer ends. Addresses on the allow list are not counted and are not blocked.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_login_attempts_fields(): void
    {
        $settings = Settings::all();
        $attempts = isset($settings['login_attempts']) && is_array($settings['login_attempts']) ? $settings['login_attempts'] : [];
        $store = get_option(LoginAttemptsModule::STORE_OPTION, []);
        $locked = 0;

        if (is_array($store)) {
            $now = time();

            foreach ($store as $entry) {
                if (is_array($entry) && (int) ($entry['locked_until'] ?? 0) > $now) {
                    ++$locked;
                }
            }
        }
        ?>
        <fieldset>
            <p>
                <label>
                    <?php echo esc_html__('Failed attempts before lockout', 'dr-slon-toolkit'); ?>
                    <input type="number" min="1" max="20" name="dstk_settings[login_attempts][max_attempts]" value="<?php echo esc_attr((string) (int) ($attempts['max_attempts'] ?? 5)); ?>">
                </label>
            </p>
            <p>
                <label>
                    <?php echo esc_html__('Counting window, minutes', 'dr-slon-toolkit'); ?>
                    <input type="number" min="1" max="1440" name="dstk_settings[login_attempts][window_minutes]" value="<?php echo esc_attr((string) (int) ($attempts['window_minutes'] ?? 15)); ?>">
                </label>
            </p>
            <p>
                <label>
                    <?php echo esc_html__('Lockout length, minutes', 'dr-slon-toolkit'); ?>
                    <input type="number" min="1" max="1440" name="dstk_settings[login_attempts][lockout_minutes]" value="<?php echo esc_attr((string) (int) ($attempts['lockout_minutes'] ?? 15)); ?>">
                </label>
            </p>
            <p>
                <label for="dstk-login-whitelist"><strong><?php echo esc_html__('IP allow list', 'dr-slon-toolkit'); ?></strong></label><br>
                <textarea id="dstk-login-whitelist" name="dstk_settings[login_attempts][whitelist]" rows="4" class="large-text code"><?php echo esc_textarea((string) ($attempts['whitelist'] ?? '')); ?></textarea>
                <br>
                <span class="description"><?php echo esc_html__('One IPv4 or IPv6 address per line. These addresses are not counted.', 'dr-slon-toolkit'); ?></span>
            </p>
            <p class="description">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: %d: number of locked IPs */
                        __('Addresses locked out now: %d. Clear them with the button under the settings form.', 'dr-slon-toolkit'),
                        $locked
                    )
                );
                ?>
            </p>
        </fieldset>
        <?php
    }

    public function render_redirects_section_description(): void
    {
        echo '<p>';
        echo esc_html__('Each rule is two addresses and a status code. The top row matches first: drag it by the handle or use the up and down arrows.', 'dr-slon-toolkit');
        echo '</p>';
    }

    public function render_redirects_fields(): void
    {
        $settings = Settings::all();
        $redirects = isset($settings['redirects']) && is_array($settings['redirects']) ? $settings['redirects'] : [];
        $rules = isset($redirects['rules']) && is_array($redirects['rules']) ? $redirects['rules'] : [];
        $display = $rules;

        if ($display === []) {
            $display = [
                ['from' => '', 'to' => '', 'status' => 301, 'enabled' => true],
            ];
        }
        ?>
        <fieldset class="dstk-redirects" data-max="100">
            <input type="hidden" name="dstk_settings[redirects][_submitted]" value="1">
            <input type="hidden" name="dstk_settings[redirects][editor]" value="1">
            <div class="dstk-redirects__head" aria-hidden="true">
                <span></span>
                <span><?php echo esc_html__('From', 'dr-slon-toolkit'); ?></span>
                <span><?php echo esc_html__('To', 'dr-slon-toolkit'); ?></span>
                <span><?php echo esc_html__('Code', 'dr-slon-toolkit'); ?></span>
                <span><?php echo esc_html__('On', 'dr-slon-toolkit'); ?></span>
                <span></span>
            </div>
            <div class="dstk-redirects__list">
                <?php foreach ($display as $index => $rule) : ?>
                    <?php $this->render_redirect_row((int) $index, is_array($rule) ? $rule : []); ?>
                <?php endforeach; ?>
            </div>
            <p class="dstk-redirects__meta">
                <button type="button" class="button dstk-redirects__add"><?php echo esc_html__('Add a rule', 'dr-slon-toolkit'); ?></button>
                <span class="description">
                    <?php echo esc_html__('In the list:', 'dr-slon-toolkit'); ?>
                    <span class="dstk-redirects__count"><?php echo esc_html((string) count($display)); ?></span>
                    <?php echo esc_html__('of 100.', 'dr-slon-toolkit'); ?>
                </span>
            </p>
            <p class="description"><?php echo esc_html__('An exact path is compared without case and without the query string. In From, * and ? turn the value into a pattern: one asterisk takes the rest of the URI. A disabled rule stays in the list and does not match. wp-admin, login, and REST are not intercepted.', 'dr-slon-toolkit'); ?></p>
            <details class="dstk-redirects__import">
                <summary><?php echo esc_html__('Add a batch', 'dr-slon-toolkit'); ?></summary>
                <textarea class="large-text code" rows="5" name="dstk_settings[redirects][import_text]" placeholder="/old/ -> /new/ | 302"></textarea>
                <p class="description"><?php echo esc_html__('Lines are appended to the list when you save. Format: /old -> /new or /old -> /new | 302. A comment starts with #.', 'dr-slon-toolkit'); ?></p>
            </details>
            <template id="dstk-redirect-template">
                <?php $this->render_redirect_row(0, ['from' => '', 'to' => '', 'status' => 301, 'enabled' => true]); ?>
            </template>
        </fieldset>
        <?php
    }

    /**
     * @param array<string, mixed> $rule
     */
    private function render_redirect_row(int $index, array $rule): void
    {
        $from = (string) ($rule['from'] ?? '');
        $to = (string) ($rule['to'] ?? '');
        $status = (int) ($rule['status'] ?? 301) === 302 ? 302 : 301;
        $enabled = ! array_key_exists('enabled', $rule) || ! empty($rule['enabled']);
        $base = 'dstk_settings[redirects][rows][' . $index . ']';
        ?>
        <div class="dstk-redirect-row">
            <button type="button" class="dstk-redirect-row__handle" aria-label="<?php echo esc_attr__('Drag the rule. The up and down arrows change the order.', 'dr-slon-toolkit'); ?>">
                <span class="dashicons dashicons-menu" aria-hidden="true"></span>
            </button>
            <label class="dstk-redirect-row__field">
                <span class="screen-reader-text"><?php echo esc_html__('From', 'dr-slon-toolkit'); ?></span>
                <input type="text" name="<?php echo esc_attr($base . '[from]'); ?>" value="<?php echo esc_attr($from); ?>" placeholder="/old/" spellcheck="false" autocomplete="off">
            </label>
            <label class="dstk-redirect-row__field">
                <span class="screen-reader-text"><?php echo esc_html__('To', 'dr-slon-toolkit'); ?></span>
                <input type="text" name="<?php echo esc_attr($base . '[to]'); ?>" value="<?php echo esc_attr($to); ?>" placeholder="/new/ or https://" spellcheck="false" autocomplete="off">
            </label>
            <label class="dstk-redirect-row__field dstk-redirect-row__field--code">
                <span class="screen-reader-text"><?php echo esc_html__('Code', 'dr-slon-toolkit'); ?></span>
                <select name="<?php echo esc_attr($base . '[status]'); ?>">
                    <option value="301" <?php selected($status, 301); ?>>301</option>
                    <option value="302" <?php selected($status, 302); ?>>302</option>
                </select>
            </label>
            <label class="dstk-redirect-row__toggle">
                <input type="hidden" name="<?php echo esc_attr($base . '[enabled]'); ?>" value="0">
                <input type="checkbox" name="<?php echo esc_attr($base . '[enabled]'); ?>" value="1" <?php checked($enabled); ?> aria-label="<?php echo esc_attr__('Rule enabled', 'dr-slon-toolkit'); ?>">
            </label>
            <button type="button" class="dstk-redirect-row__remove" aria-label="<?php echo esc_attr__('Delete rule', 'dr-slon-toolkit'); ?>">
                <span class="dashicons dashicons-trash" aria-hidden="true"></span>
            </button>
        </div>
        <?php
    }

    public function handle_clear_login_lockouts(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'dr-slon-toolkit'));
        }

        check_admin_referer('dstk_clear_login_lockouts', 'dstk_clear_login_lockouts_nonce');
        delete_option(LoginAttemptsModule::STORE_OPTION);

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
        exit;
    }

    private function render_lockout_clear_form(): void
    {
        if (! Settings::module_enabled('login_attempts')) {
            return;
        }
        ?>
        <hr>
        <h2><?php echo esc_html__('Clear login lockouts', 'dr-slon-toolkit'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('dstk_clear_login_lockouts', 'dstk_clear_login_lockouts_nonce'); ?>
            <input type="hidden" name="action" value="dstk_clear_login_lockouts">
            <?php submit_button(__('Clear all IP lockouts', 'dr-slon-toolkit'), 'secondary', 'submit', false); ?>
        </form>
        <?php
    }

    private function render_redirect_probe_form(): void
    {
        if (! Settings::module_enabled('redirects')) {
            return;
        }

        $code = isset($_GET['dstk_redirect_probe']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? sanitize_key((string) wp_unslash($_GET['dstk_redirect_probe'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';
        $from = isset($_GET['dstk_redirect_from']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? sanitize_text_field((string) wp_unslash($_GET['dstk_redirect_from'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';
        $to = isset($_GET['dstk_redirect_to']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? sanitize_text_field((string) wp_unslash($_GET['dstk_redirect_to'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';
        $status = isset($_GET['dstk_redirect_status']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? (int) sanitize_text_field(wp_unslash((string) $_GET['dstk_redirect_status'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : 0;
        $sample = isset($_GET['dstk_redirect_sample']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? sanitize_text_field((string) wp_unslash($_GET['dstk_redirect_sample'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';
        $notice = $this->redirect_probe_notice($code, $from, $to, $status);
        ?>
        <div class="dstk-tool-block">
            <h2><?php echo esc_html__('Redirect check', 'dr-slon-toolkit'); ?></h2>
            <p class="description"><?php echo esc_html__('This checks rules that are already saved. Save the list first, then check a path.', 'dr-slon-toolkit'); ?></p>
            <?php if ($notice !== null) : ?>
                <div class="notice notice-<?php echo esc_attr($notice['class']); ?> inline"><p><?php echo esc_html($notice['message']); ?></p></div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('dstk_redirect_probe', 'dstk_redirect_probe_nonce'); ?>
                <input type="hidden" name="action" value="dstk_redirect_probe">
                <input type="text" name="dstk_redirect_sample" class="regular-text code" value="<?php echo esc_attr($sample); ?>" placeholder="/old/ or /?client=42" spellcheck="false" autocomplete="off">
                <?php submit_button(__('Check an address', 'dr-slon-toolkit'), 'secondary', 'submit', false); ?>
            </form>
        </div>
        <?php
    }

    /**
     * @return array{class:string,message:string}|null
     */
    private function redirect_probe_notice(string $code, string $from, string $to, int $status): ?array
    {
        if ($code === 'matched') {
            return [
                'class'   => 'success',
                'message' => sprintf(
                    /* translators: 1: source path, 2: target URL, 3: HTTP status */
                    __('%1$s → %2$s, code %3$d.', 'dr-slon-toolkit'),
                    $from,
                    $to,
                    $status === 302 ? 302 : 301
                ),
            ];
        }

        if ($code === 'disabled') {
            return [
                'class'   => 'warning',
                'message' => sprintf(
                    /* translators: 1: source path, 2: target URL */
                    __('The rule %1$s → %2$s is off, so there is no redirect.', 'dr-slon-toolkit'),
                    $from,
                    $to
                ),
            ];
        }

        if ($code === 'none') {
            return [
                'class'   => 'info',
                'message' => __('The saved rules do not redirect this address.', 'dr-slon-toolkit'),
            ];
        }

        if ($code === 'blocked') {
            return [
                'class'   => 'error',
                'message' => __('This address is not intercepted: it is a reserved path or an invalid line.', 'dr-slon-toolkit'),
            ];
        }

        if ($code === 'empty') {
            return [
                'class'   => 'error',
                'message' => __('Enter a path, for example /old-page/ or /?client=42.', 'dr-slon-toolkit'),
            ];
        }

        return null;
    }

    public function handle_redirect_probe(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'dr-slon-toolkit'));
        }

        check_admin_referer('dstk_redirect_probe', 'dstk_redirect_probe_nonce');

        $sample = isset($_POST['dstk_redirect_sample'])
            ? sanitize_text_field(wp_unslash((string) $_POST['dstk_redirect_sample']))
            : '';

        if (strlen($sample) > 300) {
            $sample = substr($sample, 0, 300);
        }

        $result = (new RedirectManagerModule())->diagnose($sample);

        wp_safe_redirect(
            add_query_arg(
                [
                    'page'                  => self::PAGE_SLUG,
                    'dstk_redirect_probe'   => $result['code'],
                    'dstk_redirect_from'    => $result['from'],
                    'dstk_redirect_to'      => $result['to'],
                    'dstk_redirect_status'  => (string) $result['status'],
                    'dstk_redirect_sample'  => $sample,
                ],
                admin_url('admin.php')
            )
        );
        exit;
    }

    private function render_indexnow_manual_form(): void
    {
        if (! Settings::module_enabled('indexnow')) {
            return;
        }

        ?>
        <hr>
        <h2><?php echo esc_html__('Send a URL by hand', 'dr-slon-toolkit'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="dstk_indexnow_manual_submit">
            <?php wp_nonce_field('dstk_indexnow_manual_submit', 'dstk_indexnow_manual_nonce'); ?>
            <input type="url" name="dstk_indexnow_manual_url" class="regular-text" placeholder="<?php echo esc_attr(home_url('/sample-page/')); ?>" required>
            <?php submit_button(__('Submit the URL to IndexNow', 'dr-slon-toolkit'), 'secondary', 'submit', false); ?>
        </form>
        <?php
    }

    public function handle_indexnow_manual_submit(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'dr-slon-toolkit'));
        }

        check_admin_referer('dstk_indexnow_manual_submit', 'dstk_indexnow_manual_nonce');

        if (! Settings::module_enabled('indexnow')) {
            $result = [
                'success' => false,
                'message' => __('The IndexNow module is off.', 'dr-slon-toolkit'),
            ];
        } else {
            $url = isset($_POST['dstk_indexnow_manual_url'])
                ? esc_url_raw(wp_unslash((string) $_POST['dstk_indexnow_manual_url']), ['http', 'https'])
                : '';
            $module = new IndexNowModule();
            $result = $module->submit_manual_url($url);
        }

        $notice = ! empty($result['success']) ? 'success' : 'error';
        $message = isset($result['message']) ? (string) $result['message'] : __('Could not submit the URL.', 'dr-slon-toolkit');

        $redirect = add_query_arg(
            [
                'page'                  => 'dr-slon-toolkit',
                'dstk_indexnow_notice'  => $notice,
                'dstk_indexnow_message' => $message,
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect);
        exit;
    }

    public function render_page(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        // Read-only flash message populated by the nonce-protected admin-post handler.
        $notice_type = isset($_GET['dstk_indexnow_notice']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? sanitize_key((string) wp_unslash($_GET['dstk_indexnow_notice'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';
        $notice_message = isset($_GET['dstk_indexnow_message']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? sanitize_text_field((string) wp_unslash($_GET['dstk_indexnow_message'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';
        $translit_type = isset($_GET['dstk_translit_notice']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? sanitize_key((string) wp_unslash($_GET['dstk_translit_notice'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';
        $translit_message = isset($_GET['dstk_translit_message']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            ? sanitize_text_field((string) wp_unslash($_GET['dstk_translit_message'])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            : '';
        ?>
        <div class="wrap dstk-admin">
            <?php $this->render_admin_header('settings'); ?>
            <?php settings_errors(); ?>

            <?php if ($notice_message !== '' && in_array($notice_type, ['success', 'error'], true)) : ?>
                <div class="notice notice-<?php echo esc_attr($notice_type === 'success' ? 'success' : 'error'); ?>"><p><?php echo esc_html($notice_message); ?></p></div>
            <?php endif; ?>

            <?php if ($translit_message !== '' && in_array($translit_type, ['success', 'error'], true)) : ?>
                <div class="notice notice-<?php echo esc_attr($translit_type === 'success' ? 'success' : 'error'); ?>"><p><?php echo esc_html($translit_message); ?></p></div>
            <?php endif; ?>

            <main class="dstk-main-card">
                <div class="dstk-card-heading">
                    <div>
                        <span class="dstk-eyebrow"><?php echo esc_html__('Site configuration', 'dr-slon-toolkit'); ?></span>
                        <h2><?php echo esc_html__('Tools and rules', 'dr-slon-toolkit'); ?></h2>
                    </div>
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=' . self::HELP_PAGE_SLUG)); ?>"><?php echo esc_html__('Open help', 'dr-slon-toolkit'); ?></a>
                </div>

                <form class="dstk-settings-form" method="post" action="options.php">
                    <?php
                    settings_fields('dstk_settings_group');
                    do_settings_sections(self::PAGE_SLUG);
                    ?>
                    <div class="dstk-save-bar">
                        <span><?php echo esc_html__('Changes apply as soon as you save.', 'dr-slon-toolkit'); ?></span>
                        <?php submit_button(__('Save Changes', 'dr-slon-toolkit'), 'primary', 'submit', false); ?>
                    </div>
                </form>

                <?php $this->render_redirect_probe_form(); ?>
                <?php $this->render_transliteration_tool(); ?>
                <?php $this->render_indexnow_manual_form(); ?>
                <?php $this->render_lockout_clear_form(); ?>
            </main>

            <?php $this->info_panel->render(); ?>
        </div>
        <?php
    }

    public function render_help_page(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $queue_status = get_option('dstk_indexnow_queue_status', []);
        $queue_status = is_array($queue_status) ? $queue_status : [];
        ?>
        <div class="wrap dstk-admin">
            <?php $this->render_admin_header('help'); ?>

            <main class="dstk-help-layout">
                <section class="dstk-help-card dstk-help-card--wide">
                    <span class="dstk-eyebrow"><?php echo esc_html__('Quick start', 'dr-slon-toolkit'); ?></span>
                    <h2><?php echo esc_html__('A careful setup', 'dr-slon-toolkit'); ?></h2>
                    <ol class="dstk-steps">
                        <li><?php echo esc_html__('Turn on one module at a time and save the settings.', 'dr-slon-toolkit'); ?></li>
                        <li><?php echo esc_html__('Check the public page, the editor, and login in a separate private window.', 'dr-slon-toolkit'); ?></li>
                        <li><?php echo esc_html__('Back up the site before you limit the REST API or change the login URL.', 'dr-slon-toolkit'); ?></li>
                    </ol>
                </section>

                <section class="dstk-help-card">
                    <span class="dashicons dashicons-editor-spellcheck" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('URL transliteration', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('New slugs and file names are transliterated immediately. Cyrillic URLs that are already published can be converted with the button on the settings page, with a 301 from the old address.', 'dr-slon-toolkit'); ?></p>
                    <code>Главная страница → glavnaya-stranitsa</code>
                </section>

                <section class="dstk-help-card dstk-help-card--warning">
                    <span class="dashicons dashicons-admin-tools" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('Maintenance', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('The module closes the public site with a holding page. Guests, feeds, and anonymous REST get a 503 and noindex. An administrator sees the site, and the login page and wp-admin keep working. While the module is on, a warning stays on every admin screen.', 'dr-slon-toolkit'); ?></p>
                </section>

                <section class="dstk-help-card dstk-help-card--warning">
                    <span class="dashicons dashicons-lock" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('Hidden login', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('After you turn it on, check login, logout, and password reset in a private window. Reset Password and Recovery Mode intentionally keep the native WordPress endpoint.', 'dr-slon-toolkit'); ?></p>
                    <p><strong><?php echo esc_html__('Emergency switch in wp-config.php:', 'dr-slon-toolkit'); ?></strong></p>
                    <code>define('KRV_DSTK_DISABLE_HIDE_LOGIN', true);</code>
                </section>

                <section class="dstk-help-card">
                    <span class="dashicons dashicons-megaphone" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('IndexNow and TSF', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('Automatic notices run through WP-Cron and do not delay saving an entry. While The SEO Framework is active, a URL with noindex or a different canonical is not sent.', 'dr-slon-toolkit'); ?></p>
                    <p class="dstk-status-line">
                        <span><?php echo esc_html__('In the queue:', 'dr-slon-toolkit'); ?></span>
                        <strong><?php echo esc_html((string) (int) ($queue_status['queued'] ?? 0)); ?></strong>
                    </p>
                </section>

                <section class="dstk-help-card">
                    <span class="dashicons dashicons-networking" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('XML Sitemap', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('The sitemap supports pagination, HTTP caching, and subdirectories. If The SEO Framework is detected, the toolkit sitemap turns off and does not duplicate the SEO plugin.', 'dr-slon-toolkit'); ?></p>
                    <code><?php echo esc_html(home_url('/sitemap.xml')); ?></code>
                </section>

                <section class="dstk-help-card dstk-help-card--warning">
                    <span class="dashicons dashicons-rest-api" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('REST API Control', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('In allow-list mode, public REST content (posts, pages, media) is closed to guests. The editor works after login. Check Gutenberg and your integrations first.', 'dr-slon-toolkit'); ?></p>
                </section>

                <section class="dstk-help-card">
                    <span class="dashicons dashicons-format-aside" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('AI Agents', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('The module serves UTF-8 documents at /ai.txt, /llms.txt, /llms-full.txt, and /agents.md. The pulse feed at /feed/ai-pulse.md is off by default. If another plugin already claimed llms.txt, the last registered rule wins. After you turn this on, flush the permalinks.', 'dr-slon-toolkit'); ?></p>
                    <code><?php echo esc_html(home_url('/llms.txt')); ?></code>
                </section>

                <section class="dstk-help-card">
                    <span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('Login captcha', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('One widget on the login form, including the hidden slug: Yandex SmartCaptcha or the Google reCAPTCHA v2 checkbox. The widget fits the wp-login width. If the service did not answer a token that was already sent, login is not blocked. Without a token, a correct password does not get through. XML-RPC and password reset are not covered by the captcha.', 'dr-slon-toolkit'); ?></p>
                </section>

                <section class="dstk-help-card dstk-help-card--warning">
                    <span class="dashicons dashicons-shield" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('Login Attempts', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('After a series of wrong passwords, the IP is locked for the time you set. A hash of the address is stored. You can clear lockouts with the button on the settings page.', 'dr-slon-toolkit'); ?></p>
                </section>

                <section class="dstk-help-card">
                    <span class="dashicons dashicons-randomize" aria-hidden="true"></span>
                    <h2><?php echo esc_html__('Redirect Manager', 'dr-slon-toolkit'); ?></h2>
                    <p><?php echo esc_html__('A list of two fields: from and to. Row order is the priority, and you can drag it. A rule can be turned off without deleting it. Under the list you can check a saved address. It does not touch wp-admin, login, or REST.', 'dr-slon-toolkit'); ?></p>
                </section>

                <?php if (! Distribution::is_wordpress_org()) : ?>
                    <section class="dstk-help-card">
                        <span class="dashicons dashicons-update" aria-hidden="true"></span>
                        <h2><?php echo esc_html__('Updates from GitHub', 'dr-slon-toolkit'); ?></h2>
                        <p><?php echo esc_html__('WordPress checks the official GitHub Release and installs only the ready ZIP asset (dr-slon-toolkit-x.y.z.zip). Source archives from the Code button are not used. The checksum and package structure are checked before files are replaced.', 'dr-slon-toolkit'); ?></p>
                        <p><?php echo esc_html__('Moving up from 0.8.2 takes one manual install. Later releases show up in the standard WordPress updates screen.', 'dr-slon-toolkit'); ?></p>
                    </section>
                <?php endif; ?>
            </main>

            <?php $this->info_panel->render(); ?>
        </div>
        <?php
    }

    public function render_admin_header(string $current): void
    {
        $settings = Settings::all();
        $modules = isset($settings['modules']) && is_array($settings['modules']) ? $settings['modules'] : [];
        $active_modules = count(array_filter($modules));
        $tsf_active = (new SeoFrameworkDetector())->is_active();
        ?>
        <header class="dstk-hero">
            <div class="dstk-hero__content">
                <span class="dstk-eyebrow"><?php echo esc_html__('WordPress operations toolkit', 'dr-slon-toolkit'); ?></span>
                <h1><?php echo esc_html__('Dr.Slon Toolkit', 'dr-slon-toolkit'); ?></h1>
                <p><?php echo esc_html__('Practical tools for maintaining, indexing, and protecting client sites.', 'dr-slon-toolkit'); ?></p>
            </div>
            <div class="dstk-hero__metrics" aria-label="<?php echo esc_attr__('Plugin status', 'dr-slon-toolkit'); ?>">
                <span><strong><?php echo esc_html((string) $active_modules); ?></strong> <?php echo esc_html__('modules on', 'dr-slon-toolkit'); ?></span>
                <span><strong><?php echo esc_html('v' . DSTK_VERSION); ?></strong> <?php echo esc_html(Distribution::is_wordpress_org() ? __('WordPress.org', 'dr-slon-toolkit') : __('GitHub Releases', 'dr-slon-toolkit')); ?></span>
                <span class="<?php echo $tsf_active ? 'is-positive' : ''; ?>"><strong>TSF</strong> <?php echo esc_html($tsf_active ? __('compatibility on', 'dr-slon-toolkit') : __('not detected', 'dr-slon-toolkit')); ?></span>
            </div>
            <nav class="dstk-tabs" aria-label="<?php echo esc_attr__('Dr.Slon Toolkit sections', 'dr-slon-toolkit'); ?>">
                <a class="<?php echo $current === 'settings' ? 'is-current' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE_SLUG)); ?>"><?php echo esc_html__('Settings', 'dr-slon-toolkit'); ?></a>
                <a class="<?php echo $current === 'ai' ? 'is-current' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=' . self::AI_PAGE_SLUG)); ?>"><?php echo esc_html__('AI Agents', 'dr-slon-toolkit'); ?></a>
                <a class="<?php echo $current === 'help' ? 'is-current' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=' . self::HELP_PAGE_SLUG)); ?>"><?php echo esc_html__('Help', 'dr-slon-toolkit'); ?></a>
            </nav>
        </header>
        <?php
    }

    private function render_transliteration_tool(): void
    {
        $preview = (new ExistingSlugRewriter())->preview(12);
        $items = $preview['items'];
        $batch = (int) $preview['batch'];
        $has_more = ! empty($preview['has_more']);
        $module_on = Settings::module_enabled('transliteration');
        $redirects = (new ExistingSlugRewriter())->saved_redirects();
        ?>
        <section class="dstk-tool-block">
            <hr>
            <h2><?php echo esc_html__('Existing Cyrillic URLs', 'dr-slon-toolkit'); ?></h2>
            <p class="description">
                <?php echo esc_html__('The module transliterates only new slugs by itself. This button walks posts, pages, and categories that existed before the plugin was turned on, and makes Latin permalinks.', 'dr-slon-toolkit'); ?>
            </p>

            <?php if (! $module_on) : ?>
                <p class="description"><?php echo esc_html__('The Transliteration module is off right now: new items can get Cyrillic URLs again. Turn it on if you want that closed for good.', 'dr-slon-toolkit'); ?></p>
            <?php endif; ?>

            <?php if ($batch === 0) : ?>
                <p class="dstk-tool-empty"><?php echo esc_html__('No Cyrillic slugs are left. New titles stay in Latin while the module is on.', 'dr-slon-toolkit'); ?></p>
                <?php if ($redirects !== []) : ?>
                    <p class="description">
                        <?php
                        echo esc_html(
                            sprintf(
                                /* translators: %d: number of stored 301 redirects */
                                __('Redirects saved from old addresses: %d.', 'dr-slon-toolkit'),
                                count($redirects)
                            )
                        );
                        ?>
                    </p>
                <?php endif; ?>
            <?php else : ?>
                <p>
                    <strong>
                        <?php
                        echo esc_html(
                            sprintf(
                                /* translators: %d: number of slugs in this batch */
                                __('To convert in this batch: %d.', 'dr-slon-toolkit'),
                                $batch
                            )
                        );
                        ?>
                    </strong>
                    <?php if ($has_more) : ?>
                        <?php echo esc_html__('There is more. After this batch, run the conversion again.', 'dr-slon-toolkit'); ?>
                    <?php endif; ?>
                </p>
                <table class="widefat striped dstk-translit-table">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__('Type', 'dr-slon-toolkit'); ?></th>
                            <th><?php echo esc_html__('Name', 'dr-slon-toolkit'); ?></th>
                            <th><?php echo esc_html__('Now', 'dr-slon-toolkit'); ?></th>
                            <th><?php echo esc_html__('Will become', 'dr-slon-toolkit'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item) : ?>
                            <tr>
                                <td><?php echo esc_html(($item['kind'] ?? '') === 'term' ? (string) ($item['taxonomy'] ?? 'term') : (string) ($item['type'] ?? 'post')); ?></td>
                                <td><?php echo esc_html((string) ($item['title'] ?? '')); ?></td>
                                <td><code><?php echo esc_html((string) ($item['old_slug'] ?? '')); ?></code></td>
                                <td><code><?php echo esc_html((string) ($item['new_slug'] ?? '')); ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($batch > count($items)) : ?>
                    <p class="description">
                        <?php
                        echo esc_html(
                            sprintf(
                                /* translators: %d: remaining items not shown in the table */
                                __('The table shows the first entries. This batch has %d more.', 'dr-slon-toolkit'),
                                $batch - count($items)
                            )
                        );
                        ?>
                    </p>
                <?php endif; ?>

                <form class="dstk-tool-actions" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('dstk_transliterate_existing', 'dstk_transliterate_existing_nonce'); ?>
                    <input type="hidden" name="action" value="dstk_transliterate_existing">
                    <label>
                        <input type="checkbox" name="dstk_translit_redirects" value="1" checked>
                        <?php echo esc_html__('Add a 301 from the old addresses to the new ones', 'dr-slon-toolkit'); ?>
                    </label>
                    <label>
                        <input type="checkbox" name="dstk_translit_confirm" value="1">
                        <?php echo esc_html__('I understand that the permalinks will change', 'dr-slon-toolkit'); ?>
                    </label>
                    <?php submit_button(__('Convert existing URLs', 'dr-slon-toolkit'), 'secondary', 'submit', false); ?>
                </form>
            <?php endif; ?>
        </section>
        <?php
    }

    public function handle_transliterate_existing(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to perform this action.', 'dr-slon-toolkit'));
        }

        check_admin_referer('dstk_transliterate_existing', 'dstk_transliterate_existing_nonce');

        $confirmed = isset($_POST['dstk_translit_confirm']) && (string) wp_unslash($_POST['dstk_translit_confirm']) === '1'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared to literal "1".

        if (! $confirmed) {
            $this->redirect_transliteration_notice(
                'error',
                __('Check the confirmation before you change permalinks.', 'dr-slon-toolkit')
            );
        }

        $add_redirects = isset($_POST['dstk_translit_redirects']) && (string) wp_unslash($_POST['dstk_translit_redirects']) === '1'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared to literal "1".
        $result = (new ExistingSlugRewriter())->apply($add_redirects);

        if ((int) $result['updated'] === 0) {
            $this->redirect_transliteration_notice(
                'success',
                __('No Cyrillic slugs were found, so there is nothing to convert.', 'dr-slon-toolkit')
            );
        }

        $message = sprintf(
            /* translators: 1: updated slugs, 2: stored redirects */
            __('Slugs converted: %1$d. Redirects added: %2$d.', 'dr-slon-toolkit'),
            (int) $result['updated'],
            (int) $result['redirects_added']
        );

        if (! empty($result['has_more'])) {
            $message .= ' ' . __('Some entries are still left. Run the conversion again.', 'dr-slon-toolkit');
        }

        $this->redirect_transliteration_notice('success', $message);
    }

    private function redirect_transliteration_notice(string $type, string $message): void
    {
        $redirect = add_query_arg(
            [
                'page'                   => self::PAGE_SLUG,
                'dstk_translit_notice'   => $type,
                'dstk_translit_message'  => $message,
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect);
        exit;
    }

    private function can_manage_update_controls(): bool
    {
        return current_user_can('manage_options') && current_user_can(self::UPDATE_CONTROLS_CAPABILITY);
    }
}
