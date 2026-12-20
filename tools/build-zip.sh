#!/usr/bin/env bash
# Buduje paczkę motywu do wgrania w WordPressie: dist/atelier.zip (folder w środku: atelier/).
# Pliki deweloperskie (dokumentacja dla programisty, narzędzia, git) NIE trafiają do paczki —
# ta sama lista jest w .gitattributes (export-ignore), więc archiwa GitHuba wyglądają tak samo.
# Użycie: bash tools/build-zip.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"
mkdir -p "$TMP/atelier" "$ROOT/dist"
tar -C "$ROOT" \
  --exclude=./.git --exclude=./.github --exclude=./.gitignore --exclude=./.gitattributes \
  --exclude=./tools --exclude=./plugins --exclude=./dist --exclude=./CLAUDE.md --exclude=./TODO.md \
  --exclude='./docs/*.md' --exclude=./node_modules --exclude=./.taste-skill \
  -cf - . | tar -C "$TMP/atelier" -xf -
rm -f "$ROOT/dist/atelier.zip"
(cd "$TMP" && zip -rq "$ROOT/dist/atelier.zip" atelier)
rm -rf "$TMP"
VER=$(grep -m1 '^Version:' "$ROOT/style.css" | awk '{print $2}')
echo "Gotowe: dist/atelier.zip (wersja motywu $VER, $(unzip -l "$ROOT/dist/atelier.zip" | tail -1 | awk '{print $2}') plików)"
