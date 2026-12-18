#!/usr/bin/env bash
# Run source-level checks from the repository root.
set -u
cd "$(dirname "${BASH_SOURCE[0]}")/.." || exit 1
theme=wp-content/themes/vietfoodhub
core=wp-content/plugins/vietfoodhub-core
fail=0

for cmd in php node python3; do
    command -v "$cmd" >/dev/null || { echo "Missing tool: $cmd"; exit 2; }
done

php --version | head -n 1
node --version
python3 --version

php_count=0
while IFS= read -r -d '' file; do
    php_count=$((php_count + 1))
    php -l "$file" || fail=1
done < <(find "$theme" "$core" -type f -name '*.php' -print0)
echo "PHP files checked: $php_count"
if [ "$php_count" -eq 0 ]; then fail=1; fi

js_count=0
while IFS= read -r -d '' file; do
    js_count=$((js_count + 1))
    node --check "$file" || fail=1
done < <(find "$theme/assets/js" "$core/assets/admin" -type f -name '*.js' -print0)
echo "First-party JavaScript files checked: $js_count"
if [ "$js_count" -eq 0 ]; then fail=1; fi

python3 tools/Build-Homepage-CSS.py --check || fail=1
exit "$fail"
