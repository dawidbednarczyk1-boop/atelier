#!/usr/bin/env bash
# Szybka kontrola składni całego motywu: PHP, JavaScript, theme.json.
# Użycie: bash tools/check.sh   (z katalogu projektu lub dowolnego miejsca)
set -uo pipefail
THEME="$(cd "$(dirname "$0")/.." && pwd)"
fail=0
while IFS= read -r f; do
  out=$(php -l "$f" 2>&1) || { echo "$out"; fail=1; }
done < <(find "$THEME" -name '*.php')
while IFS= read -r f; do
  node --check "$f" 2>&1 || fail=1
done < <(find "$THEME/assets" "$THEME/plugins" -name '*.js' ! -path '*/vendor/*' 2>/dev/null)
python3 -c "import json,sys; json.load(open(sys.argv[1]))" "$THEME/theme.json" || fail=1
echo "PHP: $(find "$THEME" -name '*.php' | wc -l) plików, JS: $(find "$THEME/assets" "$THEME/plugins" -name '*.js' ! -path '*/vendor/*' 2>/dev/null | wc -l) plików, theme.json sprawdzony."
[ $fail -eq 0 ] && echo "OK — brak błędów składni." || { echo "BŁĘDY — patrz wyżej."; exit 1; }
