#!/usr/bin/env bash
# Build the WordPress.org upload ZIP (runtime files only) into dist/.
set -euo pipefail
cd "$(dirname "$0")/.."
SLUG=nexcode-webp-alt-auditor
VERSION=$(sed -n 's/^ \* Version: *//p' "$SLUG.php" | tr -d '[:space:]')
TMP=$(mktemp -d)
mkdir -p "$TMP/$SLUG" dist
cp -r "$SLUG.php" readme.txt uninstall.php LICENSE includes admin languages "$TMP/$SLUG/"
rm -f "dist/$SLUG-$VERSION.zip"
(cd "$TMP" && zip -qr "$OLDPWD/dist/$SLUG-$VERSION.zip" "$SLUG")
rm -rf "$TMP"
echo "dist/$SLUG-$VERSION.zip"
