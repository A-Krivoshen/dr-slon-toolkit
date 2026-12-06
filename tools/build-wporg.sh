#!/usr/bin/env bash
# Build the WordPress.org submission ZIP.
# It is the GitHub release package without Update URI, without the GitHub updater,
# and without bundled translations (WordPress.org serves them from translate.wordpress.org).
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_SLUG="dr-slon-toolkit"
BUILD_DIR="$ROOT_DIR/build"
DIST_DIR="${DSTK_DIST_DIR:-$ROOT_DIR/dist}"
SOURCE_STAGE="$BUILD_DIR/$PLUGIN_SLUG"
STAGE_DIR="$BUILD_DIR/${PLUGIN_SLUG}-wporg"
VERIFY_SCRIPT="$ROOT_DIR/tools/verify-release.php"

if [[ "${DSTK_SKIP_RELEASE_BUILD:-}" != "1" ]]; then
  bash "$ROOT_DIR/tools/build-release.sh"
fi

if [[ ! -f "$SOURCE_STAGE/dr-slon-toolkit.php" ]]; then
  echo "Нет staging-каталога. Сначала запустите tools/build-release.sh." >&2
  exit 1
fi

VERSION="$(php "$VERIFY_SCRIPT" --source "$ROOT_DIR")"
ZIP_NAME="${PLUGIN_SLUG}-${VERSION}-wporg.zip"
ZIP_PATH="$DIST_DIR/$ZIP_NAME"

echo "==> Копирование staging в пакет WordPress.org"
rm -rf "$STAGE_DIR" "$ZIP_PATH"
mkdir -p "$DIST_DIR"
cp -a "$SOURCE_STAGE" "$STAGE_DIR"

php -r '
$path = $argv[1];
$text = file_get_contents($path);
if (! is_string($text)) {
    fwrite(STDERR, "Unable to read the plugin file.\n");
    exit(1);
}
$text = preg_replace("/\r?\n \* Update URI: https:\/\/github\.com\/A-Krivoshen\/dr-slon-toolkit/", "", $text, 1, $removed);
if ($removed !== 1) {
    fwrite(STDERR, "Update URI header was not removed.\n");
    exit(1);
}
$text = preg_replace("/\r?\n \* Domain Path: \/languages/", "", $text, 1, $removed);
if ($removed !== 1) {
    fwrite(STDERR, "Domain Path header was not removed.\n");
    exit(1);
}
$from = "define('\''DSTK_DISTRIBUTION'\'', '\''github'\'');";
$to = "define('\''DSTK_DISTRIBUTION'\'', '\''wordpress.org'\'');";
if (substr_count($text, $from) !== 1) {
    fwrite(STDERR, "DSTK_DISTRIBUTION constant was not found.\n");
    exit(1);
}
file_put_contents($path, str_replace($from, $to, $text));
' "$STAGE_DIR/dr-slon-toolkit.php"

rm -f \
  "$STAGE_DIR/src/Integrations/GitHubReleaseUpdater.php" \
  "$STAGE_DIR/src/Integrations/RegisterGitHubUpdater.php"
rm -rf "$STAGE_DIR/vendor" "$STAGE_DIR/languages"

if [[ -e "$STAGE_DIR/src/Integrations/GitHubReleaseUpdater.php" || -e "$STAGE_DIR/src/Integrations/RegisterGitHubUpdater.php" ]]; then
  echo "GitHub updater files are still in the WordPress.org package." >&2
  exit 1
fi

SOURCE_DATE_EPOCH="${SOURCE_DATE_EPOCH:-$(git -C "$ROOT_DIR" log -1 --format=%ct)}"

if [[ ! "$SOURCE_DATE_EPOCH" =~ ^[0-9]+$ ]]; then
  echo "SOURCE_DATE_EPOCH must be a non-negative integer." >&2
  exit 1
fi

find "$STAGE_DIR" -type d -exec chmod 755 {} +
find "$STAGE_DIR" -type f -exec chmod 644 {} +
find "$STAGE_DIR" -exec touch -d "@$SOURCE_DATE_EPOCH" {} +

echo "==> Создание ZIP-архива $ZIP_NAME"
PACK_DIR="$BUILD_DIR/${PLUGIN_SLUG}-wporg-pack"
rm -rf "$PACK_DIR"
mkdir -p "$PACK_DIR"
cp -a "$STAGE_DIR" "$PACK_DIR/$PLUGIN_SLUG"
find "$PACK_DIR" -exec touch -d "@$SOURCE_DATE_EPOCH" {} +
(
  cd "$PACK_DIR"
  find "$PLUGIN_SLUG" -print0 | sort -z | xargs -0 zip -X -q "$ZIP_PATH"
)
rm -rf "$PACK_DIR"

php "$VERIFY_SCRIPT" --wporg "$ZIP_PATH" "$VERSION"

echo "Готово: $ZIP_PATH"
