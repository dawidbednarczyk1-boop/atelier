#!/usr/bin/env bash
# Buduje paczkę wtyczki do wgrania w WordPressie (Wtyczki → Dodaj nową → Wyślij wtyczkę na serwer).
# Użycie: bash tools/build-plugin-zip.sh [nazwa]   (domyślnie: galerie-klientow) → dist/<nazwa>.zip
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
NAME="${1:-galerie-klientow}"
[ -d "$ROOT/plugins/$NAME" ] || { echo "Brak folderu plugins/$NAME"; exit 1; }
mkdir -p "$ROOT/dist"
OUT="$ROOT/dist/$NAME.zip"
[ -f "$OUT" ] && mv -f "$OUT" "$OUT.old"
(cd "$ROOT/plugins" && zip -rq "$OUT" "$NAME" -x '*.DS_Store')
[ -f "$OUT.old" ] && unlink "$OUT.old"
VER=$(grep -m1 'Version:' "$ROOT/plugins/$NAME/$NAME.php" | awk '{print $NF}')
echo "Gotowe: dist/$NAME.zip (wersja $VER, $(unzip -l "$OUT" | tail -1 | awk '{print $2}') plików)"
