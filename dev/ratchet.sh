#!/usr/bin/env bash
# The thresholds in dev/thresholds.json only ever go up: compares them with those of a base revision.
#
#     dev/ratchet.sh [base revision, default origin/master]
set -euo pipefail
cd "$(dirname "$0")/.."

base="${1:-origin/master}"
file=dev/thresholds.json

if ! git rev-parse --quiet --verify "$base^{commit}" >/dev/null; then
    echo "Unknown revision: $base" >&2
    exit 2
fi

if ! git cat-file -e "$base:$file" 2>/dev/null; then
    echo "$base has no thresholds yet."
    exit 0
fi

BASE="$(git show "$base:$file")" php -r '
    $new = json_decode((string) file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
    $failed = 0;
    foreach (json_decode((string) getenv("BASE"), true, 512, JSON_THROW_ON_ERROR) as $name => $old) {
        $isLower = ($new[$name] ?? -1) < $old;
        printf("%s %s %s -> %s\n", $isLower ? "FAIL" : "ok  ", $name, $old, $new[$name] ?? "missing");
        $failed |= (int) $isLower;
    }
    exit($failed);
' "$file"
