#!/usr/bin/env bash
# Syntax-check every PHP file in the project. Exits non-zero on any error.
# Usage: tests/lint.sh          (uses `php` from PATH)
#        PHP_BIN=/path/to/php tests/lint.sh
set -u
cd "$(dirname "$0")/.."
PHP_BIN="${PHP_BIN:-php}"

fail=0
while IFS= read -r -d '' f; do
  out=$("$PHP_BIN" -l "$f" 2>&1) || { echo "FAIL: $out"; fail=1; }
done < <(find . -name "*.php" -not -path "./.git/*" -print0)

[ "$fail" = 0 ] && echo "All PHP files pass syntax check." || exit 1
