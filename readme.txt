=== Dr.Slon Toolkit ===
Contributors: alekseyweb
Tags: toolkit, maintenance, security, transliteration, indexnow
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.16.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modular tools for client WordPress sites: hidden login, captcha, IndexNow, sitemap, redirects, and maintenance.

== Description ==

Dr.Slon Toolkit is a modular plugin for everyday work on client WordPress sites. Each module is off until you turn it on.

The admin interface follows the WordPress language. English is the source language. Translations come from translate.wordpress.org.

Included modules:

* Hidden login, with an emergency constant in wp-config.php
* Login captcha: Yandex SmartCaptcha or the Google reCAPTCHA v2 checkbox, one at a time
* Login Attempts, with an IP allow list
* REST API Control
* IndexNow
* XML sitemap, skipped when The SEO Framework already serves one
* URL transliteration, including a one-time conversion of existing Cyrillic slugs
* Disable comments
* Cleanup of emoji, embeds, XML-RPC, and selected head tags
* Maintenance: a holding page, HTTP 503, and noindex for visitors
* AI Agents documents at /ai.txt, /llms.txt, /llms-full.txt, and /agents.md
* Redirect Manager for exact 301/302 rules

The SEO Framework stays in charge of its own title, description, canonical, schema, robots, and sitemap. When it is active, the toolkit sitemap does not run, and IndexNow and AI Agents honor noindex and an external canonical.

== External services ==

The plugin does not contact any server on its own. Each service below is used only after an administrator turns on the module and fills in its settings. No data is sent to the plugin author.

= IndexNow (IndexNow.org, Microsoft Bing, Yandex) =

The IndexNow module tells search engines that a public URL was published, updated, or removed, so they can recrawl it sooner.

* What is sent: the site host name, the IndexNow key, the public URL of the key file on your site, and the public URL of the changed post or page. No visitor or user data is sent.
* When: after a public entry of a selected post type is published, updated, unpublished, or deleted, and when an administrator submits a URL by hand on the settings screen. Noindex URLs are skipped.
* Where: one endpoint that the administrator picks: https://api.indexnow.org/indexnow (shared with the search engines that support IndexNow), https://www.bing.com/indexnow, or https://yandex.com/indexnow.
* IndexNow.org (sponsored by Microsoft, Yandex, and Seznam.cz): terms and privacy https://www.indexnow.org/terms, documentation https://www.indexnow.org/documentation.
* Microsoft Bing: terms https://www.microsoft.com/en-us/servicesagreement, privacy https://www.microsoft.com/en-us/privacy/privacystatement.
* Yandex: terms https://yandex.com/legal/webmaster_termsofuse/, privacy https://yandex.com/legal/confidential/.

= Yandex SmartCaptcha (Yandex Cloud) =

The Login captcha module can use Yandex SmartCaptcha to stop bots on the WordPress login form.

* What is sent: when the login form opens, the visitor's browser loads https://smartcaptcha.cloud.yandex.ru/captcha.js with the site key, and Yandex receives the usual browser data (IP address, user agent, interaction with the widget). When the form is submitted, the site sends the captcha token, the secret server key, and the visitor's IP address to https://smartcaptcha.cloud.yandex.ru/validate.
* When: only on the login form, only while the module is on and Yandex is the chosen provider.
* Terms of use: https://yandex.com/legal/cloud_terms_smartcaptcha/
* Data processing notice: https://yandex.com/legal/smartcaptcha_notice/
* Privacy policy: https://yandex.com/legal/confidential/

= Google reCAPTCHA v2 (Google) =

The Login captcha module can use the Google reCAPTCHA v2 checkbox instead of Yandex.

* What is sent: when the login form opens, the visitor's browser loads https://www.google.com/recaptcha/api.js with the site key, and Google receives the usual browser data (IP address, user agent, cookies, interaction with the widget). When the form is submitted, the site sends the captcha token, the secret server key, and the visitor's IP address to https://www.google.com/recaptcha/api/siteverify.
* When: only on the login form, only while the module is on and Google is the chosen provider.
* Terms of service: https://policies.google.com/terms
* Privacy policy: https://policies.google.com/privacy

= Data stored on your site =

Login Attempts stores a hash of the IP address after failed logins, only to lock that address for the time you set. The data stays in your database and is removed when the plugin is uninstalled.

== Installation ==

1. In WordPress open Plugins, Add New, and search for Dr.Slon Toolkit. You can also upload the plugin ZIP.
2. Activate the plugin.
3. Open the Dr.Slon Toolkit menu and turn on one module at a time.

WordPress 6.6 or newer and PHP 8.1 or newer are required. Composer is not required on the site.

== Frequently Asked Questions ==

= How do I switch the admin language? =

Set the site language, or the user's admin language, in WordPress. English is the default. Other languages are delivered by translate.wordpress.org.

= The SEO Framework is already installed. What happens? =

The toolkit does not replace TSF titles, descriptions, canonicals, schema, or robots. Its sitemap stays off while TSF serves a sitemap. IndexNow and AI Agents skip URLs that TSF marks noindex or points at another canonical.

= I cannot find wp-login.php. =

Hidden login answers direct requests for wp-login.php with a 404, except password reset and recovery mode. Add this line to wp-config.php and load any admin URL:

`define('KRV_DSTK_DISABLE_HIDE_LOGIN', true);`

Then change the slug or turn the module off.

= Does the captcha cover password reset and XML-RPC? =

No. The widget is on the login form only, including a hidden login URL. Password reset and XML-RPC stay as WordPress ships them.

= Why is the developer link missing from the holding page? =

The link is off until you check "Show a link to the developer on the holding page".

== Changelog ==

= 0.16.2 =
* Update Controls moved out of the toolkit into a separate plugin, Dr.Slon Update Controls. The toolkit no longer changes WordPress auto-update behavior.
* Translations are no longer bundled. The plugin uses translate.wordpress.org and does not call load_plugin_textdomain().
* The readme documents every external service: what is sent, when, and links to terms and privacy policies.
* Hidden login loads the stock login screen with require_once.
* Informational notices (sitemap and captcha setup) appear only on Dr.Slon Toolkit screens.

= 0.16.1 =
* Directory check fixes: translation comments, stock maintenance text, captcha script versions, and the one-time slug query.
* The WordPress.org package does not include the Composer vendor directory. The plugin loads its own classes.
* The contributor is alekseyweb. "Tested up to" is declared only in readme.txt.

= 0.16.0 =
* The admin interface source language is English. Russian is bundled and follows the WordPress language.
* The WordPress.org package has no GitHub updater and no Update URI. Copies installed from GitHub Releases still update from GitHub.
* The maintenance holding page shows the developer link only after you opt in. An update from 0.15.0 keeps the link.
* Tested up to WordPress 7.1.

= 0.15.0 =
* The login form can use Yandex SmartCaptcha or the Google reCAPTCHA v2 checkbox. Only one provider runs at a time.
* An already enabled module stays on Yandex and keeps its keys. An empty Google secret field does not erase the saved secret.
* A score key (the former v3) is not accepted. Password reset and XML-RPC stay without captcha.

= 0.14.0 =
* Maintenance closes the public site with a holding page, HTTP 503, Retry-After, and noindex. An administrator still sees the site. Login and wp-admin stay open.
* The holding page can show the plugin version and a developer link. While the module is on, the admin shows a warning.
* IndexNow does not submit URLs while the site is closed.

= 0.13.1 =
* Login Attempts: an IP allow list. Those addresses are not counted and are not locked.
* The SEO Framework notice is shown only on Dr.Slon Toolkit screens.

= 0.13.0 =
* Redirect Manager: a row for from, to, 301/302, and a per-rule switch. Drag to reorder, and check a saved address.
* Bulk paste still accepts lines such as /old -> /new | 302.

= 0.12.2 =
* A captcha failure is no longer cleared by a correct password. The rejection stays after the WordPress password check.
* An IP lockout is not cleared by a correct password either.

= 0.12.1 =
* The Log In button stays inside the form when Yandex SmartCaptcha is on.

= 0.12.0 =
* Yandex SmartCaptcha is part of the WordPress login form.
* Existing Cyrillic URLs can be converted in bulk, with a 301 from the old address.

= 0.11.0 =
* Yandex SmartCaptcha on the login form.
* Login Attempts locks an IP after wrong passwords.
* Redirect Manager stores exact 301 and 302 redirects.

= 0.10.0 =
* AI Agents serves UTF-8 documents for agents without writing files to disk. The pulse feed is optional.
* Shared indexability rules for the sitemap, IndexNow, and AI Agents, with a fail-open TSF mode.
* An AI Agents admin screen.

= 0.9.1 =
* Hidden login no longer accepts a bypass through dstk_custom_login=1.
* REST API Control keeps editor routes for logged-in users and checks the allow-list capability.
* Update Controls maps a legacy security value to minor. The security mode is gone from the UI.

= 0.9.0 =
* Fixes for settings, transliteration, hidden login, and Update Controls.
* IndexNow uses an async queue with retries and The SEO Framework integration.
* The sitemap gained pagination, caching, pages, and subdirectory support.
* Release archive checks, the admin UI, help, unit tests, and coding standards.

= 0.8.0 =
* First Update Controls module: core mode, and separate switches for plugins, themes, translations, and email notices.

= 0.7.0 =
* First sitemap module. It stays off when The SEO Framework serves the sitemap.

= 0.6.0 =
* First IndexNow module, including a public key URL that does not write a file to disk.

= 0.5.0 =
* REST API Control keeps a built-in system allow list that settings can only extend.

= 0.3.0 =
* REST API Control with open, logged-in, and allow-list modes.

= 0.2.0 =
* First usable release: hidden login, transliteration, disable comments, cleanup, and a The SEO Framework compatibility notice.

== Upgrade Notice ==

= 0.16.2 =
Update Controls is no longer part of the toolkit. Install the separate Dr.Slon Update Controls plugin if you used it.

= 0.16.0 =
English is now the source language of the admin. Russian sites keep Russian through the bundled translation. The developer link on the holding page is opt-in for new installs.
