<p align="center">
  <img src="./assets/readme/hero.svg" width="100%" alt="Dr.Slon Toolkit 0.16.2 — модульный плагин WordPress. На входе Яндекс SmartCaptcha или Google reCAPTCHA v2. ZIP из GitHub Releases, без Composer.">
</p>

Модульный плагин для клиентских WordPress-сайтов: скрытый вход, REST, IndexNow, sitemap, транслитерация уже существующих URL, капча на входе (Яндекс или Google). На сервере клиента Composer не нужен.

**[Скачать dr-slon-toolkit-0.16.2.zip](https://github.com/A-Krivoshen/dr-slon-toolkit/releases/latest)** · не кнопку **Code → Download ZIP**

Интерфейс следует языку WordPress: в коде строки английские, в ZIP из GitHub Releases в комплекте русский перевод для `ru_RU`. В каталог WordPress.org уходит отдельный архив `dr-slon-toolkit-x.y.z-wporg.zip` без обновлятора GitHub и без файлов перевода (их раздаёт translate.wordpress.org). Сайты, которые уже стоят из GitHub Releases, обновляются по-прежнему оттуда.

Новости: 0.16.2 — правки по ревью каталога WordPress.org, Update Controls стал отдельным плагином [Dr.Slon Update Controls](https://github.com/A-Krivoshen/dr-slon-update-controls). 0.16.1 — правки для проверки каталога. Английский интерфейс пришёл в 0.16.0. [0.15.0 в блоге](https://krivoshein.site/dr-slon-toolkit-0-15-0-google-recaptcha/) · [0.14.0](https://krivoshein.site/dr-slon-toolkit-0-14-0-rekonstruktsiya/) · [0.13.1](https://krivoshein.site/dr-slon-toolkit-0-13-1-belyy-spisok-ip/) · [0.13.0](https://krivoshein.site/dr-slon-toolkit-0-13-0-spisok-redirektov/)

Карточка проекта: [Dr.Slon Toolkit](https://krivoshein.site/project/dr-slon-toolkit-modulnyy-plagin-dlya-obsluzhivaniya-klientskih-saytov/)

## Установка

1. Откройте [Releases](https://github.com/A-Krivoshen/dr-slon-toolkit/releases/latest).
2. Скачайте **`dr-slon-toolkit-x.y.z.zip`** (asset релиза, не Source code).
3. В WordPress: **Плагины → Добавить новый → Загрузить плагин**.
4. Активируйте и настройте меню **Dr.Slon Toolkit**.

WordPress 6.6+, PHP 8.1+.

С `0.9.0` обновления приходят из GitHub Releases: только ZIP-asset `dr-slon-toolkit-<version>.zip`, с проверкой SHA-256, размера, версии и структуры. Source archives GitHub не используются. Переход с `0.8.2` — один раз вручную этот ZIP.

## Что умеет

<p align="center">
  <img src="./assets/readme/modules.svg" width="100%" alt="Модули Dr.Slon Toolkit, включая реконструкцию: доступ, индексация и обслуживание сайта. Каждый включается отдельно.">
</p>

| Модуль | Что делает |
| --- | --- |
| **Скрытый вход** | 404 на прямой `wp-login.php` (кроме reset/recovery). Вход по slug, например `/my-login/`. Аварийно: `define('KRV_DSTK_DISABLE_HIDE_LOGIN', true);` в `wp-config.php`. |
| **Капча на входе** | Один виджет на форме входа, в том числе на скрытом slug: Яндекс SmartCaptcha или Google reCAPTCHA v2 (галочка). Кнопка «Войти» остаётся в форме. Отказ не затирается проверкой пароля. Не трогает reset password и XML-RPC. |
| **Login Attempts** | Блокирует IP после серии неверных паролей. Верный пароль блокировку не снимает. В опции хранится хеш, не сырой адрес. |
| **REST API Control** | Всем / только авторизованным / whitelist. Системный allowlist WordPress нельзя выключить. |
| **IndexNow** | Ручная и автоматическая отправка URL через очередь WP-Cron. Ключ `/<key>.txt` без файла на диске. Учитывает noindex/canonical The SEO Framework. |
| **Sitemap** | `/sitemap.xml` с пагинацией, кешем и `lastmod`. Если TSF отдаёт свою карту — toolkit не дублирует. |
| **AI Agents** | `/ai.txt`, `/llms.txt`, `/llms-full.txt`, `/agents.md`. Pulse выключен по умолчанию. |
| **Redirect Manager** | Список 301/302: откуда, куда, порядок перетаскиванием, выключатель строки. Не перехватывает wp-admin, login и REST. |
| **Транслитерация** | Русские slug и имена новых файлов. Уже опубликованные кириллические URL можно перевести кнопкой, со 301. |
| **Комментарии** | Глобально закрывает комментарии, пинги, REST и UI. |
| **Очистка** | Emoji, wp-embed, XML-RPC, лишние теги `<head>`. |
| ~~Update Controls~~ | С 0.16.2 отдельный плагин [Dr.Slon Update Controls](https://github.com/A-Krivoshen/dr-slon-update-controls). |
| **Реконструкция** | Заглушка для гостей: ответ 503 и noindex. Администратор видит сайт, вход и wp-admin открыты. |

Страница настроек нативная. Карточки поддержки локальные, без удалённого JavaScript.

## AI Agents

<p align="center">
  <img src="./assets/readme/ai-surface.svg" width="100%" alt="Порядок документов для ИИ-агентов: /ai.txt, /llms.txt, /llms-full.txt, /agents.md. Pulse-лента выключена по умолчанию.">
</p>

Модуль по умолчанию выключен. После включения:

| URL | По умолчанию |
| --- | --- |
| `/ai.txt` | вкл |
| `/llms.txt` | вкл |
| `/llms-full.txt` | вкл |
| `/agents.md` | вкл |
| `/feed/ai-pulse.md` | выкл |

Документы собираются на лету, UTF-8 без BOM. Можно оставить только llms без pulse. Гибрид: автоиз WordPress + ручные поля (кто/что, контакты, факты, политика). Вкладка **AI Agents**: статус, превью URL, сброс кеша.

Если активен The SEO Framework, sitemap toolkit не дублирует его карту. IndexNow и AI Agents учитывают noindex и внешний canonical.

## Разработка

Composer нужен только разработчику.

```bash
composer install
composer check
```

Runtime-зависимостей нет: релизный ZIP несёт production `vendor/autoload.php`, исходное дерево — встроенный PSR-4 loader для `src/`.

```bash
composer build-release
```

Скрипт собирает `dist/dr-slon-toolkit-<version>.zip` с корнем `dr-slon-toolkit/`. В архиве: `src/`, `assets/admin/`, production autoload, главный файл, uninstall, readme, license. Нет `.git`, тестов, `composer.json` и документации разработки.

Публикация: версии в `dr-slon-toolkit.php` и `Stable tag` в `readme.txt` совпадают, пуш в `main`, тег `vX.Y.Z`. Workflow `.github/workflows/release.yml` собирает ZIP и создаёт GitHub Release.

## Лицензия

GPL-2.0-or-later — [LICENSE](LICENSE).
